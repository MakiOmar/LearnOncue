<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Loading State -->
    <div v-if="loading" class="flex justify-center items-center min-h-screen">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
    </div>

    <!-- Error State -->
    <div v-else-if="error" class="flex justify-center items-center min-h-screen">
      <div class="text-center">
        <h2 class="text-2xl font-bold text-gray-900 mb-4">{{ $t('common.error') }}</h2>
        <p class="text-gray-600 mb-4">{{ error }}</p>
        <button @click="loadLesson" class="btn-primary">
          {{ $t('common.retry') }}
        </button>
      </div>
    </div>

    <!-- Lesson Content -->
    <div v-else-if="lesson" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <!-- Breadcrumb -->
      <nav class="mb-8">
        <ol class="flex items-center space-x-2 rtl:space-x-reverse text-sm text-gray-500">
          <li>
            <NuxtLink to="/" class="hover:text-gray-700">{{ $t('common.home') }}</NuxtLink>
          </li>
          <li class="flex items-center">
            <svg class="w-4 h-4 mx-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
            </svg>
            <NuxtLink to="/courses" class="hover:text-gray-700">{{ $t('courses.courses') }}</NuxtLink>
          </li>
          <li class="flex items-center">
            <svg class="w-4 h-4 mx-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
            </svg>
            <NuxtLink :to="`/courses/${course?.slug}`" class="hover:text-gray-700">{{ course?.title }}</NuxtLink>
          </li>
          <li class="flex items-center">
            <svg class="w-4 h-4 mx-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
            </svg>
            <span class="text-gray-900">{{ lesson.title }}</span>
          </li>
        </ol>
      </nav>

      <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
        <!-- Main Content -->
        <div class="lg:col-span-3">
          <!-- Lesson Header -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
            <div class="flex items-start justify-between mb-4">
              <div>
                <h1 class="text-3xl font-bold text-gray-900 mb-2">{{ lesson.title }}</h1>
                <div class="flex items-center space-x-4 rtl:space-x-reverse text-sm text-gray-500">
                  <span class="flex items-center">
                    <svg class="w-4 h-4 mr-1 rtl:mr-0 rtl:ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    {{ lesson.duration_minutes }} {{ $t('courses.minutes') }}
                  </span>
                  <span class="flex items-center">
                    <svg class="w-4 h-4 mr-1 rtl:mr-0 rtl:ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 4V2a1 1 0 011-1h8a1 1 0 011 1v2m-9 0h10m-10 0a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V6a2 2 0 00-2-2"></path>
                    </svg>
                    {{ lesson.type }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Lesson Description -->
            <div v-if="lesson.description" class="prose max-w-none text-gray-700 prose-rtl">
              <div v-html="lesson.description"></div>
            </div>
          </div>

          <!-- Lesson Content -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-4">{{ $t('courses.lesson_content') }}</h2>
            
            <!-- Video Content -->
            <div v-if="lesson.type === 'video' && lesson.video_url" class="mb-6">
              <div class="aspect-video bg-gray-900 rounded-lg overflow-hidden">
                <iframe 
                  :src="lesson.video_url" 
                  class="w-full h-full"
                  frameborder="0" 
                  allowfullscreen
                ></iframe>
              </div>
            </div>

            <!-- Audio Content -->
            <div v-else-if="lesson.type === 'audio' && lesson.audio_url" class="mb-6">
              <div class="bg-gray-100 rounded-lg p-6">
                <audio controls class="w-full">
                  <source :src="lesson.audio_url" type="audio/mpeg">
                  Your browser does not support the audio element.
                </audio>
              </div>
            </div>

            <!-- Text Content -->
            <div v-if="lesson.content" class="prose max-w-none text-gray-700 prose-rtl">
              <div v-html="lesson.content"></div>
            </div>

            <!-- Interactive Content -->
            <div v-if="lesson.interactive_content" class="prose max-w-none text-gray-700 prose-rtl">
              <div v-html="lesson.interactive_content"></div>
            </div>

            <!-- Attachments -->
            <div v-if="lesson.attachments && lesson.attachments.length > 0" class="mt-6">
              <h3 class="text-lg font-semibold text-gray-900 mb-3">{{ $t('courses.attachments') }}</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div 
                  v-for="attachment in lesson.attachments" 
                  :key="attachment.id"
                  class="flex items-center p-3 border border-gray-200 rounded-lg hover:bg-gray-50"
                >
                  <svg class="w-8 h-8 text-gray-400 mr-3 rtl:mr-0 rtl:ml-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                  </svg>
                  <div class="flex-1">
                    <p class="text-sm font-medium text-gray-900">{{ attachment.name }}</p>
                    <p class="text-xs text-gray-500">{{ attachment.size }}</p>
                  </div>
                  <a 
                    :href="attachment.url" 
                    :download="attachment.name"
                    class="text-primary-600 hover:text-primary-700"
                  >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                  </a>
                </div>
              </div>
            </div>
          </div>

          <!-- Navigation -->
          <div class="flex justify-between items-center">
            <button 
              v-if="previousLesson"
              @click="navigateToLesson(previousLesson.id)"
              class="flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50"
            >
              <svg class="w-4 h-4 mr-2 rtl:mr-0 rtl:ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
              </svg>
              {{ $t('courses.previous_lesson') }}
            </button>
            <div v-else></div>

            <button 
              v-if="nextLesson"
              @click="navigateToLesson(nextLesson.id)"
              class="flex items-center px-4 py-2 text-sm font-medium text-white bg-primary-600 border border-transparent rounded-md hover:bg-primary-700"
            >
              {{ $t('courses.next_lesson') }}
              <svg class="w-4 h-4 ml-2 rtl:ml-0 rtl:mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
              </svg>
            </button>
            <div v-else></div>
          </div>
        </div>

        <!-- Sidebar -->
        <div class="lg:col-span-1">
          <!-- Course Progress -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">{{ $t('courses.course_progress') }}</h3>
            <div class="space-y-3">
              <div class="flex justify-between text-sm">
                <span class="text-gray-600">{{ $t('courses.completed') }}</span>
                <span class="text-gray-900">{{ completedLessons }}/{{ totalLessons }}</span>
              </div>
              <div class="w-full bg-gray-200 rounded-full h-2">
                <div 
                  class="bg-primary-600 h-2 rounded-full transition-all duration-300"
                  :style="{ width: `${progressPercentage}%` }"
                ></div>
              </div>
              <div class="text-sm text-gray-600">
                {{ Math.round(progressPercentage) }}% {{ $t('courses.complete') }}
              </div>
            </div>
          </div>

          <!-- Course Lessons -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">{{ $t('courses.course_lessons') }}</h3>
            <div class="space-y-2">
              <div 
                v-for="(courseLesson, index) in course?.lessons" 
                :key="courseLesson.id"
                class="flex items-center p-2 rounded-md cursor-pointer transition-colors"
                :class="{
                  'bg-primary-50 border border-primary-200': courseLesson.id === lesson.id,
                  'hover:bg-gray-50': courseLesson.id !== lesson.id
                }"
                @click="navigateToLesson(courseLesson.id)"
              >
                <div class="w-6 h-6 rounded-full flex items-center justify-center mr-3 rtl:mr-0 rtl:ml-3 text-xs font-medium"
                     :class="{
                       'bg-primary-600 text-white': courseLesson.id === lesson.id,
                       'bg-gray-200 text-gray-600': courseLesson.id !== lesson.id
                     }">
                  {{ index + 1 }}
                </div>
                <div class="flex-1 min-w-0">
                  <p class="text-sm font-medium text-gray-900 truncate">{{ courseLesson.title }}</p>
                  <p class="text-xs text-gray-500">{{ courseLesson.duration_minutes }} {{ $t('courses.minutes') }}</p>
                </div>
                <svg v-if="courseLesson.id === lesson.id" class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
