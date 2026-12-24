import axios from 'axios'
import { useCache, CACHE_KEYS, CACHE_INVALIDATION_RULES } from '@/composables/useCache'

const API_BASE_URL = import.meta.env.VITE_API_URL || '/api'

// Create axios instance
const api = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
  timeout: 10000,
})

// Request interceptor to add auth token
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('auth_token')
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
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
    return response
  },
  (error) => {
    console.error('API Response Error:', error.response?.status, error.response?.data, error.message)
    
    if (error.response?.status === 401) {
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

// Optimized API service with caching
class OptimizedApiService {
  private cache = useCache()

  // Generic cached GET request
  async getCached<T>(
    endpoint: string,
    cacheKey: string,
    options: {
      ttl?: number
      forceRefresh?: boolean
      params?: any
    } = {}
  ): Promise<T> {
    const { ttl, forceRefresh = false, params } = options
    const user = JSON.parse(localStorage.getItem('user') || 'null')
    const scopedKey = `${cacheKey}:${user?.id || 'guest'}:${JSON.stringify(params || {})}`

    return this.cache.fetchWithCache(
      scopedKey,
      async () => {
        const response = await api.get(endpoint, { params })
        return response.data
      },
      { ttl, forceRefresh }
    )
  }

  // Parallel requests helper
  async getParallel<T extends Record<string, any>>(
    requests: Record<string, {
      key: string
      endpoint: string
      cacheKey: string
      options?: { ttl?: number; forceRefresh?: boolean; params?: any }
    }>
  ): Promise<T> {
    const promises = Object.values(requests).map(async (req) => {
      const data = await this.getCached(req.endpoint, req.cacheKey, req.options)
      return { key: req.key, data }
    })

    const results = await Promise.all(promises)
    return results.reduce((acc, { key, data }) => {
      acc[key] = data
      return acc
    }, {} as T)
  }

  // Cache invalidation helper
  invalidateCache(pattern: string | string[]) {
    this.cache.invalidateCache(pattern)
  }

  // Generic POST request with cache invalidation
  async postWithInvalidation<T>(
    endpoint: string,
    data: any,
    invalidatePatterns: string[] = []
  ): Promise<T> {
    const response = await api.post(endpoint, data)
    
    // Invalidate related cache
    if (invalidatePatterns.length > 0) {
      this.invalidateCache(invalidatePatterns)
    }
    
    return response.data
  }

  // Generic PUT request with cache invalidation
  async putWithInvalidation<T>(
    endpoint: string,
    data: any,
    invalidatePatterns: string[] = []
  ): Promise<T> {
    const response = await api.put(endpoint, data)
    
    // Invalidate related cache
    if (invalidatePatterns.length > 0) {
      this.invalidateCache(invalidatePatterns)
    }
    
    return response.data
  }

  // Generic DELETE request with cache invalidation
  async deleteWithInvalidation<T>(
    endpoint: string,
    invalidatePatterns: string[] = []
  ): Promise<T> {
    const response = await api.delete(endpoint)
    
    // Invalidate related cache
    if (invalidatePatterns.length > 0) {
      this.invalidateCache(invalidatePatterns)
    }
    
    return response.data
  }
}

const optimizedApi = new OptimizedApiService()

// Optimized API endpoints
export const optimizedApiService = {
  // Users API
  users: {
    getAll: (params?: any) => optimizedApi.getCached('/users', CACHE_KEYS.USERS, { params, ttl: 2 * 60 * 1000 }),
    getById: (id: number) => optimizedApi.getCached(`/users/${id}`, `user_${id}`, { ttl: 5 * 60 * 1000 }),
    getInstructors: () => optimizedApi.getCached('/users?role=school_teacher', CACHE_KEYS.INSTRUCTORS, { ttl: 10 * 60 * 1000 }),
    getStudents: () => optimizedApi.getCached('/users?role=student', CACHE_KEYS.STUDENTS, { ttl: 5 * 60 * 1000 }),
    create: (data: any) => optimizedApi.postWithInvalidation('/users', data, CACHE_INVALIDATION_RULES.USER_UPDATED),
    update: (id: number, data: any) => optimizedApi.putWithInvalidation(`/users/${id}`, data, CACHE_INVALIDATION_RULES.USER_UPDATED),
    delete: (id: number) => optimizedApi.deleteWithInvalidation(`/users/${id}`, CACHE_INVALIDATION_RULES.USER_UPDATED),
  },

  // Educational Data API
  educational: {
    getSchoolTypes: () => optimizedApi.getCached('/school-types', CACHE_KEYS.SCHOOL_TYPES, { ttl: 30 * 60 * 1000 }),
    getEducationalStages: () => optimizedApi.getCached('/educational-stages', CACHE_KEYS.EDUCATIONAL_STAGES, { ttl: 30 * 60 * 1000 }),
    getEducationalPaths: () => optimizedApi.getCached('/educational-paths', CACHE_KEYS.EDUCATIONAL_PATHS, { ttl: 30 * 60 * 1000 }),
    getLevels: () => optimizedApi.getCached('/levels', CACHE_KEYS.LEVELS, { ttl: 30 * 60 * 1000 }),
    getSubjects: () => optimizedApi.getCached('/subjects', CACHE_KEYS.SUBJECTS, { ttl: 30 * 60 * 1000 }),
    
    // Create/Update/Delete with invalidation
    createSchoolType: (data: any) => optimizedApi.postWithInvalidation('/school-types', data, CACHE_INVALIDATION_RULES.EDUCATIONAL_DATA_UPDATED),
    updateSchoolType: (id: number, data: any) => optimizedApi.putWithInvalidation(`/school-types/${id}`, data, CACHE_INVALIDATION_RULES.EDUCATIONAL_DATA_UPDATED),
    deleteSchoolType: (id: number) => optimizedApi.deleteWithInvalidation(`/school-types/${id}`, CACHE_INVALIDATION_RULES.EDUCATIONAL_DATA_UPDATED),
  },

  // Courses API
  courses: {
    getAll: (params?: any) => optimizedApi.getCached('/courses', CACHE_KEYS.COURSES, { params, ttl: 2 * 60 * 1000 }),
    getById: (id: number, forceRefresh = false) => optimizedApi.getCached(`/courses/${id}`, CACHE_KEYS.COURSE_DETAIL(id), { ttl: 5 * 60 * 1000, forceRefresh }),
    getFeatured: () => optimizedApi.getCached('/courses/featured', 'courses_featured', { ttl: 5 * 60 * 1000 }),
    create: (data: any) => optimizedApi.postWithInvalidation('/courses', data, CACHE_INVALIDATION_RULES.COURSE_UPDATED),
    update: (id: number, data: any) => optimizedApi.putWithInvalidation(`/courses/${id}`, data, [
      ...CACHE_INVALIDATION_RULES.COURSE_UPDATED,
      CACHE_KEYS.COURSE_DETAIL(id),
    ]),
    delete: (id: number) => optimizedApi.deleteWithInvalidation(`/courses/${id}`, CACHE_INVALIDATION_RULES.COURSE_UPDATED),
  },

  // Dashboard API
  dashboard: {
    getAdminStats: () => optimizedApi.getCached('/dashboard/admin-stats', CACHE_KEYS.ADMIN_STATS, { ttl: 1 * 60 * 1000 }),
    getTeacherStats: () => optimizedApi.getCached('/dashboard/teacher-stats', CACHE_KEYS.TEACHER_STATS, { ttl: 1 * 60 * 1000 }),
    getStudentStats: () => optimizedApi.getCached('/dashboard/student-stats', CACHE_KEYS.STUDENT_STATS, { ttl: 1 * 60 * 1000 }),
  },

  // Content API
  content: {
    getAll: (params?: any) => optimizedApi.getCached('/content', CACHE_KEYS.CONTENT, { params, ttl: 5 * 60 * 1000 }),
    getLessons: (params?: any) => optimizedApi.getCached('/lessons', CACHE_KEYS.LESSONS, { params, ttl: 5 * 60 * 1000 }),
    getQuizzes: (params?: any) => optimizedApi.getCached('/quizzes', CACHE_KEYS.QUIZZES, { params, ttl: 5 * 60 * 1000 }),
    create: (data: any) => optimizedApi.postWithInvalidation('/content', data, CACHE_INVALIDATION_RULES.CONTENT_UPDATED),
    update: (id: number, data: any) => optimizedApi.putWithInvalidation(`/content/${id}`, data, CACHE_INVALIDATION_RULES.CONTENT_UPDATED),
    delete: (id: number) => optimizedApi.deleteWithInvalidation(`/content/${id}`, CACHE_INVALIDATION_RULES.CONTENT_UPDATED),
  },

  // Currency API
  currencies: {
    getAll: () => optimizedApi.getCached('/currencies', CACHE_KEYS.CURRENCIES, { ttl: 10 * 60 * 1000 }),
    getExchangeRates: (currencyId: number) => optimizedApi.getCached(`/currencies/${currencyId}/exchange-rates`, `exchange_rates_${currencyId}`, { ttl: 5 * 60 * 1000 }),
    create: (data: any) => optimizedApi.postWithInvalidation('/currencies', data, [CACHE_KEYS.CURRENCIES, CACHE_KEYS.EXCHANGE_RATES]),
    update: (id: number, data: any) => optimizedApi.putWithInvalidation(`/currencies/${id}`, data, [CACHE_KEYS.CURRENCIES, CACHE_KEYS.EXCHANGE_RATES]),
    delete: (id: number) => optimizedApi.deleteWithInvalidation(`/currencies/${id}`, [CACHE_KEYS.CURRENCIES, CACHE_KEYS.EXCHANGE_RATES]),
  },

  // Language API
  languages: {
    getLanguages: () => optimizedApi.getCached('/languages', 'languages', { ttl: 30 * 60 * 1000 }),
    getDefault: () => optimizedApi.getCached('/languages/default', 'default_language', { ttl: 30 * 60 * 1000 }),
    getRtl: () => optimizedApi.getCached('/languages/rtl', 'rtl_languages', { ttl: 30 * 60 * 1000 }),
    create: (data: any) => optimizedApi.postWithInvalidation('/languages', data, ['languages', 'default_language', 'rtl_languages']),
    update: (id: number, data: any) => optimizedApi.putWithInvalidation(`/languages/${id}`, data, ['languages', 'default_language', 'rtl_languages']),
    delete: (id: number) => optimizedApi.deleteWithInvalidation(`/languages/${id}`, ['languages', 'default_language', 'rtl_languages']),
  },

  // Utility methods
  invalidateCache: (pattern: string | string[]) => optimizedApi.invalidateCache(pattern),
  clearAllCache: () => optimizedApi.invalidateCache('*'),
  getCacheStats: () => optimizedApi.cache.getCacheStats(),
}

// Parallel data loading helpers
export const parallelDataLoaders = {
  // Load all filter data for admin pages
  loadAdminFilters: () => optimizedApi.getParallel({
    instructors: { key: 'instructors', endpoint: '/users?role=school_teacher', cacheKey: CACHE_KEYS.INSTRUCTORS, options: { ttl: 10 * 60 * 1000 } },
    schoolTypes: { key: 'schoolTypes', endpoint: '/school-types', cacheKey: CACHE_KEYS.SCHOOL_TYPES, options: { ttl: 30 * 60 * 1000 } },
    stages: { key: 'stages', endpoint: '/educational-stages', cacheKey: CACHE_KEYS.EDUCATIONAL_STAGES, options: { ttl: 30 * 60 * 1000 } },
    levels: { key: 'levels', endpoint: '/levels', cacheKey: CACHE_KEYS.LEVELS, options: { ttl: 30 * 60 * 1000 } },
    subjects: { key: 'subjects', endpoint: '/subjects', cacheKey: CACHE_KEYS.SUBJECTS, options: { ttl: 30 * 60 * 1000 } },
    paths: { key: 'paths', endpoint: '/educational-paths', cacheKey: CACHE_KEYS.EDUCATIONAL_PATHS, options: { ttl: 30 * 60 * 1000 } }
  }),

  // Load dashboard data
  loadDashboardData: (userRole: string) => {
    const requests = {
      stats: { key: 'stats', endpoint: `/dashboard/${userRole}-stats`, cacheKey: `${userRole}_stats`, options: { ttl: 1 * 60 * 1000 } }
    }
    
    if (userRole === 'admin') {
      return optimizedApi.getParallel({
        ...requests,
        users: { key: 'users', endpoint: '/users', cacheKey: CACHE_KEYS.USERS, options: { ttl: 2 * 60 * 1000 } },
        courses: { key: 'courses', endpoint: '/courses', cacheKey: CACHE_KEYS.COURSES, options: { ttl: 2 * 60 * 1000 } }
      })
    }
    
    return optimizedApi.getParallel(requests)
  }
}

export default optimizedApi
