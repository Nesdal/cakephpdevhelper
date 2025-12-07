<script setup>
import { ref, computed, watch, onMounted, nextTick } from 'vue'
import { useProjectStore } from '../stores/project'
import hljs from 'highlight.js/lib/core'
import php from 'highlight.js/lib/languages/php'
import javascript from 'highlight.js/lib/languages/javascript'
import json from 'highlight.js/lib/languages/json'
import css from 'highlight.js/lib/languages/css'
import xml from 'highlight.js/lib/languages/xml'
import yaml from 'highlight.js/lib/languages/yaml'
import sql from 'highlight.js/lib/languages/sql'
import bash from 'highlight.js/lib/languages/bash'
import 'highlight.js/styles/github-dark.css'

// Register languages
hljs.registerLanguage('php', php)
hljs.registerLanguage('javascript', javascript)
hljs.registerLanguage('json', json)
hljs.registerLanguage('css', css)
hljs.registerLanguage('xml', xml)
hljs.registerLanguage('html', xml)
hljs.registerLanguage('yaml', yaml)
hljs.registerLanguage('sql', sql)
hljs.registerLanguage('bash', bash)

const store = useProjectStore()
const codeElement = ref(null)
const selectedMethod = ref(null)

const languageMap = {
  php: 'php',
  js: 'javascript',
  json: 'json',
  css: 'css',
  scss: 'css',
  html: 'html',
  xml: 'xml',
  yaml: 'yaml',
  yml: 'yaml',
  sql: 'sql',
  sh: 'bash',
}

const highlightedCode = computed(() => {
  if (!store.fileContent) return ''
  
  const ext = store.currentFile?.extension || ''
  const language = languageMap[ext] || 'plaintext'
  
  try {
    if (hljs.getLanguage(language)) {
      return hljs.highlight(store.fileContent, { language }).value
    }
  } catch (e) {
    console.error('Highlight error:', e)
  }
  
  return escapeHtml(store.fileContent)
})

const lineNumbers = computed(() => {
  if (!store.fileContent) return []
  return store.fileContent.split('\n').map((_, i) => i + 1)
})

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

function escapeHtml(text) {
  const div = document.createElement('div')
  div.textContent = text
  return div.innerHTML
}

function selectMethod(method) {
  selectedMethod.value = selectedMethod.value?.name === method.name ? null : method
}

function scrollToLine(line) {
  const lineElement = document.querySelector(`[data-line="${line}"]`)
  if (lineElement) {
    lineElement.scrollIntoView({ behavior: 'smooth', block: 'center' })
    lineElement.classList.add('bg-electric-900/30')
    setTimeout(() => lineElement.classList.remove('bg-electric-900/30'), 2000)
  }
}

function formatBytes(bytes) {
  if (bytes < 1024) return bytes + ' B'
  if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB'
  return (bytes / (1024 * 1024)).toFixed(1) + ' MB'
}

function getVisibilityBadge(visibility) {
  switch (visibility) {
    case 'public': return { class: 'badge-green', label: 'public' }
    case 'protected': return { class: 'badge-orange', label: 'protected' }
    case 'private': return { class: 'badge-purple', label: 'private' }
    default: return { class: 'badge-gray', label: visibility }
  }
}
</script>

