<script setup>
import { onMounted, ref } from 'vue'
import { useProjectStore } from './stores/project'
import ProjectPicker from './components/ProjectPicker.vue'
import FileExplorer from './components/FileExplorer.vue'
import CodeViewer from './components/CodeViewer.vue'
import CodeStructureViewer from './components/CodeStructureViewer.vue'
import DependencyGraph from './components/DependencyGraph.vue'
import AIPanel from './components/AIPanel.vue'
import StatusBar from './components/StatusBar.vue'

const store = useProjectStore()
const activeTab = ref('code')
const showProjectPicker = ref(false)

const tabs = [
  { id: 'code', label: 'Code', icon: '📝' },
  { id: 'structure', label: 'Structure', icon: '🏗️' },
  { id: 'dependencies', label: 'Dependencies', icon: '🔗' },
  { id: 'ai', label: 'AI Analysis', icon: '🤖' },
]

onMounted(async () => {
  await store.fetchProjectStatus()
  await store.fetchAiStatus()
  
  if (!store.hasProject) {
    showProjectPicker.value = true
  }
})

function handleProjectSet() {
  showProjectPicker.value = false
}

function openProjectPicker() {
  showProjectPicker.value = true
}
</script>

<template>
  <div class="min-h-screen flex flex-col">
    <!-- Header -->
    <header class="glass-panel-dark border-b border-obsidian-800/50 px-6 py-4">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-electric-500 to-electric-700 flex items-center justify-center shadow-lg glow-blue">
              <span class="text-xl">🔍</span>
            </div>
            <div>
              <h1 class="text-xl font-display font-semibold text-white">CodeExplorer</h1>
              <p class="text-xs text-obsidian-400">CakePHP 5 Analyzer</p>
            </div>
          </div>
        </div>
        
        <div class="flex items-center gap-4">
          <button 
            @click="openProjectPicker"
            class="btn-secondary flex items-center gap-2"
          >
            <span>📁</span>
            <span>{{ store.hasProject ? store.projectName : 'Select Project' }}</span>
          </button>
        </div>
      </div>
    </header>

    <!-- Main Content -->
    <div class="flex-1 flex overflow-hidden">
      <!-- Sidebar - File Explorer -->
      <aside class="w-72 glass-panel-dark border-r border-obsidian-800/50 flex flex-col">
        <FileExplorer v-if="store.hasProject" />
        <div v-else class="flex-1 flex items-center justify-center p-6 text-center">
          <div>
            <div class="text-4xl mb-4">📂</div>
            <p class="text-obsidian-400 text-sm">Select a CakePHP project to get started</p>
          </div>
        </div>
      </aside>

      <!-- Main Panel -->
      <main class="flex-1 flex flex-col overflow-hidden">
        <!-- Tab Bar -->
        <div class="glass-panel-dark border-b border-obsidian-800/50 px-4">
          <div class="flex items-center gap-1">
            <button
              v-for="tab in tabs"
              :key="tab.id"
              @click="activeTab = tab.id"
              :class="[
                'tab-button',
                activeTab === tab.id && 'tab-button-active'
              ]"
            >
              <span class="mr-2">{{ tab.icon }}</span>
              {{ tab.label }}
            </button>
          </div>
        </div>

        <!-- Tab Content -->
        <div class="flex-1 overflow-hidden">
          <Transition name="fade" mode="out-in">
            <CodeViewer v-if="activeTab === 'code'" />
            <CodeStructureViewer v-else-if="activeTab === 'structure'" />
            <DependencyGraph v-else-if="activeTab === 'dependencies'" />
            <AIPanel v-else-if="activeTab === 'ai'" />
          </Transition>
        </div>
      </main>
    </div>

    <!-- Status Bar -->
    <StatusBar />

    <!-- Project Picker Modal -->
    <Transition name="fade">
      <ProjectPicker 
        v-if="showProjectPicker" 
        @close="showProjectPicker = false"
        @project-set="handleProjectSet"
      />
    </Transition>
  </div>
</template>
