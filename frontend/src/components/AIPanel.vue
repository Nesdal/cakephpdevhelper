<script setup>
import { ref, computed, onMounted } from 'vue'
import { useProjectStore } from '../stores/project'

const store = useProjectStore()
const selectedMethod = ref(null)
const selectedModel = ref(null)
const analysisType = ref('full') // 'full', 'explain', 'refactor', 'risks'

const classMethods = computed(() => {
  if (!store.fileStructure?.classes?.length) return []
  return store.fileStructure.classes.flatMap(cls => 
    cls.methods.map(m => ({
      ...m,
      className: cls.name,
      fullName: `${cls.name}::${m.name}()`
    }))
  )
})

const availableModels = computed(() => {
  return store.aiStatus?.models || []
})

async function runAnalysis() {
  if (!store.currentFile?.path) return
  
  const method = selectedMethod.value?.name || null
  const model = selectedModel.value || null
  
  await store.fullAnalysis(method, model)
}

function formatMarkdown(text) {
  if (!text) return ''
  
  // Basic markdown formatting
  return text
    // Headers
    .replace(/^### (.+)$/gm, '<h3 class="text-lg font-semibold text-white mt-6 mb-2">$1</h3>')
    .replace(/^## (.+)$/gm, '<h2 class="text-xl font-semibold text-white mt-6 mb-3">$1</h2>')
    .replace(/^# (.+)$/gm, '<h1 class="text-2xl font-bold text-white mt-6 mb-4">$1</h1>')
    // Bold
    .replace(/\*\*(.+?)\*\*/g, '<strong class="font-semibold text-white">$1</strong>')
    // Italic
    .replace(/\*(.+?)\*/g, '<em>$1</em>')
    // Code blocks
    .replace(/```(\w+)?\n([\s\S]+?)```/g, '<pre class="bg-obsidian-900 rounded-lg p-4 my-4 overflow-x-auto"><code class="text-sm font-mono text-emerald-400">$2</code></pre>')
    // Inline code
    .replace(/`([^`]+)`/g, '<code class="bg-obsidian-800 px-1.5 py-0.5 rounded text-sm font-mono text-electric-400">$1</code>')
    // Lists
    .replace(/^- (.+)$/gm, '<li class="ml-4 text-obsidian-300">$1</li>')
    .replace(/^(\d+)\. (.+)$/gm, '<li class="ml-4 text-obsidian-300">$2</li>')
    // Paragraphs
    .replace(/\n\n/g, '</p><p class="text-obsidian-300 my-3">')
    // Line breaks
    .replace(/\n/g, '<br>')
}

onMounted(() => {
  store.fetchAiStatus()
})
</script>

<template>
  <div class="flex h-full">
    <!-- Main Panel -->
    <div class="flex-1 flex flex-col overflow-hidden">
      <!-- Empty State -->
      <div v-if="!store.currentFile" class="flex-1 flex items-center justify-center">
        <div class="text-center">
          <div class="text-6xl mb-4">🤖</div>
          <h3 class="text-lg font-medium text-obsidian-300 mb-2">AI Code Analysis</h3>
          <p class="text-obsidian-500 text-sm">Select a PHP file to analyze with AI</p>
        </div>
      </div>

      <!-- Non-PHP File -->
      <div v-else-if="!store.isPhpFile" class="flex-1 flex items-center justify-center">
        <div class="text-center">
          <div class="text-6xl mb-4">📄</div>
          <h3 class="text-lg font-medium text-obsidian-300 mb-2">Not a PHP File</h3>
          <p class="text-obsidian-500 text-sm">AI analysis is optimized for PHP/CakePHP files</p>
        </div>
      </div>

      <!-- AI Not Available -->
      <div v-else-if="!store.aiAvailable" class="flex-1 flex items-center justify-center">
        <div class="text-center max-w-md">
          <div class="text-6xl mb-4">🔌</div>
          <h3 class="text-lg font-medium text-red-400 mb-2">Ollama Not Available</h3>
          <p class="text-obsidian-500 text-sm mb-4">
            Make sure Ollama is running on <code class="text-electric-400">localhost:11434</code>
          </p>
          <div class="p-4 bg-obsidian-900/50 rounded-lg text-left">
            <p class="text-obsidian-400 text-sm mb-2">To start Ollama:</p>
            <pre class="text-xs font-mono text-obsidian-300">ollama serve</pre>
          </div>
          <button @click="store.fetchAiStatus()" class="btn-primary mt-4">
            Check Again
          </button>
        </div>
      </div>

      <template v-else>
        <!-- Header -->
        <div class="flex-shrink-0 px-4 py-3 bg-obsidian-900/50 border-b border-obsidian-800/50">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
              <span class="text-lg">🤖</span>
              <div>
                <h3 class="text-sm font-medium text-white">AI Analysis</h3>
                <p class="text-xs text-obsidian-500">
                  Powered by Ollama ({{ selectedModel || availableModels[0]?.name || 'llama3.2' }})
                </p>
              </div>
            </div>
            
            <div class="flex items-center gap-2">
              <!-- Model Selector -->
              <select 
                v-model="selectedModel"
                class="bg-obsidian-800 border border-obsidian-700 rounded-lg px-3 py-1.5 text-sm text-white focus:outline-none focus:border-electric-500"
              >
                <option :value="null">Default Model</option>
                <option v-for="model in availableModels" :key="model.name" :value="model.name">
                  {{ model.name }}
                </option>
              </select>

              <button 
                @click="runAnalysis()"
                :disabled="store.aiLoading"
                class="btn-primary flex items-center gap-2"
              >
                <span v-if="store.aiLoading" class="loading-spinner w-4 h-4"></span>
                <span>{{ store.aiLoading ? 'Analyzing...' : 'Analyze' }}</span>
              </button>
            </div>
          </div>
        </div>

        <!-- File Info -->
        <div class="flex-shrink-0 px-4 py-2 bg-obsidian-950/50 border-b border-obsidian-800/50">
          <div class="flex items-center gap-4 text-xs">
            <span class="text-obsidian-500">File:</span>
            <span class="font-mono text-obsidian-300">{{ store.currentFile.path }}</span>
            <span v-if="selectedMethod" class="text-obsidian-500">|</span>
            <span v-if="selectedMethod" class="font-mono text-electric-400">{{ selectedMethod.fullName }}</span>
          </div>
        </div>

        <!-- Analysis Result -->
        <div class="flex-1 overflow-y-auto">
          <!-- Loading -->
          <div v-if="store.aiLoading" class="flex items-center justify-center h-full">
            <div class="text-center">
              <div class="loading-spinner mx-auto mb-4"></div>
              <p class="text-obsidian-400 text-sm">Analyzing code with AI...</p>
              <p class="text-obsidian-600 text-xs mt-2">This may take a moment</p>
            </div>
          </div>

          <!-- Error -->
          <div v-else-if="store.aiResult?.success === false" class="p-6">
            <div class="p-4 bg-red-900/30 border border-red-700/50 rounded-lg">
              <div class="flex items-start gap-3">
                <span class="text-red-400 text-lg">⚠️</span>
                <div>
                  <p class="text-red-400 font-medium">Analysis Failed</p>
                  <p class="text-red-300 text-sm mt-1">{{ store.aiResult.error }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Result -->
          <div v-else-if="store.aiResult?.success" class="p-6">
            <div 
              class="prose prose-invert max-w-none"
              v-html="formatMarkdown(store.aiResult.analysis || store.aiResult.explanation)"
            ></div>
          </div>

          <!-- Empty State -->
          <div v-else class="flex items-center justify-center h-full">
            <div class="text-center max-w-md">
              <div class="text-4xl mb-4">💡</div>
              <h3 class="text-lg font-medium text-obsidian-300 mb-2">Ready to Analyze</h3>
              <p class="text-obsidian-500 text-sm mb-4">
                Click "Analyze" to get AI-powered insights about this code
              </p>
              <div class="grid grid-cols-2 gap-3 text-left">
                <div class="p-3 bg-obsidian-900/50 rounded-lg">
                  <span class="text-electric-400 text-sm">📝 Code Explanation</span>
                  <p class="text-obsidian-500 text-xs mt-1">Understand what the code does</p>
                </div>
                <div class="p-3 bg-obsidian-900/50 rounded-lg">
                  <span class="text-emerald-400 text-sm">🔍 Dependencies</span>
                  <p class="text-obsidian-500 text-xs mt-1">Identify class dependencies</p>
                </div>
                <div class="p-3 bg-obsidian-900/50 rounded-lg">
                  <span class="text-amber-400 text-sm">⚠️ Risk Analysis</span>
                  <p class="text-obsidian-500 text-xs mt-1">Find potential issues</p>
                </div>
                <div class="p-3 bg-obsidian-900/50 rounded-lg">
                  <span class="text-violet-400 text-sm">✨ Refactoring</span>
                  <p class="text-obsidian-500 text-xs mt-1">Get improvement suggestions</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>
    </div>

    <!-- Method Selector Panel -->
    <div v-if="store.isPhpFile && classMethods.length && store.aiAvailable" class="w-64 border-l border-obsidian-800/50 flex flex-col overflow-hidden bg-obsidian-950/30">
      <div class="px-4 py-3 border-b border-obsidian-800/50">
        <h3 class="text-sm font-medium text-obsidian-300">Scope</h3>
        <p class="text-xs text-obsidian-500 mt-1">Select method or analyze full file</p>
      </div>
      
      <div class="flex-1 overflow-y-auto p-2">
        <!-- Full File Option -->
        <div 
          :class="[
            'file-item',
            !selectedMethod && 'file-item-active'
          ]"
          @click="selectedMethod = null"
        >
          <span class="text-ember-400">📄</span>
          <span class="text-sm">Full File</span>
        </div>
        
        <div class="h-px bg-obsidian-800 my-2"></div>
        
        <!-- Methods -->
        <div 
          v-for="method in classMethods" 
          :key="method.fullName"
          :class="[
            'file-item',
            selectedMethod?.name === method.name && 'file-item-active'
          ]"
          @click="selectedMethod = method"
        >
          <span class="text-violet-400">ƒ</span>
          <span class="truncate font-mono text-xs">{{ method.name }}()</span>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.prose h1, .prose h2, .prose h3 {
  color: white;
}

.prose p, .prose li {
  color: #a1a1aa;
}

.prose strong {
  color: white;
}

.prose code {
  color: #38bdf8;
}

.prose pre {
  background: #1a1b1e;
}

.prose pre code {
  color: #34d399;
}
</style>

