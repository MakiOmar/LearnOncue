import { ref, reactive } from 'vue'

interface CacheItem {
  data: any
  timestamp: number
  version: number
  etag?: string
}

interface CacheConfig {
  ttl: number // Time to live in milliseconds
  maxSize: number // Maximum number of items
}

// Only log cache activity in development mode
const DEBUG_CACHE = false

class CacheManager {
  private memoryCache = reactive<Record<string, CacheItem>>({})
  private config: CacheConfig = {
    ttl: 5 * 60 * 1000, // 5 minutes default
    maxSize: 100
  }

  // Set cache item
  set(key: string, data: any, version: number = 1, etag?: string): void {
    // Remove oldest items if cache is full
    if (Object.keys(this.memoryCache).length >= this.config.maxSize) {
      this.cleanup()
    }

    this.memoryCache[key] = {
      data,
      timestamp: Date.now(),
      version,
      etag
    }

    // Also store in sessionStorage for persistence
    try {
      sessionStorage.setItem(`cache_${key}`, JSON.stringify(this.memoryCache[key]))
    } catch (error) {
      console.warn('Failed to store cache in sessionStorage:', error)
    }
  }

  // Get cache item
  get(key: string): any | null {
    const item = this.memoryCache[key]
    
    if (!item) {
      // Try to load from sessionStorage
      try {
        const stored = sessionStorage.getItem(`cache_${key}`)
        if (stored) {
          const parsed = JSON.parse(stored)
          if (!this.isExpired(parsed)) {
            this.memoryCache[key] = parsed
            return parsed.data
          }
        }
      } catch (error) {
        console.warn('Failed to load cache from sessionStorage:', error)
      }
      return null
    }

    if (this.isExpired(item)) {
      this.delete(key)
      return null
    }

    return item.data
  }

  // Check if cache item exists and is valid
  has(key: string): boolean {
    return this.get(key) !== null
  }

  // Delete cache item
  delete(key: string): void {
    delete this.memoryCache[key]
    try {
      sessionStorage.removeItem(`cache_${key}`)
    } catch (error) {
      console.warn('Failed to remove cache from sessionStorage:', error)
    }
  }

  // Invalidate cache by key or pattern
  invalidate(pattern: string | readonly string[]): void {
    const patterns = Array.isArray(pattern) ? pattern : [pattern]
    
    patterns.forEach(p => {
      if (p.includes('*')) {
        // Wildcard pattern
        const regex = new RegExp(p.replace(/\*/g, '.*'))
        const matchedKeys: string[] = []
        Object.keys(this.memoryCache).forEach(key => {
          if (regex.test(key)) {
            matchedKeys.push(key)
            this.delete(key)
          }
        })
        if (matchedKeys.length > 0 && DEBUG_CACHE) {
          console.log(`🗑️ Cache invalidated (pattern: ${p}): ${matchedKeys.join(', ')}`)
        }
      } else {
        Object.keys(this.memoryCache).forEach(key => {
          if (key === p || key.startsWith(`${p}:`)) {
            this.delete(key)
          }
        })
        try {
          Object.keys(sessionStorage).forEach(storageKey => {
            const key = storageKey.startsWith('cache_') ? storageKey.slice(6) : ''
            if (key === p || key.startsWith(`${p}:`)) {
              sessionStorage.removeItem(storageKey)
            }
          })
        } catch (error) {
          console.warn('Failed to invalidate session cache:', error)
        }
      }
    })
  }

  // Clear all cache
  clear(): void {
    Object.keys(this.memoryCache).forEach(key => this.delete(key))
  }

  // Check if item is expired
  private isExpired(item: CacheItem): boolean {
    return Date.now() - item.timestamp > this.config.ttl
  }

  // Cleanup expired and old items
  private cleanup(): void {
    const items = Object.entries(this.memoryCache)
      .map(([key, item]) => ({ key, ...item }))
      .sort((a, b) => a.timestamp - b.timestamp)

    // Remove oldest 20% of items
    const toRemove = Math.ceil(items.length * 0.2)
    items.slice(0, toRemove).forEach(item => {
      this.delete(item.key)
    })
  }

  // Get cache statistics
  getStats() {
    const items = Object.values(this.memoryCache)
    return {
      totalItems: items.length,
      expiredItems: items.filter(item => this.isExpired(item)).length,
      memoryUsage: JSON.stringify(this.memoryCache).length,
      oldestItem: Math.min(...items.map(item => item.timestamp)),
      newestItem: Math.max(...items.map(item => item.timestamp))
    }
  }

