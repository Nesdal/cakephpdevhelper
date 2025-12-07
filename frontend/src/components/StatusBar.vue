<script setup>
import { computed } from 'vue'
import { useProjectStore } from '../stores/project'

const store = useProjectStore()

const statusItems = computed(() => {
  const items = []
  
  // Project status
  if (store.hasProject) {
    items.push({
      icon: '📂',
      text: store.projectName,
      color: 'text-electric-400',
    })
  }
  
  // Current file
  if (store.currentFile) {
    items.push({
      icon: '📄',
      text: store.currentFile.name,
      color: 'text-obsidian-300',
    })
  }
  
  // AI status
  items.push({
    icon: store.aiAvailable ? '🤖' : '⚠️',
    text: store.aiAvailable ? 'AI Ready' : 'AI Offline',
    color: store.aiAvailable ? 'text-emerald-400' : 'text-amber-400',
  })
  
  return items
})
</script>

<template>
  <footer class="h-7 px-4 flex items-center justify-between bg-obsidian-950 border-t border-obsidian-800/50 text-xs">
    <div class="flex items-center gap-4">
      <div 
        v-for="(item, index) in statusItems" 
        :key="index"
        class="flex items-center gap-1.5"
      >
        <span>{{ item.icon }}</span>
        <span :class="item.color">{{ item.text }}</span>
      </div>
    </div>
    
    <div class="flex items-center gap-4 text-obsidian-500">
      <span>CodeExplorer v1.0.0</span>
      <span v-if="store.loading" class="flex items-center gap-1.5 text-electric-400">
        <span class="loading-spinner w-3 h-3"></span>
        Loading...
      </span>
    </div>
  </footer>
</template>

