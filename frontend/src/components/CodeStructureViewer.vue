<script setup>
import { ref, computed, watch } from 'vue'
import { useProjectStore } from '../stores/project'

const store = useProjectStore()
const expandedMethods = ref(new Set())
const selectedClass = ref(null)
const viewMode = ref('overview') // 'overview', 'calls', 'dependencies'
const aiExplaining = ref(null) // method name being explained
const aiExplanation = ref(null) // current AI explanation
const showAiModal = ref(false)

const classes = computed(() => store.fileStructure?.classes || [])
const traits = computed(() => store.fileStructure?.traits || [])
const interfaces = computed(() => store.fileStructure?.interfaces || [])
const namespace = computed(() => store.fileStructure?.namespace)
const uses = computed(() => store.fileStructure?.uses || [])

const currentClass = computed(() => {
  if (selectedClass.value) {
    return classes.value.find(c => c.name === selectedClass.value)
  }
  return classes.value[0] || null
})

const publicMethods = computed(() => 
  currentClass.value?.methods.filter(m => m.visibility === 'public') || []
)

const protectedMethods = computed(() => 
  currentClass.value?.methods.filter(m => m.visibility === 'protected') || []
)

const privateMethods = computed(() => 
  currentClass.value?.methods.filter(m => m.visibility === 'private') || []
)

const callGraph = computed(() => {
  if (!currentClass.value) return []
  
  const graph = []
  for (const method of currentClass.value.methods) {
    if (method.calls?.length) {
      const methodCalls = method.calls.filter(c => c.type === 'method' || c.type === 'static')
      if (methodCalls.length) {
        graph.push({
          from: method.name,
          calls: methodCalls
        })
      }
    }
  }
  return graph
})

function toggleMethod(methodName) {
  if (expandedMethods.value.has(methodName)) {
    expandedMethods.value.delete(methodName)
  } else {
    expandedMethods.value.add(methodName)
  }
}

function isExpanded(methodName) {
  return expandedMethods.value.has(methodName)
}

function getVisibilityColor(visibility) {
  switch (visibility) {
    case 'public': return 'bg-emerald-500'
    case 'protected': return 'bg-amber-500'
    case 'private': return 'bg-red-500'
    default: return 'bg-gray-500'
  }
}

function getVisibilityBg(visibility) {
  switch (visibility) {
    case 'public': return 'bg-emerald-500/10 border-emerald-500/30'
    case 'protected': return 'bg-amber-500/10 border-amber-500/30'
    case 'private': return 'bg-red-500/10 border-red-500/30'
    default: return 'bg-gray-500/10 border-gray-500/30'
  }
}

function formatParams(params) {
  return params.map(p => {
    let str = ''
    if (p.type) str += p.type + ' '
    str += p.name
    if (p.hasDefault) str += ' = ...'
    return str
  }).join(', ')
}

async function explainMethod(methodName) {
  if (aiExplaining.value) return
  
  aiExplaining.value = methodName
  aiExplanation.value = null
  showAiModal.value = true
  
  try {
    await store.explainCode(methodName)
    aiExplanation.value = store.aiResult
  } catch (e) {
    aiExplanation.value = { success: false, error: e.message }
  } finally {
    aiExplaining.value = null
  }
}

async function explainCallGraph(item) {
  if (aiExplaining.value) return
  
  const method = currentClass.value?.methods.find(m => m.name === item.from)
  if (!method) return
  
  aiExplaining.value = item.from
  aiExplanation.value = null
  showAiModal.value = true
  
  // Build a custom prompt context
  const callsDescription = item.calls.map(c => {
    if (c.type === 'static') return `${c.class}::${c.method}()`
    if (c.object) return `${c.object}->${c.method}()`
    return `${c.method || c.function}()`
  }).join(', ')
  
  try {
    await store.explainCode(item.from)
    if (store.aiResult?.success) {
      aiExplanation.value = {
        ...store.aiResult,
        context: `This method calls: ${callsDescription}`
      }
    } else {
      aiExplanation.value = store.aiResult
    }
  } catch (e) {
    aiExplanation.value = { success: false, error: e.message }
  } finally {
    aiExplaining.value = null
  }
}

