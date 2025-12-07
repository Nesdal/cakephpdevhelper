<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue'
import { useProjectStore } from '../stores/project'
import cytoscape from 'cytoscape'

const store = useProjectStore()
const graphContainer = ref(null)
const viewMode = ref('file') // 'file' or 'project'
const error = ref(null)
let cy = null

const nodeColors = {
  controller: { bg: '#3b82f6', border: '#60a5fa' },
  table: { bg: '#10b981', border: '#34d399' },
  entity: { bg: '#8b5cf6', border: '#a78bfa' },
  command: { bg: '#f59e0b', border: '#fbbf24' },
  component: { bg: '#ec4899', border: '#f472b6' },
  behavior: { bg: '#06b6d4', border: '#22d3ee' },
  helper: { bg: '#84cc16', border: '#a3e635' },
  middleware: { bg: '#f97316', border: '#fb923c' },
  service: { bg: '#6366f1', border: '#818cf8' },
  interface: { bg: '#64748b', border: '#94a3b8' },
  trait: { bg: '#78716c', border: '#a8a29e' },
  class: { bg: '#475569', border: '#64748b' },
  abstract: { bg: '#334155', border: '#475569' },
  external: { bg: '#1e293b', border: '#334155' },
}

const edgeColors = {
  extends: '#f59e0b',
  implements: '#10b981',
  uses: '#8b5cf6',
  calls: '#3b82f6',
}

function getNodeStyle(type) {
  const colors = nodeColors[type] || nodeColors.class
  return {
    'background-color': colors.bg,
    'border-color': colors.border,
  }
}

function createCytoscape() {
  if (!graphContainer.value || !store.dependencies) return

  // Destroy existing instance
  if (cy) {
    cy.destroy()
    cy = null
  }

  const elements = []

  // Add nodes
  for (const node of store.dependencies.nodes || []) {
    elements.push({
      data: {
        id: node.id,
        label: node.id,
        type: node.type || 'class',
        external: node.external || false,
        file: node.file,
      },
    })
  }

  // Add edges
  for (const edge of store.dependencies.edges || []) {
    elements.push({
      data: {
        id: `${edge.source}-${edge.target}-${edge.type}`,
        source: edge.source,
        target: edge.target,
        type: edge.type,
      },
    })
  }

  cy = cytoscape({
    container: graphContainer.value,
    elements,
    style: [
      {
        selector: 'node',
        style: {
          'label': 'data(label)',
          'text-valign': 'center',
          'text-halign': 'center',
          'font-size': '12px',
          'font-family': 'JetBrains Mono, monospace',
          'color': '#f4f4f5',
          'text-outline-color': '#0f0f12',
          'text-outline-width': 2,
          'width': 'label',
          'height': 40,
          'padding': '20px',
          'shape': 'roundrectangle',
          'border-width': 2,
        },
      },
      // Node type styles
      ...Object.entries(nodeColors).map(([type, colors]) => ({
        selector: `node[type="${type}"]`,
        style: {
          'background-color': colors.bg,
          'border-color': colors.border,
        },
      })),
      {
        selector: 'node[external]',
        style: {
          'background-color': nodeColors.external.bg,
          'border-color': nodeColors.external.border,
          'border-style': 'dashed',
        },
      },
      {
        selector: 'edge',
        style: {
          'width': 2,
          'line-color': '#64748b',
          'target-arrow-color': '#64748b',
          'target-arrow-shape': 'triangle',
          'curve-style': 'bezier',
          'arrow-scale': 1.2,
        },
      },
      // Edge type styles
      ...Object.entries(edgeColors).map(([type, color]) => ({
        selector: `edge[type="${type}"]`,
        style: {
          'line-color': color,
          'target-arrow-color': color,
        },
      })),
      {
        selector: 'edge[type="implements"]',
        style: {
          'line-style': 'dashed',
        },
      },
      {
        selector: ':selected',
        style: {
          'border-width': 3,
          'border-color': '#f59e0b',
        },
      },
    ],
    layout: {
      name: 'cose',
      idealEdgeLength: 150,
      nodeOverlap: 20,
      refresh: 20,
      fit: true,
      padding: 40,
      randomize: false,
      componentSpacing: 100,
      nodeRepulsion: 8000,
      edgeElasticity: 100,
      nestingFactor: 5,
      gravity: 80,
      numIter: 1000,
      initialTemp: 200,
      coolingFactor: 0.95,
      minTemp: 1.0,
    },
    minZoom: 0.2,
    maxZoom: 3,
    wheelSensitivity: 0.3,
  })

  // Add click handler
  cy.on('tap', 'node', (evt) => {
    const node = evt.target
    console.log('Clicked node:', node.data())
  })
}

async function loadDependencies() {
  error.value = null
  
  try {
    if (viewMode.value === 'project') {
      await store.fetchProjectDependencies('src')
    } else if (store.currentFile?.path && store.isPhpFile) {
      await store.fetchFileDependencies()
    }
    
    await nextTick()
    createCytoscape()
  } catch (e) {
    error.value = e.message
  }
}

function fitGraph() {
  if (cy) {
    cy.fit(40)
  }
}

