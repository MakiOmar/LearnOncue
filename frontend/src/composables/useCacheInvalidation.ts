import { optimizedApiService } from '@/services/optimizedApi'
import { CACHE_INVALIDATION_RULES } from '@/composables/useCache'

/**
 * Global cache invalidation composable
 * Automatically invalidates cache when CRUD operations are performed
 */
export function useCacheInvalidation() {
  
  // Course operations
  const invalidateCourseCache = () => {
    optimizedApiService.invalidateCache(CACHE_INVALIDATION_RULES.COURSE_UPDATED)
  }

  // User operations
  const invalidateUserCache = () => {
    optimizedApiService.invalidateCache(CACHE_INVALIDATION_RULES.USER_UPDATED)
  }

  // Educational data operations
  const invalidateEducationalDataCache = () => {
    optimizedApiService.invalidateCache(CACHE_INVALIDATION_RULES.EDUCATIONAL_DATA_UPDATED)
  }

  // Content operations
  const invalidateContentCache = () => {
    optimizedApiService.invalidateCache(CACHE_INVALIDATION_RULES.CONTENT_UPDATED)
  }

  // Specific cache invalidation
  const invalidateSpecificCache = (patterns: string | readonly string[]) => {
    optimizedApiService.invalidateCache(patterns)
  }

  // Clear all cache
  const clearAllCache = () => {
    optimizedApiService.clearAllCache()
  }

  // Get cache statistics
  const getCacheStats = () => {
    return optimizedApiService.getCacheStats()
  }

  return {
    // Course operations
    invalidateCourseCache,
    
    // User operations
    invalidateUserCache,
    
    // Educational data operations
    invalidateEducationalDataCache,
    
    // Content operations
    invalidateContentCache,
    
    // Generic operations
    invalidateSpecificCache,
    clearAllCache,
    getCacheStats
  }
}

// Global cache invalidation events
export const CACHE_EVENTS = {
  COURSE_CREATED: 'course:created',
  COURSE_UPDATED: 'course:updated',
  COURSE_DELETED: 'course:deleted',
  
  USER_CREATED: 'user:created',
  USER_UPDATED: 'user:updated',
  USER_DELETED: 'user:deleted',
  
  EDUCATIONAL_DATA_UPDATED: 'educational:updated',
  CONTENT_UPDATED: 'content:updated'
} as const

// Event-based cache invalidation
export function useEventBasedCacheInvalidation() {
  const { invalidateCourseCache, invalidateUserCache, invalidateEducationalDataCache, invalidateContentCache } = useCacheInvalidation()

  // Listen for cache invalidation events
  const setupCacheEventListeners = () => {
    // Course events
    window.addEventListener(CACHE_EVENTS.COURSE_CREATED, invalidateCourseCache)
    window.addEventListener(CACHE_EVENTS.COURSE_UPDATED, invalidateCourseCache)
    window.addEventListener(CACHE_EVENTS.COURSE_DELETED, invalidateCourseCache)
    
    // User events
    window.addEventListener(CACHE_EVENTS.USER_CREATED, invalidateUserCache)
    window.addEventListener(CACHE_EVENTS.USER_UPDATED, invalidateUserCache)
    window.addEventListener(CACHE_EVENTS.USER_DELETED, invalidateUserCache)
    
    // Educational data events
    window.addEventListener(CACHE_EVENTS.EDUCATIONAL_DATA_UPDATED, invalidateEducationalDataCache)
    
    // Content events
    window.addEventListener(CACHE_EVENTS.CONTENT_UPDATED, invalidateContentCache)
  }

  // Remove event listeners
  const removeCacheEventListeners = () => {
    window.removeEventListener(CACHE_EVENTS.COURSE_CREATED, invalidateCourseCache)
    window.removeEventListener(CACHE_EVENTS.COURSE_UPDATED, invalidateCourseCache)
    window.removeEventListener(CACHE_EVENTS.COURSE_DELETED, invalidateCourseCache)
    
    window.removeEventListener(CACHE_EVENTS.USER_CREATED, invalidateUserCache)
    window.removeEventListener(CACHE_EVENTS.USER_UPDATED, invalidateUserCache)
    window.removeEventListener(CACHE_EVENTS.USER_DELETED, invalidateUserCache)
    
    window.removeEventListener(CACHE_EVENTS.EDUCATIONAL_DATA_UPDATED, invalidateEducationalDataCache)
    
    window.removeEventListener(CACHE_EVENTS.CONTENT_UPDATED, invalidateContentCache)
  }

  // Emit cache invalidation events
  const emitCacheEvent = (event: string) => {
    window.dispatchEvent(new CustomEvent(event))
  }

  return {
    setupCacheEventListeners,
    removeCacheEventListeners,
    emitCacheEvent
  }
}

export default useCacheInvalidation
