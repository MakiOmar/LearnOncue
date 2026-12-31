import { i18n } from '@/i18n'
import axios from 'axios'

const API_BASE_URL = import.meta.env.VITE_API_URL || '/api'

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
    const locale = i18n.global.locale.value
    const contentLocale = localStorage.getItem('contentLocale') || locale
    config.headers['Accept-Language'] = locale
    config.headers['X-Content-Locale'] = contentLocale
    config.params = { locale: contentLocale, ...(config.params || {}) }
    const token = localStorage.getItem('auth_token')
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  },
  (error) => Promise.reject(error)
)

api.interceptors.response.use(
  (response) => {
    return response
  },
  (error) => {
    if (import.meta.env.DEV) {
      console.warn('API error', error.response?.status, error.config?.url)
    }

    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token')
      localStorage.removeItem('user')
      document.cookie = 'auth_token=; Path=/; Max-Age=0; SameSite=Lax'
      const base = import.meta.env.BASE_URL || '/dashboard/'
      const loginUrl = `${base}login`.replace(/([^:]\/)\/+/g, '$1')
      if (!window.location.pathname.endsWith('/login')) {
        window.location.assign(loginUrl)
      }
    }

    return Promise.reject(error)
  }
)

// Auth API
export const authAPI = {
  login: (credentials: { email: string; password: string }) =>
    api.post('/auth/login', credentials),
  
  register: (userData: {
    name: string
    email: string
    password: string
    password_confirmation: string
    role: string
    phone?: string
  }) => api.post('/auth/register', userData),
  
  logout: () => api.post('/auth/logout'),
  
  profile: () => api.get('/auth/profile'),
  
  updateProfile: (data: any) => api.put('/auth/profile', data),
  
  changePassword: (data: { current_password: string; new_password: string; new_password_confirmation: string }) =>
    api.post('/auth/change-password', data),
  
  forgotPassword: (email: string) => api.post('/auth/forgot-password', { email }),
  
  resetPassword: (data: { token: string; email: string; password: string; password_confirmation: string }) =>
    api.post('/auth/reset-password', data),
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

// Educational Paths API
export const educationalPathsAPI = {
  getAll: () => api.get('/educational-paths'),
  getById: (id: number) => api.get(`/educational-paths/${id}`),
  getByStage: (stageId: number) => api.get(`/educational-paths/by-stage/${stageId}`),
  getByLevel: (levelId: number) => api.get(`/educational-paths/by-level/${levelId}`),
  create: (data: any) => api.post('/educational-paths', data),
  update: (id: number, data: any) => api.put(`/educational-paths/${id}`, data),
  delete: (id: number) => api.delete(`/educational-paths/${id}`)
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
  checkDuplicate: (data: { translations?: Record<string, { name?: string }>; exclude_id?: number }) => api.post('/subjects/check-duplicate', data),
  bulkOperations: (data: { action: string; subject_ids: number[] }) => api.post('/subjects/bulk-operations', data),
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
  
  // User verification
  verify: (id: number) => api.post(`/users/${id}/verify`),
  unverify: (id: number) => api.post(`/users/${id}/unverify`),
  activate: (id: number) => api.post(`/users/${id}/activate`),
  deactivate: (id: number) => api.post(`/users/${id}/deactivate`),
  sendPasswordReset: (id: number) => api.post(`/users/${id}/send-password-reset`),
  
  // User notification
  notify: (id: number, data: any) => api.post(`/users/${id}/notify`, data),
  
  // Bulk operations
  bulkOperations: (data: any) => api.post('/users/bulk-operations', data),
  
  // Export/Import
  export: (params?: any) => api.get('/users/export', { params, responseType: 'blob' }),
  import: (formData: FormData) => api.post('/users/import', formData, {
    headers: {
      'Content-Type': 'multipart/form-data',
    },
  }),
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

// Courses API
export const coursesAPI = {
  getAll: (params?: any) => api.get('/courses', { params }),
  getById: (id: number) => api.get(`/courses/${id}`),
  getFeatured: () => api.get('/courses/featured'),
  getByInstructor: (instructorId: number) => api.get(`/courses/by-instructor/${instructorId}`),
  getStats: (id: number) => api.get(`/courses/${id}/stats`),
  getEnrolledUsers: (id: number) => api.get(`/courses/${id}/enrolled-users`),
  enroll: (id: number, userId: number) => api.post(`/courses/${id}/enroll`, { user_id: userId }),
  create: (data: any) => api.post('/courses', data),
  bulkOperations: (data: { action: string; course_ids: number[] }) => api.post('/courses/bulk-operations', data),
  update: (id: number, data: any) => api.put(`/courses/${id}`, data),
  delete: (id: number) => api.delete(`/courses/${id}`),
}

// Lessons API
export const lessonsAPI = {
  getAll: (params?: any) => api.get('/lessons', { params }),
  getById: (id: number) => api.get(`/lessons/${id}`),
  getByCourse: (courseId: number) => api.get(`/lessons/by-course/${courseId}`),
  getByType: (type: string) => api.get(`/lessons/by-type/${type}`),
  getProgress: (id: number) => api.get(`/lessons/${id}/progress`),
  getNext: (id: number) => api.get(`/lessons/${id}/next`),
  getPrevious: (id: number) => api.get(`/lessons/${id}/previous`),
  updateProgress: (id: number, data: any) => api.post(`/lessons/${id}/progress`, data),
  complete: (id: number) => api.post(`/lessons/${id}/complete`),
  reorder: (courseId: number, data: any) => api.post(`/lessons/reorder/${courseId}`, data),
  create: (data: any) => api.post('/lessons', data),
  update: (id: number, data: any) => api.put(`/lessons/${id}`, data),
  delete: (id: number) => api.delete(`/lessons/${id}`),
}

// Quizzes API
export const quizzesAPI = {
  getAll: (params?: any) => api.get('/quizzes', { params }),
  getById: (id: number) => api.get(`/quizzes/${id}`),
  getByCourse: (courseId: number) => api.get(`/quizzes/by-course/${courseId}`),
  getByLesson: (lessonId: number) => api.get(`/quizzes/by-lesson/${lessonId}`),
  getStats: (id: number) => api.get(`/quizzes/${id}/stats`),
  getQuestions: (id: number) => api.get(`/quizzes/${id}/questions`),
  getTakeQuestions: (id: number) => api.get(`/quizzes/${id}/take`),
  start: (id: number) => api.post(`/quizzes/${id}/start`),
  submit: (id: number, data: any) => api.post(`/quizzes/${id}/submit`, data),
  autosave: (id: number, attemptId: number, data: any) =>
    api.post(`/quizzes/${id}/attempts/${attemptId}/autosave`, data),
  abandon: (id: number, attemptId: number) =>
    api.post(`/quizzes/${id}/attempts/${attemptId}/abandon`),
  getAttempts: (id: number) => api.get(`/quizzes/${id}/attempts`),
  getResults: (id: number, attemptId?: number) =>
    api.get(`/quizzes/${id}/results`, { params: attemptId ? { attempt_id: attemptId } : {} }),
  getEssayQueue: (params?: any) => api.get('/essay-queue', { params }),
  gradeEssay: (attemptId: number, data: any) =>
    api.post(`/quiz-attempts/${attemptId}/grade-essay`, data),
  create: (data: any) => api.post('/quizzes', data),
  createForCourse: (courseId: number, data: any) => api.post(`/courses/${courseId}/quizzes`, data),
  update: (id: number, data: any) => api.put(`/quizzes/${id}`, data),
  delete: (id: number) => api.delete(`/quizzes/${id}`),
  createQuestion: (quizId: number, data: any) => api.post(`/quizzes/${quizId}/questions`, data),
  updateQuestion: (questionId: number, data: any) => api.put(`/quiz-questions/${questionId}`, data),
  deleteQuestion: (questionId: number) => api.delete(`/quiz-questions/${questionId}`),
  reorderQuestions: (quizId: number, order: number[]) =>
    api.put(`/quizzes/${quizId}/questions/reorder`, { order }),
  exportAttempts: (id: number) =>
    api.get(`/quizzes/${id}/export-attempts`, { responseType: 'blob' }),
}

// Currencies API
export const currenciesAPI = {
  getAll: (params?: any) => api.get('/currencies', { params }),
  getById: (id: number) => api.get(`/currencies/${id}`),
  getForFrontend: (locale?: string) => api.get('/currencies/frontend', { params: { locale } }),
  getSettings: () => api.get('/currencies/settings'),
  updateSettings: (data: any) => api.put('/currencies/settings', data),
  getExchangeRates: (currencyId: number) => api.get(`/currencies/${currencyId}/exchange-rates`),
  convertAmount: (data: any) => api.post('/currencies/convert', data),
  create: (data: any) => api.post('/currencies', data),
  update: (id: number, data: any) => api.put(`/currencies/${id}`, data),
  delete: (id: number) => api.delete(`/currencies/${id}`),
  updateExchangeRate: (data: any) => api.post('/currencies/exchange-rates', data),
  updateRatesFromApi: (force?: boolean) => api.post('/currencies/update-rates', { force }),
  testApiConnection: () => api.post('/currencies/test-api'),
  getApiProviders: () => api.get('/currencies/api-providers'),
}

// Dashboard API
export const dashboardAPI = {
  getAdminStats: (params?: any) => api.get('/dashboard/admin-stats', { params }),
  getTeacherStats: () => api.get('/dashboard/teacher-stats'),
  getStudentStats: () => api.get('/dashboard/student-stats'),
  getStudentProgress: () => api.get('/dashboard/student-progress'),
  getContentStats: () => api.get('/dashboard/content-stats'),
  getUserStats: () => api.get('/dashboard/user-stats'),
}

// Media Library API
export const mediaAPI = {
  getMedia: (params?: any) => api.get('/media', { params }),
  getMediaById: (id: number) => api.get(`/media/${id}`),
  uploadMedia: (formData: FormData, onProgress?: (percent: number) => void) => {
    return api.post('/media/upload', formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
      timeout: 300000,
      onUploadProgress: onProgress
        ? (event) => onProgress(event.total ? Math.round((event.loaded * 100) / event.total) : 0)
        : undefined,
    })
  },
  updateMedia: (id: number, data: any) => api.put(`/media/${id}`, data),
  deleteMedia: (id: number) => api.delete(`/media/${id}`),
  bulkDelete: (ids: number[]) => api.post('/media/bulk-delete', { ids }),
  searchMedia: (params: any) => api.get('/media/search', { params }),
  getFolders: () => api.get('/media/folders/list'),
  createFolder: (data: any) => api.post('/media/folders', data),
  updateFolder: (id: number, data: any) => api.put(`/media/folders/${id}`, data),
  deleteFolder: (id: number) => api.delete(`/media/folders/${id}`),
}

export const homepageAPI = {
  list: () => api.get('/homepage-sections'),
  show: (id: number) => api.get(`/homepage-sections/${id}`),
  create: (data: { type: string; key?: string; sort_order?: number; config?: unknown }) =>
    api.post('/homepage-sections', data),
  update: (id: number, data: { sort_order?: number; is_visible?: boolean; config?: unknown }) =>
    api.put(`/homepage-sections/${id}`, data),
  saveLocale: (id: number, payload: { locale: string; fields: Record<string, string>; items?: unknown[] }) =>
    api.put(`/homepage-sections/${id}/locale`, payload),
  reorder: (order: { id: number; sort_order: number }[]) => api.put('/homepage-sections-reorder', { order }),
}

export const chromeAPI = {
  meta: () => api.get('/chrome/meta'),
  listMenus: () => api.get('/menus'),
  getMenu: (id: number) => api.get(`/menus/${id}`),
  saveMenuItems: (id: number, items: unknown[]) => api.put(`/menus/${id}/items`, { items }),
  linkCheck: (id: number) => api.post(`/menus/${id}/link-check`),
  listRegions: () => api.get('/layout-regions'),
  getVariant: (id: number) => api.get(`/layout-variants/${id}`),
  createVariant: (regionId: number, data: unknown) => api.post(`/layout-regions/${regionId}/variants`, data),
  updateVariant: (id: number, data: unknown) => api.put(`/layout-variants/${id}`, data),
  activateVariant: (id: number) => api.post(`/layout-variants/${id}/activate`),
  deleteVariant: (id: number) => api.delete(`/layout-variants/${id}`),
}

// General API service for direct axios calls
export const apiService = api

export default api 