  // Update configuration
  updateConfig(config: Partial<CacheConfig>): void {
    this.config = { ...this.config, ...config }
  }
}

// Global cache instance
const cacheManager = new CacheManager()

// Composable for Vue components
export function useCache() {
  const isLoading = ref(false)
  const error = ref<string | null>(null)

  // Cache-aware data fetcher
  const fetchWithCache = async <T>(
    key: string,
    fetcher: () => Promise<T>,
    options: {
      ttl?: number
      version?: number
      forceRefresh?: boolean
    } = {}
  ): Promise<T> => {
    const { ttl, version = 1, forceRefresh = false } = options

    // Check cache first (unless force refresh)
    if (!forceRefresh) {
      const cached = cacheManager.get(key)
      if (cached) {
        if (DEBUG_CACHE) {
          console.log(`💾 Cache HIT for key: ${key}`)
        }
        return cached
      } else if (DEBUG_CACHE) {
        console.log(`❌ Cache MISS for key: ${key}`)
      }
    }

    // Fetch fresh data
    isLoading.value = true
    error.value = null

    try {
      const data = await fetcher()
      
      // Store in cache
      if (ttl) {
        cacheManager.updateConfig({ ttl })
      }
      cacheManager.set(key, data, version)
      if (DEBUG_CACHE) {
        console.log(`💿 Data cached for key: ${key} (TTL: ${ttl || 'default'}ms)`)
      }
      
      return data
    } catch (err) {
      error.value = err instanceof Error ? err.message : 'Unknown error'
      throw err
    } finally {
      isLoading.value = false
    }
  }

  // Invalidate cache
  const invalidateCache = (pattern: string | readonly string[]) => {
    cacheManager.invalidate(pattern)
  }

  // Clear all cache
  const clearCache = () => {
    cacheManager.clear()
  }

  // Get cache stats
  const getCacheStats = () => {
    return cacheManager.getStats()
  }

  return {
    fetchWithCache,
    invalidateCache,
    clearCache,
    getCacheStats,
    isLoading,
    error
  }
}

// Cache invalidation patterns for different data types
export const CACHE_KEYS = {
  // User data
  USERS: 'users',
  INSTRUCTORS: 'instructors',
  STUDENTS: 'students',
  
  // Educational data
  SCHOOL_TYPES: 'school_types',
  EDUCATIONAL_STAGES: 'educational_stages',
  EDUCATIONAL_PATHS: 'educational_paths',
  LEVELS: 'levels',
  SUBJECTS: 'subjects',
  
  // Course data
  COURSES: 'courses',
  COURSE_DETAIL: (id: number) => `course_${id}`,
  
  // Dashboard data
  DASHBOARD_STATS: 'dashboard_stats',
  ADMIN_STATS: 'admin_stats',
  TEACHER_STATS: 'teacher_stats',
  STUDENT_STATS: 'student_stats',
  
  // Content data
  CONTENT: 'content',
  LESSONS: 'lessons',
  QUIZZES: 'quizzes',
  
  // Currency data
  CURRENCIES: 'currencies',
  EXCHANGE_RATES: 'exchange_rates'
} as const

// Cache invalidation rules
export const CACHE_INVALIDATION_RULES = {
  // When course is updated
  COURSE_UPDATED: [CACHE_KEYS.COURSES, CACHE_KEYS.DASHBOARD_STATS, CACHE_KEYS.ADMIN_STATS],
  
  // When user is updated
  USER_UPDATED: [CACHE_KEYS.USERS, CACHE_KEYS.INSTRUCTORS, CACHE_KEYS.STUDENTS],
  
  // When educational data is updated
  EDUCATIONAL_DATA_UPDATED: [
    CACHE_KEYS.SCHOOL_TYPES,
    CACHE_KEYS.EDUCATIONAL_STAGES,
    CACHE_KEYS.EDUCATIONAL_PATHS,
    CACHE_KEYS.LEVELS,
    CACHE_KEYS.SUBJECTS,
    CACHE_KEYS.COURSES // Courses depend on educational data
  ],
  
  // When content is updated
  CONTENT_UPDATED: [CACHE_KEYS.CONTENT, CACHE_KEYS.LESSONS, CACHE_KEYS.QUIZZES]
} as const

export default cacheManager
