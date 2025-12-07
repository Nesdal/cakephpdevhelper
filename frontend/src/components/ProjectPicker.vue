<script setup>
import { ref } from 'vue'
import { useProjectStore } from '../stores/project'

const emit = defineEmits(['close', 'project-set'])
const store = useProjectStore()

const projectPath = ref('')
const validating = ref(false)
const validationResult = ref(null)
const error = ref(null)

async function validatePath() {
  if (!projectPath.value.trim()) {
    error.value = 'Please enter a path'
    return
  }

  try {
    validating.value = true
    error.value = null
    validationResult.value = null
    
    const result = await store.setProjectPath(projectPath.value.trim())
    
    if (result.success) {
      validationResult.value = result
      emit('project-set')
    } else {
      error.value = result.errors?.join(', ') || result.error || 'Invalid path'
    }
  } catch (e) {
    error.value = e.response?.data?.errors?.join(', ') || e.response?.data?.error || e.message
  } finally {
    validating.value = false
  }
}

function handleKeydown(e) {
  if (e.key === 'Enter') {
    validatePath()
  } else if (e.key === 'Escape') {
    emit('close')
  }
}
</script>

<template>
  <div class="fixed inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center z-50 animate-fade-in">
    <div class="glass-panel max-w-lg w-full mx-4 animate-slide-up">
      <!-- Header -->
      <div class="px-6 py-4 border-b border-obsidian-700/50">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-ember-500 to-ember-700 flex items-center justify-center">
              <span class="text-xl">📂</span>
            </div>
            <div>
              <h2 class="text-lg font-display font-semibold text-white">Select Project</h2>
              <p class="text-xs text-obsidian-400">Enter the path to your CakePHP 5 project</p>
            </div>
          </div>
          <button 
            @click="$emit('close')" 
            class="btn-ghost p-2 text-obsidian-400 hover:text-white"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
      </div>

      <!-- Content -->
      <div class="p-6 space-y-4">
        <div>
          <label class="block text-sm font-medium text-obsidian-300 mb-2">Project Path</label>
          <input
            v-model="projectPath"
            @keydown="handleKeydown"
            type="text"
            placeholder="/path/to/your/cakephp-project"
            class="input-field font-mono text-sm"
            :disabled="validating"
            autofocus
          />
        </div>

        <!-- Error Message -->
        <div v-if="error" class="flex items-start gap-3 p-4 bg-red-900/30 border border-red-700/50 rounded-lg">
          <span class="text-red-400 text-lg">⚠️</span>
          <div>
            <p class="text-red-400 text-sm font-medium">Validation Error</p>
            <p class="text-red-300 text-sm mt-1">{{ error }}</p>
          </div>
        </div>

        <!-- Success Message -->
        <div v-if="validationResult?.success" class="flex items-start gap-3 p-4 bg-emerald-900/30 border border-emerald-700/50 rounded-lg">
          <span class="text-emerald-400 text-lg">✅</span>
          <div>
            <p class="text-emerald-400 text-sm font-medium">Project Loaded</p>
            <p class="text-emerald-300 text-sm mt-1">
              {{ validationResult.isCakePHP ? 'CakePHP project detected!' : 'Project loaded (not a CakePHP project)' }}
            </p>
          </div>
        </div>

        <!-- Hints -->
        <div class="p-4 bg-obsidian-800/50 rounded-lg">
          <p class="text-obsidian-400 text-sm mb-2">💡 Tips:</p>
          <ul class="text-obsidian-500 text-xs space-y-1">
            <li>• Enter the absolute path to your CakePHP project root</li>
            <li>• The folder should contain <code class="text-obsidian-400">composer.json</code> and <code class="text-obsidian-400">src/</code></li>
            <li>• Example: <code class="text-obsidian-400">/var/www/my-cake-app</code></li>
          </ul>
        </div>
      </div>

      <!-- Footer -->
      <div class="px-6 py-4 border-t border-obsidian-700/50 flex justify-end gap-3">
        <button @click="$emit('close')" class="btn-secondary">
          Cancel
        </button>
        <button 
          @click="validatePath" 
          :disabled="validating || !projectPath.trim()"
          class="btn-primary flex items-center gap-2"
        >
          <span v-if="validating" class="loading-spinner w-4 h-4"></span>
          <span>{{ validating ? 'Validating...' : 'Load Project' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

