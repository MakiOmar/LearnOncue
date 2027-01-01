<template>
  <div>
    <!-- Loading State -->
    <div v-if="loading" class="text-center py-8">
      <div class="flex items-center justify-center">
        <svg class="animate-spin h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        {{ $t('common.loading') }}
      </div>
    </div>

    <!-- Lesson Not Found -->
    <div v-else-if="!lesson" class="text-center py-8">
      <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
      </svg>
      <h3 class="text-lg font-medium text-gray-900 mb-2">{{ $t('lessons.lesson_not_found') }}</h3>
      <p class="text-gray-500 mb-4">{{ $t('lessons.lesson_not_found_description') }}</p>
      <button @click="goBack" class="btn-primary">
        {{ $t('lessons.go_back') }}
      </button>
    </div>

    <!-- Lesson Content -->
    <div v-else>
      <!-- Lesson Header -->
      <div class="mb-8">
        <div class="flex items-center justify-between mb-4">
          <button @click="goBack" class="text-primary-600 hover:text-primary-800 flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
            {{ $t('lessons.back_to_course') }}
          </button>
          <div class="flex items-center space-x-2">
            <span 
              :class="getStatusClass(lesson.status)"
              class="px-3 py-1 rounded-full text-sm font-medium"
            >
              {{ $t(`lessons.status_${lesson.status}`) }}
            </span>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
          <!-- Lesson Content -->
          <div class="lg:col-span-3">
            <div class="card">
              <div class="mb-6">
                <h1 class="text-3xl font-bold text-gray-900 mb-4">{{ lesson.title }}</h1>
                <div class="flex items-center space-x-4 text-sm text-gray-600 mb-4">
                  <span>
                    <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    {{ lesson.duration_minutes || 0 }} {{ $t('lessons.minutes') }}
                  </span>
                  <span>
                    <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                    </svg>
                    {{ $t(`lessons.type_${lesson.type}`) }}
                  </span>
                  <span>
                    <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                    </svg>
                    {{ lesson.course?.title }}
                  </span>
                </div>
                <p class="text-gray-600">{{ lesson.description }}</p>
              </div>

              <!-- Lesson Content Display -->
              <div class="lesson-content">
                <!-- Video Lesson -->
                <div v-if="lesson.type === 'video' && lesson.video_url" class="mb-6">
                  <div class="relative aspect-video bg-black rounded-lg overflow-hidden">
                    <video
                      v-if="lesson.video_url"
                      :src="lesson.video_url"
                      controls
                      class="w-full h-full"
                      @ended="onVideoEnded"
                      @timeupdate="onVideoTimeUpdate"
                    >
                      {{ $t('lessons.video_not_supported') }}
                    </video>
                    <div v-else class="flex items-center justify-center h-full text-white">
                      <p>{{ $t('lessons.video_not_available') }}</p>
                    </div>
                  </div>
                </div>

                <!-- Audio Lesson -->
                <div v-if="lesson.type === 'audio' && lesson.audio_url" class="mb-6">
                  <div class="bg-gray-100 rounded-lg p-6">
                    <audio
                      :src="lesson.audio_url"
                      controls
                      class="w-full"
                      @ended="onAudioEnded"
                      @timeupdate="onAudioTimeUpdate"
                    >
                      {{ $t('lessons.audio_not_supported') }}
                    </audio>
                  </div>
                </div>

                <!-- Text Content -->
                <div v-if="lesson.content_text" class="mb-6">
                  <div class="prose max-w-none">
                    <div v-html="lesson.content_text"></div>
                  </div>
                </div>

                <!-- Document Content -->
                <div v-if="lesson.type === 'document' && lesson.document_url" class="mb-6">
                  <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center justify-between">
                      <div class="flex items-center space-x-3">
                        <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <div>
                          <p class="font-medium text-gray-900">{{ $t('lessons.document') }}</p>
                          <p class="text-sm text-gray-600">{{ $t('lessons.click_to_download') }}</p>
                        </div>
                      </div>
                      <a
                        :href="lesson.document_url"
                        target="_blank"
                        class="btn-primary"
                      >
                        {{ $t('lessons.download') }}
                      </a>
                    </div>
                  </div>
                </div>

                <!-- Interactive Content -->
                <div v-if="lesson.type === 'interactive' && lesson.interactive_content" class="mb-6">
                  <div class="border border-gray-200 rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4">{{ $t('lessons.interactive_content') }}</h3>
                    <div v-html="lesson.interactive_content"></div>
                  </div>
                </div>

                <!-- Quiz Content -->
                <div v-if="lesson.type === 'quiz'" class="mb-6">
                  <div class="border border-purple-200 rounded-lg p-6 bg-purple-50">
                    <h3 class="text-lg font-semibold text-purple-900 mb-2">{{ $t('lessons.quiz') }}</h3>
                    <p v-if="lesson.quiz?.title" class="text-purple-800 mb-4">{{ lesson.quiz.title }}</p>
                    <button
                      v-if="lesson.quiz?.id"
                      @click="startQuiz"
                      class="btn-primary"
                    >
                      {{ $t('quizzes.start_quiz') }}
                    </button>
                    <p v-else class="text-sm text-purple-700">{{ $t('lessons.quiz_not_linked') }}</p>
                  </div>
                </div>

                <!-- Assignment Content -->
                <div v-if="lesson.type === 'assignment'" class="mb-6">
                  <div class="border border-gray-200 rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4">{{ $t('lessons.assignment') }}</h3>
                    <div v-if="lesson.content_text" class="prose max-w-none mb-4">
                      <div v-html="lesson.content_text"></div>
                    </div>
                    <div v-if="lesson.assignment_instructions" class="mb-4">
                      <h4 class="font-medium mb-2">{{ $t('lessons.instructions') }}:</h4>
                      <p class="text-gray-600">{{ lesson.assignment_instructions }}</p>
                    </div>
                    <div v-if="lesson.assignment_file" class="mb-4">
                      <h4 class="font-medium mb-2">{{ $t('lessons.assignment_file') }}:</h4>
                      <a
                        :href="lesson.assignment_file"
                        target="_blank"
                        class="text-primary-600 hover:text-primary-800 underline"
                      >
                        {{ $t('lessons.download_assignment') }}
                      </a>
                    </div>
                  </div>
                </div>

                <!-- No Content Available -->
                <div v-if="!hasContent" class="text-center py-12">
                  <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                  </svg>
                  <p class="text-gray-500">{{ $t('lessons.no_content_available') }}</p>
                </div>
              </div>

              <!-- Lesson Actions -->
              <div class="border-t border-gray-200 pt-6 mt-6">
                <div class="flex items-center justify-between">
                  <div class="flex items-center space-x-4">
                    <button
                      v-if="previousLesson"
                      @click="goToLesson(previousLesson)"
                      class="btn-secondary"
                    >
                      <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                      </svg>
                      {{ $t('lessons.previous') }}
                    </button>
                    <button
                      v-if="nextLesson"
                      @click="goToLesson(nextLesson)"
                      class="btn-primary"
                    >
                      {{ $t('lessons.next') }}
                      <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                      </svg>
                    </button>
                  </div>
                  <div class="flex items-center space-x-2">
                    <button
                      v-if="lesson.status !== 'completed'"
                      @click="markAsComplete"
                      :disabled="markingComplete"
                      class="btn-primary"
                    >
                      <svg v-if="markingComplete" class="animate-spin w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                      </svg>
                      {{ markingComplete ? $t('lessons.marking_complete') : $t('lessons.mark_complete') }}
                    </button>
                    <span v-else class="text-green-600 font-medium flex items-center">
                      <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                      </svg>
                      {{ $t('lessons.completed') }}
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Lesson Sidebar -->
          <div class="lg:col-span-1">
            <div class="card sticky top-6">
              <h3 class="font-semibold text-gray-900 mb-4">{{ $t('lessons.lesson_progress') }}</h3>
              
              <!-- Progress Bar -->
              <div class="mb-6">
                <div class="flex justify-between text-sm text-gray-600 mb-2">
                  <span>{{ $t('lessons.progress') }}</span>
                  <span>{{ lessonProgress }}%</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                  <div
                    class="bg-primary-600 h-2 rounded-full transition-all duration-300"
                    :style="{ width: `${lessonProgress}%` }"
                  ></div>
                </div>
              </div>

              <!-- Lesson Info -->
              <div class="space-y-4 text-sm">
                <div class="flex justify-between">
                  <span class="text-gray-600">{{ $t('lessons.type') }}:</span>
                  <span class="font-medium">{{ $t(`lessons.type_${lesson.type}`) }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600">{{ $t('lessons.duration') }}:</span>
                  <span class="font-medium">{{ lesson.duration_minutes || 0 }} {{ $t('lessons.minutes') }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600">{{ $t('lessons.status') }}:</span>
                  <span class="font-medium">{{ $t(`lessons.status_${lesson.status}`) }}</span>
                </div>
                <div v-if="lesson.last_accessed_at" class="flex justify-between">
                  <span class="text-gray-600">{{ $t('lessons.last_accessed') }}:</span>
                  <span class="font-medium">{{ formatDate(lesson.last_accessed_at) }}</span>
                </div>
              </div>

              <!-- Course Navigation -->
              <div class="mt-6 pt-6 border-t border-gray-200">
                <h4 class="font-medium text-gray-900 mb-3">{{ $t('lessons.course_lessons') }}</h4>
                <div class="space-y-2">
                  <div
                    v-for="(courseLesson, index) in courseLessons"
                    :key="courseLesson.id"
                    class="flex items-center space-x-3 p-2 rounded-lg cursor-pointer transition-colors"
                    :class="{
                      'bg-primary-100 text-primary-800': courseLesson.id === lesson.id,
                      'hover:bg-gray-50': courseLesson.id !== lesson.id
                    }"
                    @click="goToLesson(courseLesson)"
                  >
                    <div class="flex-shrink-0">
                      <div 
                        class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-medium"
                        :class="getLessonStatusClass(courseLesson.status)"
                      >
                        <span v-if="courseLesson.status === 'completed'">✓</span>
                        <span v-else>{{ index + 1 }}</span>
                      </div>
                    </div>
                    <div class="flex-1 min-w-0">
                      <p class="text-sm font-medium truncate">{{ courseLesson.title }}</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api, { lessonsAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useI18n } from 'vue-i18n'

const route = useRoute()
const router = useRouter()
const { showToast } = useToast()
const { t } = useI18n()

// Reactive data
const lesson = ref<any>(null)
const courseLessons = ref<any[]>([])
const loading = ref(false)
const markingComplete = ref(false)
const lessonProgress = ref(0)
const watchTime = ref(0)
const totalTime = ref(0)

// Computed
const hasContent = computed(() => {
  if (!lesson.value) return false
  return !!(
    lesson.value.type === 'quiz' ||
    lesson.value.video_url ||
    lesson.value.audio_url ||
    lesson.value.content_text ||
    lesson.value.document_url ||
    lesson.value.interactive_content
  )
})

const previousLesson = computed(() => {
  if (!lesson.value || !courseLessons.value.length) return null
  const currentIndex = courseLessons.value.findIndex(l => l.id === lesson.value.id)
  return currentIndex > 0 ? courseLessons.value[currentIndex - 1] : null
})

const nextLesson = computed(() => {
  if (!lesson.value || !courseLessons.value.length) return null
  const currentIndex = courseLessons.value.findIndex(l => l.id === lesson.value.id)
  return currentIndex < courseLessons.value.length - 1 ? courseLessons.value[currentIndex + 1] : null
})

// Methods
const loadLesson = async () => {
  loading.value = true
  try {
    const lessonId = Number(route.params.id)
    const response = await lessonsAPI.getById(lessonId)
    lesson.value = response.data?.data || response.data
    
    if (lesson.value) {
      if (lesson.value.type === 'video' || lesson.value.video_provider) {
        const started = await api.post(`/lessons/${lessonId}/playback/start`, { takeover: true })
        const sessionId = started.data?.data?.playback_session_id
        const playback = await api.get(`/lessons/${lessonId}/playback`, { params: { playback_session_id: sessionId } })
        lesson.value.video_url = playback.data?.data?.url
      }
      await loadCourseLessons()
      await loadLessonProgress()
    }
  } catch (error: any) {
    console.error('Error loading lesson:', error)
    showToast(t('student_app.error_loading_lesson', { message: error.response?.data?.message || error.message }), 'error')
    lesson.value = null
  } finally {
    loading.value = false
  }
}

const loadCourseLessons = async () => {
  if (!lesson.value?.course_id) return
  
  try {
    const response = await lessonsAPI.getByCourse(lesson.value.course_id)
    courseLessons.value = response.data?.data?.data || response.data?.data || []
  } catch (error: any) {
    console.error('Error loading course lessons:', error)
  }
}

const loadLessonProgress = async () => {
  if (!lesson.value?.id) return
  
  try {
    const response = await lessonsAPI.getProgress(lesson.value.id)
    const progressData = response.data?.data || response.data
    lessonProgress.value = progressData.progress_percentage || 0
    watchTime.value = progressData.watch_time || 0
    totalTime.value = (lesson.value.duration_minutes || 0) * 60
  } catch (error: any) {
    console.error('Error loading lesson progress:', error)
  }
}

const updateProgress = async (progress: number) => {
  if (!lesson.value?.id) return
  
  try {
    await lessonsAPI.updateProgress(lesson.value.id, {
      progress_percentage: progress,
      watch_time: watchTime.value
    })
    lessonProgress.value = progress
  } catch (error: any) {
    console.error('Error updating progress:', error)
  }
}

const startQuiz = () => {
  if (lesson.value?.quiz?.id) {
    router.push(`/student/quizzes/${lesson.value.quiz.id}`)
  }
}

const markAsComplete = async () => {
  if (!lesson.value?.id) return
  
  markingComplete.value = true
  try {
    await lessonsAPI.complete(lesson.value.id)
    lesson.value.status = 'completed'
    lessonProgress.value = 100
    showToast(t('student_app.lesson_marked_complete'), 'success')
    
    // Update course lessons list
    const courseLesson = courseLessons.value.find(l => l.id === lesson.value.id)
    if (courseLesson) {
      courseLesson.status = 'completed'
    }
  } catch (error: any) {
    console.error('Error marking lesson as complete:', error)
    showToast(t('student_app.error_marking_lesson'), 'error')
  } finally {
    markingComplete.value = false
  }
}

const onVideoEnded = () => {
  watchTime.value = totalTime.value
  updateProgress(100)
}

const onVideoTimeUpdate = (event: Event) => {
  const video = event.target as HTMLVideoElement
  watchTime.value = video.currentTime
  const progress = totalTime.value > 0 ? (watchTime.value / totalTime.value) * 100 : 0
  updateProgress(Math.min(progress, 100))
}

const onAudioEnded = () => {
  watchTime.value = totalTime.value
  updateProgress(100)
}

const onAudioTimeUpdate = (event: Event) => {
  const audio = event.target as HTMLAudioElement
  watchTime.value = audio.currentTime
  const progress = totalTime.value > 0 ? (watchTime.value / totalTime.value) * 100 : 0
  updateProgress(Math.min(progress, 100))
}

const goBack = () => {
  if (lesson.value?.course_id) {
    router.push(`/student/courses/${lesson.value.course_id}`)
  } else {
    router.push('/student/courses')
  }
}

const goToLesson = (targetLesson: any) => {
  router.push(`/student/lessons/${targetLesson.id}`)
}

const formatDate = (dateString: string) => {
  if (!dateString) return 'N/A'
  return new Date(dateString).toLocaleDateString()
}

const getStatusClass = (status: string) => {
  switch (status) {
    case 'completed': return 'bg-green-100 text-green-800'
    case 'in_progress': return 'bg-blue-100 text-blue-800'
    case 'not_started': return 'bg-gray-100 text-gray-800'
    case 'locked': return 'bg-gray-100 text-gray-500'
    default: return 'bg-gray-100 text-gray-800'
  }
}

const getLessonStatusClass = (status: string) => {
  switch (status) {
    case 'completed': return 'bg-green-100 text-green-800'
    case 'in_progress': return 'bg-blue-100 text-blue-800'
    case 'not_started': return 'bg-gray-100 text-gray-800'
    case 'locked': return 'bg-gray-100 text-gray-500'
    default: return 'bg-gray-100 text-gray-800'
  }
}

// Lifecycle
onMounted(() => {
  loadLesson()
})

onUnmounted(() => {
  // Save progress when leaving the lesson
  if (lesson.value && lessonProgress.value > 0) {
    updateProgress(lessonProgress.value)
  }
})
</script>

<style scoped>
.lesson-content {
  @apply min-h-[400px];
}

.prose {
  @apply text-gray-700 leading-relaxed;
}

.prose h1, .prose h2, .prose h3, .prose h4, .prose h5, .prose h6 {
  @apply text-gray-900 font-semibold mb-4;
}

.prose p {
  @apply mb-4;
}

.prose ul, .prose ol {
  @apply mb-4 pl-6;
}

.prose li {
  @apply mb-2;
}

.prose blockquote {
  @apply border-l-4 border-primary-200 pl-4 italic text-gray-600;
}

.prose code {
  @apply bg-gray-100 px-2 py-1 rounded text-sm;
}

.prose pre {
  @apply bg-gray-100 p-4 rounded-lg overflow-x-auto;
}

.prose img {
  @apply max-w-full h-auto rounded-lg;
}
</style>
