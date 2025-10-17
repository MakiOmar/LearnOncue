<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Debug Info -->
    <div class="bg-yellow-100 p-4 text-xs">
      <p>Route loaded: {{ slug }} / {{ lessonId }}</p>
      <p>Loading: {{ loading }}</p>
      <p>Error: {{ error }}</p>
      <p>Lesson: {{ lesson ? 'Loaded' : 'Not loaded' }}</p>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex justify-center items-center min-h-screen">
      <div class="text-center">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
        <p class="text-gray-600">Loading lesson...</p>
      </div>
    </div>

    <!-- Error State -->
    <div v-else-if="error" class="flex justify-center items-center min-h-screen">
      <div class="text-center">
        <h2 class="text-2xl font-bold text-gray-900 mb-4">Error</h2>
        <p class="text-gray-600 mb-4">{{ error }}</p>
        <button @click="loadLesson" class="bg-blue-600 text-white px-4 py-2 rounded">
          Retry
        </button>
      </div>
    </div>

    <!-- Lesson Content -->
    <div v-else-if="lesson" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <h1 class="text-3xl font-bold mb-4">{{ lesson.title }}</h1>
      <p>{{ lesson.description }}</p>
      <div v-html="lesson.content"></div>
    </div>

    <!-- Fallback -->
    <div v-else class="flex justify-center items-center min-h-screen">
      <p class="text-gray-600">Something went wrong. Please refresh the page.</p>
    </div>
  </div>
</template>

<script setup lang="ts">
console.log('=== LESSON PAGE COMPONENT LOADED ===')

const route = useRoute()
const slug = route.params.slug as string
const lessonId = route.params.lessonId as string

console.log('Route params:', { slug, lessonId })

const loading = ref(true)
const error = ref('')
const lesson = ref(null)

console.log('Initial state:', { loading: loading.value, error: error.value, lesson: lesson.value })

const loadLesson = async () => {
  loading.value = true
  console.log('Loading lesson:', lessonId, 'for course:', slug)
  
  const { isAuthenticated, user, token } = useAuth()
  console.log('Auth token:', token.value)
  console.log('Auth user:', user.value)
  console.log('Is authenticated:', isAuthenticated.value)
  
  if (!isAuthenticated.value) {
    console.log('User not authenticated, redirecting to login')
    await navigateTo(`/login?redirect=/courses/${slug}/lessons/${lessonId}`)
    return
  }
  
  console.log('User IS authenticated, loading lesson...')
  
  try {
    const api = useApi()
    const lessonResponse = await api.get(`/lessons/${lessonId}`)
    lesson.value = lessonResponse.data.data
    console.log('Lesson loaded:', lesson.value)
  } catch (err: any) {
    console.error('Error loading lesson:', err)
    if (err.response?.status === 401) {
      await navigateTo(`/login?redirect=/courses/${slug}/lessons/${lessonId}`)
      return
    }
    error.value = err.response?.data?.message || 'Failed to load lesson'
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  await loadLesson()
})
</script>
