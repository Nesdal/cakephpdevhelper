import axios from 'axios'

const api = axios.create({
  baseURL: '/api',
  timeout: 120000, // 2 minutes for AI requests
  headers: {
    'Content-Type': 'application/json',
  },
})

// Project API
export const projectApi = {
  getStatus: () => api.get('/project'),
  setProject: (path) => api.post('/project', { path }),
  clearProject: () => api.delete('/project'),
  validatePath: (path) => api.post('/project/validate', { path }),
  getCakePHPClasses: () => api.get('/project/classes'),
}

// Files API
export const filesApi = {
  listDirectory: (path = null) => api.get('/files/list', { params: { path } }),
  getFile: (path) => api.get('/files/content', { params: { path } }),
  searchFiles: (directory = null) => api.get('/files/search', { params: { directory } }),
}

// Analysis API
export const analysisApi = {
  parseFile: (path) => api.get('/analysis/parse', { params: { path } }),
  getMethodFlowchart: (path, method = null) => 
    api.get('/analysis/flowchart/method', { params: { path, method } }),
  getControllerFlowchart: (path) => 
    api.get('/analysis/flowchart/controller', { params: { path } }),
  getFileDependencies: (path) => 
    api.get('/analysis/dependencies/file', { params: { path } }),
  getProjectDependencies: (directory = 'src') => 
    api.get('/analysis/dependencies/project', { params: { directory } }),
  getClassDependencies: (className) => 
    api.get('/analysis/dependencies/class', { params: { class: className } }),
}

// AI API
export const aiApi = {
  getStatus: () => api.get('/ai/status'),
  explain: (path, method = null, model = null, code = null) => 
    api.post('/ai/explain', { path, method, model, code }),
  suggestRefactoring: (path, model = null, code = null) => 
    api.post('/ai/refactor', { path, model, code }),
  analyzeRisks: (path, model = null, code = null) => 
    api.post('/ai/risks', { path, model, code }),
  fullAnalysis: (path, method = null, model = null, code = null) => 
    api.post('/ai/analyze', { path, method, model, code }),
}

// Health check
export const healthCheck = () => axios.get('/health')

export default api

