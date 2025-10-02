import axios from 'axios'

const API_BASE_URL = import.meta.env.VITE_API_URL || 'http://localhost:8000/api'

console.log('API Base URL:', API_BASE_URL)

// Create axios instance
const api = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
  timeout: 10000, // 10 second timeout
})

// Request interceptor to add auth token
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('auth_token')
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    console.log('API Request:', config.method?.toUpperCase(), config.url, config.data)
    return config
  },
  (error) => {
    console.error('API Request Error:', error)
    return Promise.reject(error)
  }
)

// Response interceptor to handle errors
api.interceptors.response.use(
  (response) => {
    console.log('API Response:', response.status, response.config.url, response.data)
    return response
  },
  (error) => {
    console.error('API Response Error:', error.response?.status, error.response?.data, error.message)
    
    if (error.response?.status === 401) {
      // Unauthorized - redirect to login
      localStorage.removeItem('auth_token')
      localStorage.removeItem('user')
      window.location.href = '/login'
    }
    
    if (error.code === 'ECONNREFUSED' || error.code === 'ERR_NETWORK') {
      console.error('Backend server is not running or not accessible')
    }
    
    return Promise.reject(error)
  }
)

// Auth API
export const authAPI = {
  login: (credentials: { email: string; password: string }) =>
    api.post('/login', credentials),
  
  register: (userData: {
    name: string
    email: string
    password: string
    password_confirmation: string
    role: string
    phone?: string
    school_id?: number
  }) => api.post('/register', userData),
  
  logout: () => api.post('/logout'),
  
  profile: () => api.get('/profile'),
  
  updateProfile: (data: any) => api.put('/profile', data),
  
  changePassword: (data: { current_password: string; new_password: string; new_password_confirmation: string }) =>
    api.post('/change-password', data),
  
  forgotPassword: (email: string) => api.post('/forgot-password', { email }),
  
  resetPassword: (data: { token: string; email: string; password: string; password_confirmation: string }) =>
    api.post('/reset-password', data),
}

// Educational Stages API
export const educationalStagesAPI = {
  getAll: () => api.get('/educational-stages'),
  getById: (id: number) => api.get(`/educational-stages/${id}`),
  getBySchoolType: (schoolTypeId: number) => api.get(`/educational-stages/by-school-type/${schoolTypeId}`),
  create: (data: any) => api.post('/educational-stages', data),
  update: (id: number, data: any) => api.put(`/educational-stages/${id}`, data),
  delete: (id: number) => api.delete(`/educational-stages/${id}`),
  getSubjects: (stageId: number) => api.get(`/educational-stages/${stageId}/subjects`),
}

// Subjects API
export const subjectsAPI = {
  getAll: (params?: any) => api.get('/subjects', { params }),
  getById: (id: number) => api.get(`/subjects/${id}`),
  getByStage: (stageId: number) => api.get(`/subjects/by-stage/${stageId}`),
  getByPath: (pathId: number) => api.get(`/subjects/by-path/${pathId}`),
  create: (data: any) => api.post('/subjects', data),
  update: (id: number, data: any) => api.put(`/subjects/${id}`, data),
  delete: (id: number) => api.delete(`/subjects/${id}`),
  deleteMultiple: (ids: number[]) => api.post('/subjects/delete-multiple', { ids }),
}

// Content API
export const contentAPI = {
  getAll: (params?: any) => api.get('/content', { params }),
  getById: (id: number) => api.get(`/content/${id}`),
  search: (query: string) => api.get('/content/search', { params: { q: query } }),
  getBySubject: (subjectId: number) => api.get(`/content/by-subject/${subjectId}`),
  getByStage: (stageId: number) => api.get(`/content/by-stage/${stageId}`),
  create: (data: any) => api.post('/content', data),
  update: (id: number, data: any) => api.put(`/content/${id}`, data),
  delete: (id: number) => api.delete(`/content/${id}`),
}

