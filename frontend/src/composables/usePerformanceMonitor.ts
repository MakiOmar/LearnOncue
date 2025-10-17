import { ref, onMounted, onUnmounted } from 'vue'

interface PerformanceMetrics {
  pageLoadTime: number
  apiResponseTime: number
  cacheHitRate: number
  memoryUsage: number
  networkRequests: number
}

interface ApiTiming {
  url: string
  method: string
  startTime: number
  endTime?: number
  duration?: number
  cached?: boolean
}

class PerformanceMonitor {
  private metrics = ref<PerformanceMetrics>({
    pageLoadTime: 0,
    apiResponseTime: 0,
    cacheHitRate: 0,
    memoryUsage: 0,
    networkRequests: 0
  })

  private apiTimings: ApiTiming[] = []
  private cacheHits = 0
  private cacheMisses = 0
  private pageStartTime = 0

  constructor() {
    this.pageStartTime = performance.now()
    this.setupPerformanceObserver()
  }

  // Track API request start
  trackApiStart(url: string, method: string): string {
    const timing: ApiTiming = {
      url,
      method,
      startTime: performance.now()
    }
    
    this.apiTimings.push(timing)
    this.metrics.value.networkRequests++
    
    return timing.url // Return identifier for tracking
  }

  // Track API request end
  trackApiEnd(url: string, cached: boolean = false) {
    const timing = this.apiTimings.find(t => t.url === url && !t.endTime)
    if (timing) {
      timing.endTime = performance.now()
      timing.duration = timing.endTime - timing.startTime
      timing.cached = cached
      
      if (cached) {
        this.cacheHits++
      } else {
        this.cacheMisses++
      }
      
      this.updateMetrics()
    }
  }

  // Track cache hit
  trackCacheHit() {
    this.cacheHits++
    this.updateMetrics()
  }

  // Track cache miss
  trackCacheMiss() {
    this.cacheMisses++
    this.updateMetrics()
  }

  // Get current metrics
  getMetrics(): PerformanceMetrics {
    return this.metrics.value
  }

  // Get API timings
  getApiTimings(): ApiTiming[] {
    return this.apiTimings
  }

  // Get performance report
  getPerformanceReport() {
    const totalApiTime = this.apiTimings.reduce((sum, timing) => sum + (timing.duration || 0), 0)
    const averageApiTime = this.apiTimings.length > 0 ? totalApiTime / this.apiTimings.length : 0
    
    return {
      ...this.metrics.value,
      averageApiTime,
      totalApiTime,
      slowestRequest: this.getSlowestRequest(),
      fastestRequest: this.getFastestRequest(),
      cacheEfficiency: this.getCacheEfficiency()
    }
  }

  // Get slowest request
  private getSlowestRequest(): ApiTiming | null {
    return this.apiTimings.reduce((slowest, current) => {
      if (!slowest || (current.duration && current.duration > (slowest.duration || 0))) {
        return current
      }
      return slowest
    }, null as ApiTiming | null)
  }

  // Get fastest request
  private getFastestRequest(): ApiTiming | null {
    return this.apiTimings.reduce((fastest, current) => {
      if (!fastest || (current.duration && current.duration < (fastest.duration || Infinity))) {
        return current
      }
      return fastest
    }, null as ApiTiming | null)
  }

  // Get cache efficiency
  private getCacheEfficiency() {
    const total = this.cacheHits + this.cacheMisses
    return total > 0 ? (this.cacheHits / total) * 100 : 0
  }

  // Update metrics
  private updateMetrics() {
    const total = this.cacheHits + this.cacheMisses
    this.metrics.value.cacheHitRate = total > 0 ? (this.cacheHits / total) * 100 : 0
    
    const totalApiTime = this.apiTimings.reduce((sum, timing) => sum + (timing.duration || 0), 0)
    this.metrics.value.apiResponseTime = this.apiTimings.length > 0 ? totalApiTime / this.apiTimings.length : 0
    
    this.metrics.value.pageLoadTime = performance.now() - this.pageStartTime
  }

  // Setup performance observer
  private setupPerformanceObserver() {
    if ('memory' in performance) {
      const updateMemoryUsage = () => {
        this.metrics.value.memoryUsage = (performance as any).memory.usedJSHeapSize / 1024 / 1024 // MB
      }
      
      updateMemoryUsage()
      setInterval(updateMemoryUsage, 5000) // Update every 5 seconds
    }
  }

  // Reset metrics
  reset() {
    this.metrics.value = {
      pageLoadTime: 0,
      apiResponseTime: 0,
      cacheHitRate: 0,
      memoryUsage: 0,
      networkRequests: 0
    }
    this.apiTimings = []
    this.cacheHits = 0
    this.cacheMisses = 0
    this.pageStartTime = performance.now()
  }
}

// Global performance monitor instance
const performanceMonitor = new PerformanceMonitor()

// Vue composable
export function usePerformanceMonitor() {
  const metrics = ref(performanceMonitor.getMetrics())
  
  // Update metrics periodically
  const updateMetrics = () => {
    metrics.value = performanceMonitor.getMetrics()
  }
  
  onMounted(() => {
    const interval = setInterval(updateMetrics, 1000) // Update every second
    
    onUnmounted(() => {
      clearInterval(interval)
    })
  })

  return {
    metrics,
    trackApiStart: performanceMonitor.trackApiStart.bind(performanceMonitor),
    trackApiEnd: performanceMonitor.trackApiEnd.bind(performanceMonitor),
    trackCacheHit: performanceMonitor.trackCacheHit.bind(performanceMonitor),
    trackCacheMiss: performanceMonitor.trackCacheMiss.bind(performanceMonitor),
    getPerformanceReport: performanceMonitor.getPerformanceReport.bind(performanceMonitor),
    reset: performanceMonitor.reset.bind(performanceMonitor)
  }
}

// Performance optimization suggestions
export function getPerformanceSuggestions(report: ReturnType<PerformanceMonitor['getPerformanceReport']>) {
  const suggestions: string[] = []
  
  if (report.averageApiTime > 1000) {
    suggestions.push('API responses are slow (>1s). Consider optimizing backend queries or implementing better caching.')
  }
  
  if (report.cacheHitRate < 50) {
    suggestions.push('Low cache hit rate. Consider increasing cache TTL or implementing more aggressive caching.')
  }
  
  if (report.memoryUsage > 100) {
    suggestions.push('High memory usage detected. Consider implementing memory cleanup or reducing data size.')
  }
  
  if (report.networkRequests > 20) {
    suggestions.push('High number of network requests. Consider combining requests or implementing request batching.')
  }
  
  if (report.pageLoadTime > 3000) {
    suggestions.push('Slow page load time. Consider implementing lazy loading or code splitting.')
  }
  
  return suggestions
}

export default performanceMonitor
