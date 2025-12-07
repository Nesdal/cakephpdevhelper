<script setup>
import { ref, computed, watch, onMounted, nextTick } from 'vue'
import { useProjectStore } from '../stores/project'
import mermaid from 'mermaid'

const store = useProjectStore()
const mermaidContainer = ref(null)
const selectedMethod = ref(null)
const viewMode = ref('class') // 'class', 'method', 'controller'
const error = ref(null)
const rendering = ref(false)
const mermaidInitialized = ref(false)

// Initialize Mermaid with loose security for better compatibility
function initMermaid() {
  if (mermaidInitialized.value) return
  
  try {
    mermaid.initialize({
      startOnLoad: false,
      securityLevel: 'loose',
      theme: 'dark',
      themeVariables: {
        primaryColor: '#3b82f6',
        primaryTextColor: '#f4f4f5',
        primaryBorderColor: '#60a5fa',
        lineColor: '#64748b',
        secondaryColor: '#1e293b',
        tertiaryColor: '#0f172a',
        background: '#0f0f12',
        mainBkg: '#1e1e24',
        nodeBorder: '#3b82f6',
        clusterBkg: '#1e293b',
        clusterBorder: '#334155',
        titleColor: '#f4f4f5',
        edgeLabelBackground: '#1e293b',
      },
      flowchart: {
        useMaxWidth: true,
        htmlLabels: false,
        curve: 'basis',
        padding: 20,
      },
    })
    mermaidInitialized.value = true
  } catch (e) {
    console.error('Failed to initialize Mermaid:', e)
  }
}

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

const isController = computed(() => {
  return store.currentFile?.name?.endsWith('Controller.php')
})

async function renderFlowchart() {
  if (!store.flowchart || !mermaidContainer.value) return
  
  initMermaid()
  error.value = null
  rendering.value = true
  
  try {
    // Clear previous content
    mermaidContainer.value.innerHTML = ''
    
    // Generate unique ID
    const id = `mermaid-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`
    
    // Create a temporary element for rendering
    const tempDiv = document.createElement('div')
    tempDiv.id = id
    tempDiv.style.display = 'none'
    document.body.appendChild(tempDiv)
    
    try {
      // Render the diagram
      const { svg } = await mermaid.render(id, store.flowchart)
      mermaidContainer.value.innerHTML = svg
      
      // Adjust SVG styling
      const svgElement = mermaidContainer.value.querySelector('svg')
      if (svgElement) {
        svgElement.style.maxWidth = '100%'
        svgElement.style.height = 'auto'
        svgElement.style.display = 'block'
        svgElement.style.margin = '0 auto'
      }
    } finally {
      // Clean up temp element
      if (tempDiv.parentNode) {
        tempDiv.parentNode.removeChild(tempDiv)
      }
    }
  } catch (e) {
    console.error('Mermaid render error:', e)
    error.value = e.message || 'Failed to render flowchart'
    
    // Show the raw mermaid code as fallback
    if (mermaidContainer.value) {
      mermaidContainer.value.innerHTML = `
        <div class="text-left p-4 bg-obsidian-900 rounded-lg">
          <p class="text-amber-400 mb-2">Render failed. Raw Mermaid code:</p>
          <pre class="text-xs text-obsidian-300 overflow-auto">${escapeHtml(store.flowchart)}</pre>
        </div>
      `
    }
  } finally {
    rendering.value = false
  }
}

function escapeHtml(text) {
  const div = document.createElement('div')
  div.textContent = text
  return div.innerHTML
}

async function loadFlowchart() {
  if (!store.currentFile?.path || !store.isPhpFile) return
  
  error.value = null
  
  try {
    if (viewMode.value === 'method' && selectedMethod.value) {
      await store.fetchFlowchart(selectedMethod.value.name)
    } else if (viewMode.value === 'controller' && isController.value) {
      await store.fetchControllerFlowchart()
    } else {
      await store.fetchFlowchart()
    }
    
    await nextTick()
    await renderFlowchart()
  } catch (e) {
    error.value = e.message || 'Failed to load flowchart'
  }
}

function selectMethod(method) {
  selectedMethod.value = method
  viewMode.value = 'method'
  loadFlowchart()
}

watch(() => store.flowchart, async (newVal) => {
  if (newVal) {
    await nextTick()
    await renderFlowchart()
  }
})

watch(() => store.currentFile?.path, () => {
  selectedMethod.value = null
  viewMode.value = 'class'
  error.value = null
  if (store.currentFile?.path && store.isPhpFile) {
    loadFlowchart()
  }
})

onMounted(() => {
  initMermaid()
  if (store.currentFile?.path && store.isPhpFile) {
    loadFlowchart()
  }
})
</script>

