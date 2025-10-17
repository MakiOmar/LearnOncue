<template>
  <div class="fixed bottom-4 right-4 bg-white rounded-lg shadow-lg border-2 border-indigo-500 p-4 max-w-md z-50">
    <div class="flex items-center justify-between mb-3">
      <h3 class="font-bold text-indigo-700">🧪 Cache Testing</h3>
      <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
        </svg>
      </button>
    </div>

    <div class="space-y-3">
      <div class="bg-gray-50 rounded-lg p-3">
        <h4 class="font-semibold text-sm mb-2">Cache Statistics</h4>
        <div class="text-xs space-y-1">
          <div class="flex justify-between">
            <span>Total Items:</span>
            <span class="font-mono font-bold">{{ stats.totalItems }}</span>
          </div>
          <div class="flex justify-between">
            <span>Expired Items:</span>
            <span class="font-mono font-bold text-red-600">{{ stats.expiredItems }}</span>
          </div>
          <div class="flex justify-between">
            <span>Memory Usage:</span>
            <span class="font-mono font-bold">{{ (stats.memoryUsage / 1024).toFixed(2) }} KB</span>
          </div>
        </div>
      </div>

      <div class="space-y-2">
        <button
          @click="refreshStats"
          class="w-full px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors text-sm font-medium"
        >
          🔄 Refresh Stats
        </button>
        
        <button
          @click="clearCache"
          class="w-full px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors text-sm font-medium"
        >
          🗑️ Clear All Cache
        </button>
        
        <button
          @click="reloadPage"
          class="w-full px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors text-sm font-medium"
        >
          ♻️ Reload Page (Test Cache)
        </button>
      </div>

      <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 text-xs">
        <p class="font-semibold text-yellow-800 mb-1">📝 Testing Instructions:</p>
        <ol class="list-decimal list-inside space-y-1 text-yellow-700">
          <li>Open browser console (F12)</li>
          <li>Look for cache messages:
            <ul class="ml-4 mt-1 space-y-0.5">
              <li>💾 = Cache HIT (data from cache)</li>
              <li>❌ = Cache MISS (fetching from API)</li>
              <li>🌐 = API Request sent</li>
              <li>💿 = Data cached</li>
              <li>🗑️ = Cache invalidated</li>
            </ul>
          </li>
          <li>Click "Reload Page" to test cache</li>
          <li>First load = API requests</li>
          <li>Reload = Cache hits (faster!)</li>
        </ol>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useCache } from '@/composables/useCache'

const { getCacheStats, clearCache: clearAllCache } = useCache()

const stats = ref({
  totalItems: 0,
  expiredItems: 0,
  memoryUsage: 0,
  oldestItem: 0,
  newestItem: 0
})

const refreshStats = () => {
  const newStats = getCacheStats()
  stats.value = newStats
  console.log('📊 Cache Statistics:', newStats)
}

const clearCache = () => {
  if (confirm('Are you sure you want to clear all cache?')) {
    clearAllCache()
    console.log('🗑️ All cache cleared!')
    refreshStats()
  }
}

const reloadPage = () => {
  console.log('♻️ Reloading page to test cache...')
  window.location.reload()
}

onMounted(() => {
  refreshStats()
  console.log('🧪 Cache Tester mounted. Check console for cache activity.')
})
</script>