// SEO Meta
useHead({
  title: computed(() => lesson.value ? `${lesson.value.title} - ${course.value?.title}` : 'Lesson'),
  meta: [
    { name: 'description', content: computed(() => lesson.value?.description || '') },
    { robots: 'noindex, nofollow' }
  ]
})

// Route params
const route = useRoute()
const slug = route.params.slug as string
const lessonId = route.params.lessonId as string

// Reactive data
const loading = ref(true)
const error = ref('')
const lesson = ref(null)
const course = ref(null)
const previousLesson = ref(null)
const nextLesson = ref(null)

// Computed properties
const completedLessons = computed(() => {
  // This would be calculated based on user progress
  return 0
})

const totalLessons = computed(() => {
  return course.value?.lessons?.length || 0
})

const progressPercentage = computed(() => {
  if (totalLessons.value === 0) return 0
  return (completedLessons.value / totalLessons.value) * 100
})

// Methods
const loadLesson = async () => {
  loading.value = true
  error.value = ''
  
  console.log('Loading lesson:', lessonId, 'for course:', slug)
  
  // Check if user is authenticated
  const { isAuthenticated } = useAuth()
  console.log('Is authenticated:', isAuthenticated.value)
  
  if (!isAuthenticated.value) {
    console.log('User not authenticated, redirecting to login')
    // Redirect to login with return URL
    await navigateTo(`/login?redirect=/courses/${slug}/lessons/${lessonId}`)
    return
  }
  
  try {
    const api = useApi()
    
    // Load lesson
    console.log('Fetching lesson from API:', `/lessons/${lessonId}`)
    const lessonResponse = await api.get(`/lessons/${lessonId}`)
    lesson.value = lessonResponse.data.data
    console.log('Lesson loaded:', lesson.value)
    
    // Load course if not already loaded
    if (!course.value) {
      console.log('Fetching course from API:', `/courses/slug/${slug}`)
      const courseResponse = await api.get(`/courses/slug/${slug}`)
      course.value = courseResponse.data.data
      console.log('Course loaded:', course.value)
    }
    
    // Find previous and next lessons
    if (course.value?.lessons) {
      const currentIndex = course.value.lessons.findIndex(l => l.id === parseInt(lessonId))
      previousLesson.value = currentIndex > 0 ? course.value.lessons[currentIndex - 1] : null
      nextLesson.value = currentIndex < course.value.lessons.length - 1 ? course.value.lessons[currentIndex + 1] : null
      console.log('Previous lesson:', previousLesson.value?.title, 'Next lesson:', nextLesson.value?.title)
    }
    
  } catch (err: any) {
    console.error('Error loading lesson:', err)
    
    // If 401, redirect to login
    if (err.response?.status === 401) {
      console.log('Unauthorized, redirecting to login')
      await navigateTo(`/login?redirect=/courses/${slug}/lessons/${lessonId}`)
      return
    }
    
    // If 403, show access denied message
    if (err.response?.status === 403) {
      error.value = 'You do not have access to this lesson. Please enroll in the course first.'
      return
    }
    
    error.value = err.response?.data?.message || 'Failed to load lesson'
  } finally {
    loading.value = false
  }
}

const navigateToLesson = (newLessonId: number) => {
  navigateTo(`/courses/${slug}/lessons/${newLessonId}`)
}

// Load data on mount
onMounted(async () => {
  await loadLesson()
})

// Watch for route changes
watch(() => route.params.lessonId, async () => {
  await loadLesson()
})
</script>