<template>
  <div class="flex h-full">
    <!-- Flowchart Panel -->
    <div class="flex-1 flex flex-col overflow-hidden">
      <!-- Empty State -->
      <div v-if="!store.currentFile" class="flex-1 flex items-center justify-center">
        <div class="text-center">
          <div class="text-6xl mb-4">📊</div>
          <h3 class="text-lg font-medium text-obsidian-300 mb-2">No File Selected</h3>
          <p class="text-obsidian-500 text-sm">Select a PHP file to view its flowchart</p>
        </div>
      </div>

      <!-- Non-PHP File -->
      <div v-else-if="!store.isPhpFile" class="flex-1 flex items-center justify-center">
        <div class="text-center">
          <div class="text-6xl mb-4">📄</div>
          <h3 class="text-lg font-medium text-obsidian-300 mb-2">Not a PHP File</h3>
          <p class="text-obsidian-500 text-sm">Flowcharts are only available for PHP files</p>
        </div>
      </div>

      <template v-else>
        <!-- Header -->
        <div class="flex-shrink-0 px-4 py-3 bg-obsidian-900/50 border-b border-obsidian-800/50">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
              <span class="text-lg">📊</span>
              <div>
                <h3 class="text-sm font-medium text-white">
                  {{ viewMode === 'method' && selectedMethod ? selectedMethod.fullName : store.currentFile?.name }}
                </h3>
                <p class="text-xs text-obsidian-500">
                  {{ viewMode === 'method' ? 'Method Flow' : viewMode === 'controller' ? 'Controller Actions' : 'Class Structure' }}
                </p>
              </div>
            </div>
            
            <div class="flex items-center gap-2">
              <button 
                @click="viewMode = 'class'; loadFlowchart()"
                :class="[
                  'btn-ghost text-xs',
                  viewMode === 'class' && 'bg-obsidian-800 text-white'
                ]"
              >
                Class View
              </button>
              <button 
                v-if="isController"
                @click="viewMode = 'controller'; loadFlowchart()"
                :class="[
                  'btn-ghost text-xs',
                  viewMode === 'controller' && 'bg-obsidian-800 text-white'
                ]"
              >
                Controller View
              </button>
              <button 
                @click="loadFlowchart()"
                class="btn-ghost p-2"
                :disabled="store.loading || rendering"
                title="Refresh"
              >
                <svg class="w-4 h-4" :class="{ 'animate-spin': store.loading || rendering }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
              </button>
            </div>
          </div>
        </div>

        <!-- Flowchart Content -->
        <div class="flex-1 overflow-auto p-4">
          <!-- Loading -->
          <div v-if="store.loading || rendering" class="flex items-center justify-center h-full">
            <div class="text-center">
              <div class="loading-spinner mx-auto mb-4"></div>
              <p class="text-obsidian-400 text-sm">Generating flowchart...</p>
            </div>
          </div>

          <!-- Mermaid Container (always present, shows error or diagram) -->
          <div 
            v-show="!store.loading && !rendering"
            ref="mermaidContainer" 
            class="mermaid-container min-h-[400px]"
          ></div>
        </div>

        <!-- Mermaid Source (collapsible) -->
        <details class="border-t border-obsidian-800/50">
          <summary class="px-4 py-2 text-xs text-obsidian-500 cursor-pointer hover:text-obsidian-300">
            View Mermaid Source
          </summary>
          <pre class="px-4 py-3 text-xs font-mono text-obsidian-400 bg-obsidian-950/50 overflow-x-auto max-h-48">{{ store.flowchart }}</pre>
        </details>
      </template>
    </div>

    <!-- Method Selector Panel -->
    <div v-if="store.isPhpFile && classMethods.length" class="w-64 border-l border-obsidian-800/50 flex flex-col overflow-hidden bg-obsidian-950/30">
      <div class="px-4 py-3 border-b border-obsidian-800/50">
        <h3 class="text-sm font-medium text-obsidian-300">Methods</h3>
        <p class="text-xs text-obsidian-500 mt-1">Click to view method flow</p>
      </div>
      
      <div class="flex-1 overflow-y-auto p-2">
        <div 
          v-for="method in classMethods" 
          :key="method.fullName"
          :class="[
            'file-item',
            selectedMethod?.name === method.name && viewMode === 'method' && 'file-item-active'
          ]"
          @click="selectMethod(method)"
        >
          <span class="text-violet-400">f</span>
          <span class="truncate font-mono text-xs">{{ method.name }}()</span>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.mermaid-container {
  display: flex;
  align-items: center;
  justify-content: center;
}

.mermaid-container :deep(svg) {
  max-width: 100%;
  height: auto;
}

.mermaid-container :deep(.node rect),
.mermaid-container :deep(.node polygon),
.mermaid-container :deep(.node circle) {
  stroke-width: 2px;
}

.mermaid-container :deep(.edgePath .path) {
  stroke-width: 2px;
}
</style>