<template>
  <div class="flex h-full">
    <!-- Code Panel -->
    <div class="flex-1 flex flex-col overflow-hidden">
      <!-- Empty State -->
      <div v-if="!store.currentFile" class="flex-1 flex items-center justify-center">
        <div class="text-center">
          <div class="text-6xl mb-4">📝</div>
          <h3 class="text-lg font-medium text-obsidian-300 mb-2">No File Selected</h3>
          <p class="text-obsidian-500 text-sm">Select a file from the explorer to view its contents</p>
        </div>
      </div>

      <!-- File Header -->
      <div v-else class="flex-shrink-0 px-4 py-3 bg-obsidian-900/50 border-b border-obsidian-800/50">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-3">
            <span class="text-lg">📄</span>
            <div>
              <h3 class="font-mono text-sm font-medium text-white">{{ store.currentFile.name }}</h3>
              <p class="text-xs text-obsidian-500 font-mono">{{ store.currentFile.path }}</p>
            </div>
          </div>
          <div class="flex items-center gap-4 text-xs text-obsidian-500">
            <span>{{ store.currentFile.lines }} lines</span>
            <span>{{ formatBytes(store.currentFile.size) }}</span>
            <span class="badge badge-blue">{{ store.currentFile.extension }}</span>
          </div>
        </div>
      </div>

      <!-- Code Content -->
      <div v-if="store.fileContent" class="flex-1 overflow-auto">
        <div class="flex font-mono text-sm">
          <!-- Line Numbers -->
          <div class="flex-shrink-0 py-4 pr-4 text-right bg-obsidian-950/50 border-r border-obsidian-800/50 select-none">
            <div 
              v-for="num in lineNumbers"
              :key="num"
              :data-line="num"
              class="px-4 text-obsidian-600 hover:text-obsidian-400 cursor-pointer leading-6"
              @click="scrollToLine(num)"
            >
              {{ num }}
            </div>
          </div>
          
          <!-- Code -->
          <pre ref="codeElement" class="flex-1 py-4 px-4 overflow-x-auto"><code v-html="highlightedCode" class="leading-6"></code></pre>
        </div>
      </div>

      <!-- Loading -->
      <div v-else-if="store.loading" class="flex-1 flex items-center justify-center">
        <div class="loading-spinner"></div>
      </div>
    </div>

    <!-- Structure Panel (PHP files only) -->
    <div v-if="store.isPhpFile && store.fileStructure" class="w-72 border-l border-obsidian-800/50 flex flex-col overflow-hidden bg-obsidian-950/30">
      <div class="px-4 py-3 border-b border-obsidian-800/50">
        <h3 class="text-sm font-medium text-obsidian-300">Structure</h3>
      </div>
      
      <div class="flex-1 overflow-y-auto p-3 space-y-4">
        <!-- Namespace -->
        <div v-if="store.fileStructure.namespace">
          <div class="text-xs text-obsidian-500 mb-1">Namespace</div>
          <div class="text-sm font-mono text-obsidian-300 truncate">{{ store.fileStructure.namespace }}</div>
        </div>

        <!-- Classes -->
        <div v-for="cls in store.fileStructure.classes" :key="cls.name" class="space-y-2">
          <div class="flex items-center gap-2">
            <span class="text-violet-400">📦</span>
            <span class="text-sm font-medium text-white">{{ cls.name }}</span>
            <span v-if="cls.isAbstract" class="badge badge-gray">abstract</span>
          </div>

          <!-- Extends/Implements -->
          <div v-if="cls.extends" class="ml-6 text-xs text-obsidian-500">
            extends <span class="text-electric-400">{{ cls.extends }}</span>
          </div>
          <div v-if="cls.implements.length" class="ml-6 text-xs text-obsidian-500">
            implements <span class="text-emerald-400">{{ cls.implements.join(', ') }}</span>
          </div>

          <!-- Properties -->
          <div v-if="cls.properties.length" class="ml-4 space-y-1">
            <div class="text-xs text-obsidian-600 mt-2">Properties</div>
            <div 
              v-for="prop in cls.properties" 
              :key="prop.name"
              class="flex items-center gap-2 text-xs ml-2 py-0.5"
            >
              <span :class="getVisibilityBadge(prop.visibility).class" class="badge text-[10px]">
                {{ prop.visibility[0] }}
              </span>
              <span class="font-mono text-obsidian-400">${{ prop.name }}</span>
              <span v-if="prop.type" class="text-obsidian-600">: {{ prop.type }}</span>
            </div>
          </div>

          <!-- Methods -->
          <div v-if="cls.methods.length" class="ml-4 space-y-1">
            <div class="text-xs text-obsidian-600 mt-2">Methods</div>
            <div 
              v-for="method in cls.methods" 
              :key="method.name"
              :class="[
                'flex items-center gap-2 text-xs ml-2 py-1 px-2 rounded cursor-pointer transition-colors',
                selectedMethod?.name === method.name ? 'bg-electric-900/30 text-electric-400' : 'hover:bg-obsidian-800/50'
              ]"
              @click="selectMethod(method); scrollToLine(method.startLine)"
            >
              <span :class="getVisibilityBadge(method.visibility).class" class="badge text-[10px]">
                {{ method.visibility[0] }}
              </span>
              <span class="font-mono text-obsidian-300">{{ method.name }}()</span>
              <span class="text-obsidian-600 ml-auto">:{{ method.startLine }}</span>
            </div>
          </div>
        </div>

        <!-- Traits -->
        <div v-if="store.fileStructure.traits?.length">
          <div class="text-xs text-obsidian-600 mb-1">Traits</div>
          <div v-for="trait in store.fileStructure.traits" :key="trait.name" class="text-sm text-obsidian-300">
            🔧 {{ trait.name }}
          </div>
        </div>

        <!-- Interfaces -->
        <div v-if="store.fileStructure.interfaces?.length">
          <div class="text-xs text-obsidian-600 mb-1">Interfaces</div>
          <div v-for="iface in store.fileStructure.interfaces" :key="iface.name" class="text-sm text-obsidian-300">
            📋 {{ iface.name }}
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
pre {
  margin: 0;
  background: transparent;
}

code {
  font-family: 'JetBrains Mono', 'Fira Code', monospace;
}
</style>