// Users API (Admin only)
export const usersAPI = {
  getAll: (params?: any) => api.get('/users', { params }),
  getById: (id: number) => api.get(`/users/${id}`),
  create: (data: any) => api.post('/users', data),
  update: (id: number, data: any) => api.put(`/users/${id}`, data),
  delete: (id: number) => api.delete(`/users/${id}`),
  getTeachersByStage: (stageId: number) => api.get(`/users/teachers/by-stage/${stageId}`),
  getTeachersBySubject: (subjectId: number) => api.get(`/users/teachers/by-subject/${subjectId}`),
  getStudentsByStage: (stageId: number) => api.get(`/users/students/by-stage/${stageId}`),
  getStudentsBySubject: (subjectId: number) => api.get(`/users/students/by-subject/${subjectId}`),
}

// School Types API
export const schoolTypesAPI = {
  getAll: (params?: any) => api.get('/school-types', { params }),
  getById: (id: number) => api.get(`/school-types/${id}`),
  create: (data: any) => api.post('/school-types', data),
  update: (id: number, data: any) => api.put(`/school-types/${id}`, data),
  delete: (id: number) => api.delete(`/school-types/${id}`),
}

// Subject Classes API
export const subjectClassesAPI = {
  getAll: (params?: any) => api.get('/subject-classes', { params }),
  getById: (id: number) => api.get(`/subject-classes/${id}`),
  getByStage: (stageId: number) => api.get(`/subject-classes/by-stage/${stageId}`),
  getBySemester: (semesterId: number) => api.get(`/subject-classes/by-semester/${semesterId}`),
  getByPath: (pathId: number) => api.get(`/subject-classes/by-path/${pathId}`),
  getBySubject: (subjectId: number) => api.get(`/subject-classes/by-subject/${subjectId}`),
  getAvailableSubjects: (stageId: number) => api.get(`/subject-classes/available-subjects/${stageId}`),
  getAvailableSemesters: (stageId: number) => api.get(`/subject-classes/available-semesters/${stageId}`),
  getAvailablePaths: (stageId: number) => api.get(`/subject-classes/available-paths/${stageId}`),
  create: (data: any) => api.post('/subject-classes', data),
  update: (id: number, data: any) => api.put(`/subject-classes/${id}`, data),
  delete: (id: number) => api.delete(`/subject-classes/${id}`),
  deleteMultiple: (ids: number[]) => api.post('/subject-classes/delete-multiple', { ids }),
}

// Semesters API
export const semestersAPI = {
  getAll: (params?: any) => api.get('/semesters', { params }),
  getById: (id: number) => api.get(`/semesters/${id}`),
  getByStage: (stageId: number) => api.get(`/semesters/by-stage/${stageId}`),
  create: (data: any) => api.post('/semesters', data),
  update: (id: number, data: any) => api.put(`/semesters/${id}`, data),
  delete: (id: number) => api.delete(`/semesters/${id}`),
}

// Levels API
export const levelsAPI = {
  getAll: (params?: any) => api.get('/levels', { params }),
  getById: (id: number) => api.get(`/levels/${id}`),
  getByStage: (stageId: number) => api.get(`/levels/by-stage/${stageId}`),
  getByNumber: (number: number) => api.get(`/levels/by-number/${number}`),
  create: (data: any) => api.post('/levels', data),
  update: (id: number, data: any) => api.put(`/levels/${id}`, data),
  delete: (id: number) => api.delete(`/levels/${id}`),
  deleteMultiple: (ids: number[]) => api.post('/levels/delete-multiple', { ids }),
}

// Dashboard API
export const dashboardAPI = {
  getAdminStats: () => api.get('/dashboard/admin-stats'),
  getTeacherStats: () => api.get('/dashboard/teacher-stats'),
  getStudentStats: () => api.get('/dashboard/student-stats'),
  getContentStats: () => api.get('/dashboard/content-stats'),
  getUserStats: () => api.get('/dashboard/user-stats'),
}

// General API service for direct axios calls
export const apiService = api

export default api 