import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { projectApi, filesApi, analysisApi, aiApi } from '../api'

export const useProjectStore = defineStore('project', () => {
  // State
  const project = ref(null)
  const currentFile = ref(null)
  const fileContent = ref(null)
  const fileStructure = ref(null)
  const directoryTree = ref([])
  const currentPath = ref(null)
  const cakePHPClasses = ref(null)
  const loading = ref(false)
  const error = ref(null)
  
  // AI state
  const aiStatus = ref(null)
  const aiResult = ref(null)
  const aiLoading = ref(false)
  
  // Analysis state
  const flowchart = ref(null)
  const dependencies = ref(null)

  // Computed
  const hasProject = computed(() => project.value?.hasProject === true)
  const projectName = computed(() => project.value?.name || 'No Project')
  const isPhpFile = computed(() => currentFile.value?.extension === 'php')
  const aiAvailable = computed(() => aiStatus.value?.available === true)

  // Actions
  async function fetchProjectStatus() {
    try {
      loading.value = true
      error.value = null
      const response = await projectApi.getStatus()
      project.value = response.data
    } catch (e) {
      error.value = e.response?.data?.error || e.message
    } finally {
      loading.value = false
    }
  }

  async function setProjectPath(path) {
    try {
      loading.value = true
      error.value = null
      const response = await projectApi.setProject(path)
      if (response.data.success) {
        project.value = response.data.project
        await fetchDirectoryTree()
        await fetchCakePHPClasses()
      }
      return response.data
    } catch (e) {
      error.value = e.response?.data?.error || e.message
      throw e
    } finally {
      loading.value = false
    }
  }

  async function clearProject() {
    try {
      await projectApi.clearProject()
      project.value = null
      currentFile.value = null
      fileContent.value = null
      fileStructure.value = null
      directoryTree.value = []
      cakePHPClasses.value = null
      flowchart.value = null
      dependencies.value = null
    } catch (e) {
      error.value = e.response?.data?.error || e.message
    }
  }

  async function fetchDirectoryTree(path = null) {
    try {
      const response = await filesApi.listDirectory(path)
      if (path === null) {
        directoryTree.value = response.data.items
      }
      currentPath.value = path
      return response.data.items
    } catch (e) {
      error.value = e.response?.data?.error || e.message
      return []
    }
  }

  async function fetchFileContent(path) {
    try {
      loading.value = true
      error.value = null
      const response = await filesApi.getFile(path)
      currentFile.value = {
        path: response.data.path,
        name: response.data.name,
        extension: response.data.extension,
        size: response.data.size,
        lines: response.data.lines,
      }
      fileContent.value = response.data.content
      
      // Auto-parse PHP files
      if (response.data.extension === 'php') {
        await parseCurrentFile()
      } else {
        fileStructure.value = null
      }
      
      return response.data
    } catch (e) {
      error.value = e.response?.data?.error || e.message
      throw e
    } finally {
      loading.value = false
    }
  }

  async function parseCurrentFile() {
    if (!currentFile.value?.path) return
    
    try {
      const response = await analysisApi.parseFile(currentFile.value.path)
      fileStructure.value = response.data.structure
      return response.data.structure
    } catch (e) {
      console.error('Parse error:', e)
      fileStructure.value = null
    }
  }

  async function fetchCakePHPClasses() {
    try {
      const response = await projectApi.getCakePHPClasses()
      cakePHPClasses.value = response.data.classes
      return response.data.classes
    } catch (e) {
      console.error('Failed to fetch CakePHP classes:', e)
    }
  }

  async function fetchFlowchart(method = null) {
    if (!currentFile.value?.path) return
    
    try {
      loading.value = true
      const response = await analysisApi.getMethodFlowchart(currentFile.value.path, method)
      flowchart.value = response.data.mermaid
      return response.data.mermaid
    } catch (e) {
      error.value = e.response?.data?.error || e.message
    } finally {
      loading.value = false
    }
  }

  async function fetchControllerFlowchart() {
    if (!currentFile.value?.path) return
    
    try {
      loading.value = true
      const response = await analysisApi.getControllerFlowchart(currentFile.value.path)
      flowchart.value = response.data.mermaid
      return response.data.mermaid
    } catch (e) {
      error.value = e.response?.data?.error || e.message
    } finally {
      loading.value = false
    }
  }

  async function fetchFileDependencies() {
    if (!currentFile.value?.path) return
    
    try {
      loading.value = true
      const response = await analysisApi.getFileDependencies(currentFile.value.path)
      dependencies.value = response.data.dependencies
      return response.data.dependencies
    } catch (e) {
      error.value = e.response?.data?.error || e.message
    } finally {
      loading.value = false
    }
  }

  async function fetchProjectDependencies(directory = 'src') {
    try {
      loading.value = true
      const response = await analysisApi.getProjectDependencies(directory)
      dependencies.value = response.data.graph
      return response.data.graph
    } catch (e) {
      error.value = e.response?.data?.error || e.message
    } finally {
      loading.value = false
    }
  }

  // AI Actions
  async function fetchAiStatus() {
    try {
      const response = await aiApi.getStatus()
      aiStatus.value = response.data
      return response.data
    } catch (e) {
      aiStatus.value = { available: false }
    }
  }

  async function explainCode(method = null, model = null) {
    if (!currentFile.value?.path) return
    
    try {
      aiLoading.value = true
      aiResult.value = null
      const response = await aiApi.explain(currentFile.value.path, method, model)
      aiResult.value = response.data
      return response.data
    } catch (e) {
      aiResult.value = { success: false, error: e.response?.data?.error || e.message }
    } finally {
      aiLoading.value = false
    }
  }

  async function fullAnalysis(method = null, model = null) {
    if (!currentFile.value?.path) return
    
    try {
      aiLoading.value = true
      aiResult.value = null
      const response = await aiApi.fullAnalysis(currentFile.value.path, method, model)
      aiResult.value = response.data
      return response.data
    } catch (e) {
      aiResult.value = { success: false, error: e.response?.data?.error || e.message }
    } finally {
      aiLoading.value = false
    }
  }

  function clearAiResult() {
    aiResult.value = null
  }

  function clearError() {
    error.value = null
  }

  return {
    // State
    project,
    currentFile,
    fileContent,
    fileStructure,
    directoryTree,
    currentPath,
    cakePHPClasses,
    loading,
    error,
    aiStatus,
    aiResult,
    aiLoading,
    flowchart,
    dependencies,
    
    // Computed
    hasProject,
    projectName,
    isPhpFile,
    aiAvailable,
    
    // Actions
    fetchProjectStatus,
    setProjectPath,
    clearProject,
    fetchDirectoryTree,
    fetchFileContent,
    parseCurrentFile,
    fetchCakePHPClasses,
    fetchFlowchart,
    fetchControllerFlowchart,
    fetchFileDependencies,
    fetchProjectDependencies,
    fetchAiStatus,
    explainCode,
    fullAnalysis,
    clearAiResult,
    clearError,
  }
})

