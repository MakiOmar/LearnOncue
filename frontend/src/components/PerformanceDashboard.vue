<template>
  <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
    <div class="flex items-center justify-between mb-6">
      <h3 class="text-lg font-semibold text-gray-900">Performance Monitor</h3>
      <div class="flex space-x-2">
        <button
          @click="refreshMetrics"
          class="px-3 py-1 text-sm bg-blue-100 text-blue-700 rounded-md hover:bg-blue-200 transition-colors"
        >
          Refresh
        </button>
        <button
          @click="resetMetrics"
          class="px-3 py-1 text-sm bg-red-100 text-red-700 rounded-md hover:bg-red-200 transition-colors"
        >
          Reset
        </button>
      </div>
    </div>

    <!-- Performance Metrics Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
      <div class="bg-gray-50 rounded-lg p-4">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-600">Page Load Time</p>
            <p class="text-2xl font-bold text-gray-900">{{ formatTime(metrics.pageLoadTime) }}</p>
          </div>
          <div class="h-8 w-8 bg-blue-100 rounded-full flex items-center justify-center">
            <svg class="h-4 w-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
          </div>
        </div>
      </div>

      <div class="bg-gray-50 rounded-lg p-4">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-600">Avg API Response</p>
            <p class="text-2xl font-bold text-gray-900">{{ formatTime(metrics.apiResponseTime) }}</p>
          </div>
          <div class="h-8 w-8 bg-green-100 rounded-full flex items-center justify-center">
            <svg class="h-4 w-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
            </svg>
          </div>
        </div>
      </div>

      <div class="bg-gray-50 rounded-lg p-4">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-600">Cache Hit Rate</p>
            <p class="text-2xl font-bold text-gray-900">{{ Math.round(metrics.cacheHitRate) }}%</p>
          </div>
          <div class="h-8 w-8 bg-yellow-100 rounded-full flex items-center justify-center">
            <svg class="h-4 w-4 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h1.586a1 1 0 01.707.293l1.414 1.414a1 1 0 00.707.293H19a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path>
            </svg>
          </div>
        </div>
      </div>

      <div class="bg-gray-50 rounded-lg p-4">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-600">Memory Usage</p>
            <p class="text-2xl font-bold text-gray-900">{{ Math.round(metrics.memoryUsage) }}MB</p>
          </div>
          <div class="h-8 w-8 bg-purple-100 rounded-full flex items-center justify-center">
            <svg class="h-4 w-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"></path>
            </svg>
          </div>
        </div>
      </div>
    </div>

    <!-- Performance Suggestions -->
    <div v-if="suggestions.length > 0" class="mb-6">
      <h4 class="text-md font-semibold text-gray-900 mb-3">Performance Suggestions</h4>
      <div class="space-y-2">
        <div
          v-for="(suggestion, index) in suggestions"
          :key="index"
          class="flex items-start space-x-3 p-3 bg-yellow-50 border border-yellow-200 rounded-lg"
        >
          <svg class="h-5 w-5 text-yellow-600 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
          </svg>
          <p class="text-sm text-yellow-800">{{ suggestion }}</p>
        </div>
      </div>
    </div>

    <!-- API Request Details -->
    <div v-if="showDetails">
      <h4 class="text-md font-semibold text-gray-900 mb-3">API Request Details</h4>
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">URL</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Method</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duration</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cached</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="(timing, index) in apiTimings" :key="index">
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ timing.url }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                <span class="px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full">
                  {{ timing.method }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ formatTime(timing.duration || 0) }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                <span
                  :class="timing.cached ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                  class="px-2 py-1 text-xs font-medium rounded-full"
                >
                  {{ timing.cached ? 'Yes' : 'No' }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Toggle Details Button -->
    <div class="mt-4 text-center">
      <button
        @click="showDetails = !showDetails"
        class="text-sm text-blue-600 hover:text-blue-800 font-medium"
      >
        {{ showDetails ? 'Hide' : 'Show' }} API Details
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { usePerformanceMonitor, getPerformanceSuggestions } from '@/composables/usePerformanceMonitor'

const { metrics, getPerformanceReport, reset: resetPerformanceMetrics } = usePerformanceMonitor()

const showDetails = ref(false)
const apiTimings = ref<any[]>([])

const suggestions = computed(() => {
  const report = getPerformanceReport()
  return getPerformanceSuggestions(report)
})

const refreshMetrics = () => {
  const report = getPerformanceReport()
  apiTimings.value = report.apiTimings || []
}

const resetMetrics = () => {
  resetPerformanceMetrics()
  apiTimings.value = []
}

const formatTime = (ms: number): string => {
  if (ms < 1000) {
    return `${Math.round(ms)}ms`
  } else {
    return `${(ms / 1000).toFixed(1)}s`
  }
}

onMounted(() => {
  refreshMetrics()
})
</script>