function closeAiModal() {
  showAiModal.value = false
  aiExplanation.value = null
}

function formatMarkdown(text) {
  if (!text) return ''
  return text
    .replace(/^### (.+)$/gm, '<h3 class="text-lg font-semibold text-white mt-4 mb-2">$1</h3>')
    .replace(/^## (.+)$/gm, '<h2 class="text-xl font-semibold text-white mt-4 mb-2">$1</h2>')
    .replace(/^# (.+)$/gm, '<h1 class="text-2xl font-bold text-white mt-4 mb-3">$1</h1>')
    .replace(/\*\*(.+?)\*\*/g, '<strong class="text-white">$1</strong>')
    .replace(/\*(.+?)\*/g, '<em>$1</em>')
    .replace(/```(\w+)?\n([\s\S]+?)```/g, '<pre class="bg-obsidian-900 rounded-lg p-3 my-2 overflow-x-auto text-sm"><code class="text-emerald-400">$2</code></pre>')
    .replace(/`([^`]+)`/g, '<code class="bg-obsidian-800 px-1 py-0.5 rounded text-sm text-electric-400">$1</code>')
    .replace(/^- (.+)$/gm, '<li class="ml-4 text-obsidian-300">• $1</li>')
    .replace(/\n\n/g, '</p><p class="text-obsidian-300 my-2">')
}

watch(() => store.currentFile?.path, () => {
  expandedMethods.value.clear()
  selectedClass.value = null
  aiExplanation.value = null
  showAiModal.value = false
})
</script>

<template>
  <div class="flex h-full">
    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden">
      <!-- Empty State -->
      <div v-if="!store.currentFile" class="flex-1 flex items-center justify-center">
        <div class="text-center">
          <div class="text-6xl mb-4">🔍</div>
          <h3 class="text-lg font-medium text-obsidian-300 mb-2">No File Selected</h3>
          <p class="text-obsidian-500 text-sm">Select a PHP file to analyze its structure</p>
        </div>
      </div>

      <!-- Non-PHP File -->
      <div v-else-if="!store.isPhpFile" class="flex-1 flex items-center justify-center">
        <div class="text-center">
          <div class="text-6xl mb-4">📄</div>
          <h3 class="text-lg font-medium text-obsidian-300 mb-2">Not a PHP File</h3>
          <p class="text-obsidian-500 text-sm">Structure analysis is available for PHP files</p>
        </div>
      </div>

      <!-- No Structure -->
      <div v-else-if="!store.fileStructure || !classes.length" class="flex-1 flex items-center justify-center">
        <div class="text-center">
          <div class="text-6xl mb-4">📋</div>
          <h3 class="text-lg font-medium text-obsidian-300 mb-2">No Classes Found</h3>
          <p class="text-obsidian-500 text-sm">This file doesn't contain any PHP classes</p>
        </div>
      </div>

      <template v-else>
        <!-- Header -->
        <div class="flex-shrink-0 px-4 py-3 bg-obsidian-900/50 border-b border-obsidian-800/50">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-lg bg-violet-500/20 flex items-center justify-center">
                <span class="text-violet-400 text-lg">C</span>
              </div>
              <div>
                <h3 class="text-sm font-medium text-white">{{ currentClass?.name }}</h3>
                <p class="text-xs text-obsidian-500 font-mono">{{ namespace }}</p>
              </div>
            </div>
            
            <div class="flex items-center gap-2">
              <button 
                @click="viewMode = 'overview'"
                :class="['btn-ghost text-xs', viewMode === 'overview' && 'bg-obsidian-800 text-white']"
              >
                Overview
              </button>
              <button 
                @click="viewMode = 'calls'"
                :class="['btn-ghost text-xs', viewMode === 'calls' && 'bg-obsidian-800 text-white']"
              >
                Call Graph
              </button>
              <button 
                @click="viewMode = 'dependencies'"
                :class="['btn-ghost text-xs', viewMode === 'dependencies' && 'bg-obsidian-800 text-white']"
              >
                Dependencies
              </button>
            </div>
          </div>
        </div>

        <!-- Content -->
        <div class="flex-1 overflow-y-auto p-4">
          <!-- Overview Mode -->
          <div v-if="viewMode === 'overview'" class="space-y-6">
            <!-- Class Info Card -->
            <div class="glass-panel p-4">
              <div class="flex items-start justify-between mb-4">
                <div>
                  <h4 class="text-lg font-semibold text-white">{{ currentClass.name }}</h4>
                  <div class="flex items-center gap-2 mt-1">
                    <span v-if="currentClass.isAbstract" class="badge badge-purple">abstract</span>
                    <span v-if="currentClass.isFinal" class="badge badge-orange">final</span>
                  </div>
                </div>
                <div class="text-right text-xs text-obsidian-500">
                  Lines {{ currentClass.startLine }} - {{ currentClass.endLine }}
                </div>
              </div>
              
              <!-- Inheritance -->
              <div v-if="currentClass.extends || currentClass.implements.length || currentClass.traits.length" 
                   class="space-y-2 text-sm">
                <div v-if="currentClass.extends" class="flex items-center gap-2">
                  <span class="text-obsidian-500 w-24">Extends:</span>
                  <span class="text-electric-400 font-mono">{{ currentClass.extends }}</span>
                </div>
                <div v-if="currentClass.implements.length" class="flex items-start gap-2">
                  <span class="text-obsidian-500 w-24">Implements:</span>
                  <div class="flex flex-wrap gap-1">
                    <span v-for="iface in currentClass.implements" :key="iface" 
                          class="text-emerald-400 font-mono bg-emerald-500/10 px-2 py-0.5 rounded">
                      {{ iface }}
                    </span>
                  </div>
                </div>
                <div v-if="currentClass.traits.length" class="flex items-start gap-2">
                  <span class="text-obsidian-500 w-24">Uses:</span>
                  <div class="flex flex-wrap gap-1">
                    <span v-for="trait in currentClass.traits" :key="trait" 
                          class="text-amber-400 font-mono bg-amber-500/10 px-2 py-0.5 rounded">
                      {{ trait }}
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Properties -->
            <div v-if="currentClass.properties.length" class="glass-panel p-4">
              <h4 class="text-sm font-semibold text-obsidian-300 mb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                Properties ({{ currentClass.properties.length }})
              </h4>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                <div v-for="prop in currentClass.properties" :key="prop.name"
                     :class="['p-2 rounded-lg border text-sm', getVisibilityBg(prop.visibility)]">
                  <div class="flex items-center gap-2">
                    <span :class="['w-2 h-2 rounded-full', getVisibilityColor(prop.visibility)]"></span>
                    <span class="font-mono text-white">${{ prop.name }}</span>
                    <span v-if="prop.type" class="text-obsidian-500">: {{ prop.type }}</span>
                    <span v-if="prop.isStatic" class="text-xs text-violet-400">static</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Methods by Visibility -->
            <div v-for="(methods, label, color) in {
              'Public Methods': [publicMethods, 'emerald'],
              'Protected Methods': [protectedMethods, 'amber'],
              'Private Methods': [privateMethods, 'red']
            }" :key="label">
              <div v-if="methods[0].length" class="glass-panel p-4">
                <h4 class="text-sm font-semibold text-obsidian-300 mb-3 flex items-center gap-2">
                  <span :class="['w-2 h-2 rounded-full', `bg-${methods[1]}-500`]"></span>
                  {{ label }} ({{ methods[0].length }})
                </h4>
                <div class="space-y-2">
                  <div v-for="method in methods[0]" :key="method.name"
                       :class="['rounded-lg border transition-all', getVisibilityBg(method.visibility)]">
                    <!-- Method Header -->
                    <div class="p-3 cursor-pointer hover:bg-white/5" @click="toggleMethod(method.name)">
                      <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                          <span class="text-obsidian-500 text-xs">{{ isExpanded(method.name) ? '▼' : '▶' }}</span>
                          <span class="font-mono text-white font-medium">{{ method.name }}</span>
                          <span class="text-obsidian-500 font-mono text-sm">({{ formatParams(method.parameters) }})</span>
                          <span v-if="method.returnType" class="text-obsidian-500 text-sm">
                            : <span class="text-electric-400">{{ method.returnType }}</span>
                          </span>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                          <button 
                            @click.stop="explainMethod(method.name)"
                            :disabled="aiExplaining === method.name"
                            class="px-2 py-1 bg-electric-600 hover:bg-electric-500 text-white rounded text-xs flex items-center gap-1 transition-colors"
                            title="Explain with AI"
                          >
                            <span v-if="aiExplaining === method.name" class="loading-spinner w-3 h-3"></span>
                            <span v-else>🤖</span>
                            <span class="hidden sm:inline">Explain</span>
                          </button>
                          <span v-if="method.isStatic" class="text-violet-400">static</span>
                          <span v-if="method.isAbstract" class="text-amber-400">abstract</span>
                          <span class="text-obsidian-600">:{{ method.startLine }}</span>
                        </div>
                      </div>
                    </div>
                    
                    <!-- Method Details (Expanded) -->
                    <div v-if="isExpanded(method.name)" class="px-3 pb-3 border-t border-white/10">
                      <div class="mt-3 space-y-3">
                        <!-- Parameters -->
                        <div v-if="method.parameters.length">
                          <div class="text-xs text-obsidian-500 mb-1">Parameters:</div>
                          <div class="flex flex-wrap gap-1">
                            <span v-for="param in method.parameters" :key="param.name"
                                  class="font-mono text-xs bg-obsidian-800 px-2 py-1 rounded">
                              <span v-if="param.type" class="text-electric-400">{{ param.type }} </span>
                              <span class="text-white">{{ param.name }}</span>
                              <span v-if="param.hasDefault" class="text-obsidian-500"> = ...</span>
                            </span>
                          </div>
                        </div>
                        
                        <!-- Method Calls -->
                        <div v-if="method.calls?.length">
                          <div class="text-xs text-obsidian-500 mb-1">Calls ({{ method.calls.length }}):</div>
                          <div class="flex flex-wrap gap-1">
                            <span v-for="(call, idx) in method.calls.slice(0, 10)" :key="idx"
                                  class="font-mono text-xs bg-obsidian-800 px-2 py-1 rounded">
                              <span v-if="call.type === 'static'" class="text-violet-400">{{ call.class }}::</span>
                              <span v-else-if="call.object" class="text-obsidian-400">{{ call.object }}→</span>
                              <span class="text-emerald-400">{{ call.method || call.function }}()</span>
                            </span>
                            <span v-if="method.calls.length > 10" class="text-xs text-obsidian-500">
                              +{{ method.calls.length - 10 }} more
                            </span>
                          </div>
                        </div>
                        
                        <!-- Variables -->
                        <div v-if="method.variables?.length">
                          <div class="text-xs text-obsidian-500 mb-1">Variables:</div>
                          <div class="flex flex-wrap gap-1">
                            <span v-for="v in method.variables" :key="v"
                                  class="font-mono text-xs text-obsidian-400 bg-obsidian-800 px-2 py-1 rounded">
                              {{ v }}
                            </span>
                          </div>
                        </div>
                        
                        <!-- Line info -->
                        <div class="text-xs text-obsidian-600">
                          Lines {{ method.startLine }} - {{ method.endLine }} 
                          ({{ method.endLine - method.startLine + 1 }} lines)
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Call Graph Mode -->
          <div v-else-if="viewMode === 'calls'" class="space-y-4">
            <div v-if="!callGraph.length" class="text-center py-12 text-obsidian-500">
              No method calls detected in this class
            </div>
            <div v-else v-for="item in callGraph" :key="item.from" class="glass-panel p-4">
              <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-3">
                  <div class="w-10 h-10 rounded-lg bg-violet-500/20 flex items-center justify-center">
                    <span class="text-violet-400 font-mono text-sm">fn</span>
                  </div>
                  <div>
                    <div class="font-mono text-white font-medium">{{ item.from }}()</div>
                    <div class="text-xs text-obsidian-500">calls {{ item.calls.length }} method(s)</div>
                  </div>
                </div>
                <button 
                  @click="explainCallGraph(item)"
                  :disabled="aiExplaining === item.from"
                  class="px-3 py-1.5 bg-electric-600 hover:bg-electric-500 text-white rounded-lg text-sm flex items-center gap-2 transition-colors"
                  title="Explain this method and its calls with AI"
                >
                  <span v-if="aiExplaining === item.from" class="loading-spinner w-4 h-4"></span>
                  <span v-else>🤖</span>
                  Explain Flow
                </button>
              </div>
              <div class="ml-6 pl-6 border-l-2 border-obsidian-700 space-y-2">
                <div v-for="(call, idx) in item.calls" :key="idx" 
                     class="flex items-center gap-2 text-sm">
                  <span class="text-obsidian-600">→</span>
                  <span v-if="call.type === 'static'" class="text-violet-400 font-mono">{{ call.class }}::</span>
                  <span v-else-if="call.object" class="text-obsidian-400 font-mono">{{ call.object }}→</span>
                  <span class="text-emerald-400 font-mono">{{ call.method }}()</span>
                  <span class="text-obsidian-600 text-xs">line {{ call.line }}</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Dependencies Mode -->
          <div v-else-if="viewMode === 'dependencies'" class="space-y-4">
            <!-- Use Statements -->
            <div v-if="uses.length" class="glass-panel p-4">
              <h4 class="text-sm font-semibold text-obsidian-300 mb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-electric-500"></span>
                Imports ({{ uses.length }})
              </h4>
              <div class="space-y-1">
                <div v-for="use in uses" :key="use.name" 
                     class="flex items-center justify-between text-sm py-1 px-2 rounded hover:bg-obsidian-800/50">
                  <span class="font-mono text-obsidian-300">{{ use.name }}</span>
                  <span v-if="use.alias" class="text-obsidian-500">as {{ use.alias }}</span>
                </div>
              </div>
            </div>

            <!-- Class Dependencies -->
            <div class="glass-panel p-4">
              <h4 class="text-sm font-semibold text-obsidian-300 mb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-violet-500"></span>
                Class Dependencies
              </h4>
              <div class="space-y-3">
                <div v-if="currentClass.extends" class="flex items-center gap-3 p-2 rounded-lg bg-obsidian-800/50">
                  <span class="text-xs text-obsidian-500 w-20">extends</span>
                  <span class="font-mono text-electric-400">{{ currentClass.extends }}</span>
                </div>
                <div v-for="iface in currentClass.implements" :key="iface" 
                     class="flex items-center gap-3 p-2 rounded-lg bg-obsidian-800/50">
                  <span class="text-xs text-obsidian-500 w-20">implements</span>
                  <span class="font-mono text-emerald-400">{{ iface }}</span>
                </div>
                <div v-for="trait in currentClass.traits" :key="trait" 
                     class="flex items-center gap-3 p-2 rounded-lg bg-obsidian-800/50">
                  <span class="text-xs text-obsidian-500 w-20">uses trait</span>
                  <span class="font-mono text-amber-400">{{ trait }}</span>
                </div>
              </div>
            </div>

            <!-- External Calls Summary -->
            <div class="glass-panel p-4">
              <h4 class="text-sm font-semibold text-obsidian-300 mb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                External Dependencies
              </h4>
              <div class="text-sm text-obsidian-400">
                <p>Based on method calls, this class interacts with:</p>
                <div class="mt-2 flex flex-wrap gap-2">
                  <span v-for="call in [...new Set(callGraph.flatMap(g => g.calls.filter(c => c.type === 'static').map(c => c.class)))]" 
                        :key="call"
                        class="font-mono text-xs bg-violet-500/20 text-violet-400 px-2 py-1 rounded">
                    {{ call }}
                  </span>
                  <span v-if="!callGraph.some(g => g.calls.some(c => c.type === 'static'))" 
                        class="text-obsidian-500">
                    No external static calls detected
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>
    </div>

    <!-- Class Selector (if multiple classes) -->
    <div v-if="classes.length > 1" class="w-48 border-l border-obsidian-800/50 flex flex-col overflow-hidden bg-obsidian-950/30">
      <div class="px-4 py-3 border-b border-obsidian-800/50">
        <h3 class="text-sm font-medium text-obsidian-300">Classes</h3>
      </div>
      <div class="flex-1 overflow-y-auto p-2">
        <div v-for="cls in classes" :key="cls.name"
             :class="['file-item', currentClass?.name === cls.name && 'file-item-active']"
             @click="selectedClass = cls.name">
          <span class="text-violet-400">C</span>
          <span class="truncate text-sm">{{ cls.name }}</span>
        </div>
      </div>
    </div>

    <!-- AI Explanation Modal -->
    <Teleport to="body">
      <Transition name="fade">
        <div v-if="showAiModal" class="fixed inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center z-50 p-4">
          <div class="glass-panel max-w-3xl w-full max-h-[80vh] flex flex-col animate-slide-up">
            <!-- Modal Header -->
            <div class="flex items-center justify-between px-6 py-4 border-b border-obsidian-700/50">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-electric-500/20 flex items-center justify-center">
                  <span class="text-xl">🤖</span>
                </div>
                <div>
                  <h2 class="text-lg font-semibold text-white">AI Explanation</h2>
                  <p class="text-xs text-obsidian-400">{{ aiExplaining || 'Method Analysis' }}</p>
                </div>
              </div>
              <button @click="closeAiModal" class="btn-ghost p-2 text-obsidian-400 hover:text-white">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>
            
            <!-- Modal Content -->
            <div class="flex-1 overflow-y-auto p-6">
              <!-- Loading -->
              <div v-if="aiExplaining" class="flex flex-col items-center justify-center py-12">
                <div class="loading-spinner w-8 h-8 mb-4"></div>
                <p class="text-obsidian-400">Analyzing {{ aiExplaining }}()...</p>
                <p class="text-obsidian-600 text-sm mt-1">This may take a moment</p>
              </div>
              
              <!-- Error -->
              <div v-else-if="aiExplanation && !aiExplanation.success" class="p-4 bg-red-900/30 border border-red-700/50 rounded-lg">
                <div class="flex items-start gap-3">
                  <span class="text-red-400 text-lg">⚠️</span>
                  <div>
                    <p class="text-red-400 font-medium">Analysis Failed</p>
                    <p class="text-red-300 text-sm mt-1">{{ aiExplanation.error }}</p>
                  </div>
                </div>
              </div>
              
              <!-- Result -->
              <div v-else-if="aiExplanation?.success">
                <!-- Context Badge -->
                <div v-if="aiExplanation.context" class="mb-4 p-3 bg-violet-500/10 border border-violet-500/30 rounded-lg">
                  <p class="text-sm text-violet-300">
                    <span class="font-medium">📞 Call Context:</span> {{ aiExplanation.context }}
                  </p>
                </div>
                
                <!-- Explanation -->
                <div class="prose prose-invert max-w-none">
                  <p class="text-obsidian-300" v-html="formatMarkdown(aiExplanation.explanation)"></p>
                </div>
              </div>
            </div>
            
            <!-- Modal Footer -->
            <div class="px-6 py-4 border-t border-obsidian-700/50 flex justify-end">
              <button @click="closeAiModal" class="btn-secondary">Close</button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

