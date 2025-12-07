<script setup>
import { ref, onMounted, watch } from 'vue'
import { useProjectStore } from '../stores/project'
import FileTreeItem from './FileTreeItem.vue'

const store = useProjectStore()
const expandedDirs = ref(new Set())
const childrenCache = ref({})
const loadingDirs = ref(new Set())

const fileIcons = {
  php: '🐘',
  js: '📜',
  json: '📋',
  css: '🎨',
  scss: '🎨',
  html: '🌐',
  twig: '🌿',
  md: '📝',
  txt: '📄',
  yaml: '⚙️',
  yml: '⚙️',
  xml: '📰',
  sql: '🗃️',
  sh: '💻',
  default: '📄',
  directory: '📁',
  directoryOpen: '📂',
}

function getFileIcon(item) {
  if (item.type === 'directory') {
    return expandedDirs.value.has(item.path) ? fileIcons.directoryOpen : fileIcons.directory
  }
  return fileIcons[item.extension] || fileIcons.default
}

function getFileClass(item) {
  if (item.type === 'directory') return 'text-electric-400'
  switch (item.extension) {
    case 'php': return 'text-violet-400'
    case 'js': return 'text-yellow-400'
    case 'json': return 'text-emerald-400'
    case 'css':
    case 'scss': return 'text-pink-400'
    default: return 'text-obsidian-300'
  }
}

async function toggleDirectory(item) {
  const path = item.path
  
  if (expandedDirs.value.has(path)) {
    expandedDirs.value.delete(path)
  } else {
    if (!childrenCache.value[path]) {
      loadingDirs.value.add(path)
      try {
        const children = await store.fetchDirectoryTree(path)
        childrenCache.value[path] = children
      } finally {
        loadingDirs.value.delete(path)
      }
    }
    expandedDirs.value.add(path)
  }
}

async function selectFile(item) {
  if (item.type === 'directory') {
    await toggleDirectory(item)
  } else {
    await store.fetchFileContent(item.path)
  }
}

function isSelected(item) {
  return store.currentFile?.path === item.path
}

onMounted(async () => {
  if (store.hasProject && store.directoryTree.length === 0) {
    await store.fetchDirectoryTree()
  }
})

watch(() => store.hasProject, async (hasProject) => {
  if (hasProject && store.directoryTree.length === 0) {
    await store.fetchDirectoryTree()
  }
})
</script>

<template>
  <div class="flex flex-col h-full">
    <!-- Header -->
    <div class="px-4 py-3 border-b border-obsidian-800/50">
      <div class="flex items-center justify-between">
        <span class="text-sm font-medium text-obsidian-300">Explorer</span>
        <button 
          @click="store.fetchDirectoryTree()"
          class="btn-ghost p-1.5 text-obsidian-400 hover:text-white"
          title="Refresh"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
        </button>
      </div>
    </div>

    <!-- File Tree -->
    <div class="flex-1 overflow-y-auto p-2">
      <div v-if="store.loading && store.directoryTree.length === 0" class="flex items-center justify-center py-8">
        <div class="loading-spinner"></div>
      </div>

      <div v-else-if="store.directoryTree.length === 0" class="text-center py-8 text-obsidian-500 text-sm">
        No files found
      </div>

      <template v-else>
        <FileTreeItem 
          v-for="item in store.directoryTree"
          :key="item.path"
          :item="item"
          :depth="0"
          :expanded-dirs="expandedDirs"
          :children-cache="childrenCache"
          :loading-dirs="loadingDirs"
          :get-file-icon="getFileIcon"
          :get-file-class="getFileClass"
          :toggle-directory="toggleDirectory"
          :select-file="selectFile"
          :is-selected="isSelected"
        />
      </template>
    </div>

    <!-- CakePHP Classes Quick Access -->
    <div v-if="store.cakePHPClasses" class="border-t border-obsidian-800/50">
      <div class="px-4 py-2 flex items-center justify-between cursor-pointer hover:bg-obsidian-800/30">
        <span class="text-xs font-medium text-obsidian-400">CakePHP Classes</span>
        <span class="text-xs text-obsidian-500">
          {{ Object.values(store.cakePHPClasses).flat().length }} total
        </span>
      </div>
    </div>
  </div>
</template>