function resetZoom() {
  if (cy) {
    cy.zoom(1)
    cy.center()
  }
}

watch(() => store.dependencies, () => {
  nextTick(() => createCytoscape())
})

watch(() => store.currentFile?.path, () => {
  if (viewMode.value === 'file' && store.currentFile?.path && store.isPhpFile) {
    loadDependencies()
  }
})

onMounted(() => {
  if (store.currentFile?.path && store.isPhpFile) {
    loadDependencies()
  }
})

onUnmounted(() => {
  if (cy) {
    cy.destroy()
    cy = null
  }
})
</script>

<template>
  <div class="flex flex-col h-full">
    <!-- Header -->
    <div class="flex-shrink-0 px-4 py-3 bg-obsidian-900/50 border-b border-obsidian-800/50">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
          <span class="text-lg">🔗</span>
          <div>
            <h3 class="text-sm font-medium text-white">
              {{ viewMode === 'project' ? 'Project Dependencies' : (store.currentFile?.name || 'Dependencies') }}
            </h3>
            <p class="text-xs text-obsidian-500">
              {{ store.dependencies?.nodes?.length || 0 }} nodes, {{ store.dependencies?.edges?.length || 0 }} edges
            </p>
          </div>
        </div>
        
        <div class="flex items-center gap-2">
          <button 
            @click="viewMode = 'file'; loadDependencies()"
            :class="[
              'btn-ghost text-xs',
              viewMode === 'file' && 'bg-obsidian-800 text-white'
            ]"
            :disabled="!store.currentFile?.path"
          >
            File View
          </button>
          <button 
            @click="viewMode = 'project'; loadDependencies()"
            :class="[
              'btn-ghost text-xs',
              viewMode === 'project' && 'bg-obsidian-800 text-white'
            ]"
          >
            Project View
          </button>
          <div class="w-px h-4 bg-obsidian-700"></div>
          <button @click="fitGraph()" class="btn-ghost p-2" title="Fit to screen">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
            </svg>
          </button>
          <button @click="resetZoom()" class="btn-ghost p-2" title="Reset zoom">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
          </button>
          <button 
            @click="loadDependencies()" 
            class="btn-ghost p-2"
            :disabled="store.loading"
            title="Refresh"
          >
            <svg class="w-4 h-4" :class="{ 'animate-spin': store.loading }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Graph Content -->
    <div class="flex-1 relative overflow-hidden">
      <!-- Loading -->
      <div v-if="store.loading" class="absolute inset-0 flex items-center justify-center bg-obsidian-950/50 z-10">
        <div class="text-center">
          <div class="loading-spinner mx-auto mb-4"></div>
          <p class="text-obsidian-400 text-sm">Analyzing dependencies...</p>
        </div>
      </div>

      <!-- Error -->
      <div v-if="error" class="absolute inset-0 flex items-center justify-center">
        <div class="text-center max-w-md">
          <div class="text-4xl mb-4">⚠️</div>
          <h3 class="text-lg font-medium text-red-400 mb-2">Analysis Error</h3>
          <p class="text-obsidian-500 text-sm">{{ error }}</p>
          <button @click="loadDependencies()" class="btn-primary mt-4">Try Again</button>
        </div>
      </div>

      <!-- Empty State -->
      <div v-else-if="!store.dependencies && !store.loading" class="absolute inset-0 flex items-center justify-center">
        <div class="text-center">
          <div class="text-6xl mb-4">🔗</div>
          <h3 class="text-lg font-medium text-obsidian-300 mb-2">No Dependencies</h3>
          <p class="text-obsidian-500 text-sm mb-4">
            {{ viewMode === 'file' ? 'Select a PHP file to view its dependencies' : 'Load project dependencies to see the full graph' }}
          </p>
          <button v-if="viewMode === 'project'" @click="loadDependencies()" class="btn-primary">
            Load Project Dependencies
          </button>
        </div>
      </div>

      <!-- Graph Container -->
      <div 
        ref="graphContainer" 
        class="absolute inset-0"
        :style="{ visibility: store.dependencies && !store.loading ? 'visible' : 'hidden' }"
      ></div>
    </div>

    <!-- Legend -->
    <div class="flex-shrink-0 px-4 py-3 bg-obsidian-900/50 border-t border-obsidian-800/50">
      <div class="flex flex-wrap items-center gap-4 text-xs">
        <span class="text-obsidian-500">Nodes:</span>
        <div v-for="(colors, type) in nodeColors" :key="type" class="flex items-center gap-1">
          <span class="w-3 h-3 rounded" :style="{ backgroundColor: colors.bg }"></span>
          <span class="text-obsidian-400 capitalize">{{ type }}</span>
        </div>
      </div>
      <div class="flex flex-wrap items-center gap-4 text-xs mt-2">
        <span class="text-obsidian-500">Edges:</span>
        <div v-for="(color, type) in edgeColors" :key="type" class="flex items-center gap-1">
          <span class="w-4 h-0.5" :style="{ backgroundColor: color }"></span>
          <span class="text-obsidian-400 capitalize">{{ type }}</span>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Cytoscape container */
</style>

