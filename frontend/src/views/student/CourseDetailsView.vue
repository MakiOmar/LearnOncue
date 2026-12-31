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

    <!-- Course Not Found -->
    <div v-else-if="!course" class="text-center py-8">
      <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
      </svg>
      <h3 class="text-lg font-medium text-gray-900 mb-2">{{ $t('courses.course_not_found') }}</h3>
      <p class="text-gray-500 mb-4">{{ $t('courses.course_not_found_description') }}</p>
      <router-link to="/student/courses" class="btn-primary">
        {{ $t('courses.back_to_courses') }}
      </router-link>
    </div>

    <!-- Course Content -->
    <div v-else>
      <!-- Course Header -->
      <div class="mb-8">
        <div class="flex items-center justify-between mb-4">
          <router-link to="/student/courses" class="text-primary-600 hover:text-primary-800 flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
            {{ $t('courses.back_to_courses') }}
          </router-link>
          <div class="flex items-center space-x-2">
            <span 
              :class="getStatusClass(course.enrollment_status)"
              class="px-3 py-1 rounded-full text-sm font-medium"
            >
              {{ $t(`courses.status_${course.enrollment_status}`) }}
            </span>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
          <!-- Course Info -->
          <div class="lg:col-span-2">
            <div class="relative mb-6">
              <img 
                v-if="course.thumbnail" 
                :src="course.thumbnail" 
                :alt="course.title"
                class="w-full h-64 object-cover rounded-lg"
              />
              <div v-else class="w-full h-64 bg-gray-200 rounded-lg flex items-center justify-center">
                <svg class="w-16 h-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                </svg>
              </div>
            </div>

            <h1 class="text-3xl font-bold text-gray-900 mb-4">{{ course.title }}</h1>
            <p class="text-lg text-gray-600 mb-6">{{ course.description }}</p>

            <!-- Course Stats -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
              <div class="text-center">
                <div class="text-2xl font-bold text-primary-600">{{ course.lessons_count || 0 }}</div>
                <div class="text-sm text-gray-600">{{ $t('courses.lessons') }}</div>
              </div>
              <div class="text-center">
                <div class="text-2xl font-bold text-green-600">{{ course.quizzes_count || 0 }}</div>
                <div class="text-sm text-gray-600">{{ $t('courses.quizzes') }}</div>
              </div>
              <div class="text-center">
                <div class="text-2xl font-bold text-blue-600">{{ course.duration_hours || 0 }}h</div>
                <div class="text-sm text-gray-600">{{ $t('courses.duration') }}</div>
              </div>
              <div class="text-center">
                <div class="text-2xl font-bold text-purple-600">{{ course.progress_percentage || 0 }}%</div>
                <div class="text-sm text-gray-600">{{ $t('courses.progress') }}</div>
              </div>
            </div>

            <!-- Progress Bar -->
            <div class="mb-8">
              <div class="flex justify-between text-sm text-gray-600 mb-2">
                <span>{{ $t('courses.overall_progress') }}</span>
                <span>{{ course.completed_lessons || 0 }} / {{ course.lessons_count || 0 }} {{ $t('courses.lessons_completed') }}</span>
              </div>
              <div class="w-full bg-gray-200 rounded-full h-3">
                <div
                  class="bg-primary-600 h-3 rounded-full transition-all duration-300"
                  :style="{ width: `${course.progress_percentage || 0}%` }"
                ></div>
              </div>
            </div>
          </div>

          <!-- Course Sidebar -->
          <div class="lg:col-span-1">
            <div class="card sticky top-6">
              <div class="text-center mb-6">
                <div class="w-16 h-16 bg-primary-100 rounded-full flex items-center justify-center mx-auto mb-4">
                  <img 
                    v-if="course.instructor?.profile_image" 
                    :src="course.instructor.profile_image" 
                    :alt="course.instructor.name"
                    class="w-12 h-12 rounded-full object-cover"
                  />
                  <svg v-else class="w-8 h-8 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                  </svg>
                </div>
                <h3 class="font-semibold text-gray-900">{{ course.instructor?.name }}</h3>
                <p class="text-sm text-gray-600">{{ $t('courses.instructor') }}</p>
              </div>

              <div class="space-y-4 text-sm">
                <div class="flex justify-between">
                  <span class="text-gray-600">{{ $t('courses.subject') }}:</span>
                  <span class="font-medium">{{ course.subject?.name }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600">{{ $t('courses.level') }}:</span>
                  <span class="font-medium">{{ course.level?.name }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600">{{ $t('courses.enrolled') }}:</span>
                  <span class="font-medium">{{ formatDate(course.enrolled_at) }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600">{{ $t('courses.last_accessed') }}:</span>
                  <span class="font-medium">{{ formatDate(course.last_accessed_at) }}</span>
                </div>
              </div>

              <div class="mt-6 pt-6 border-t border-gray-200">
                <button
                  v-if="nextLesson"
                  @click="startLesson(nextLesson)"
                  class="btn-primary w-full"
                >
                  {{ $t('courses.continue_learning') }}
                </button>
                <button
                  v-else-if="course.progress_percentage === 100"
                  @click="viewCertificate"
                  class="btn-secondary w-full"
                >
                  {{ $t('courses.view_certificate') }}
                </button>
                <button
                  v-else
                  @click="startCourse"
                  class="btn-primary w-full"
                >
                  {{ $t('courses.start_course') }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Lessons Section -->
      <div class="card">
        <h2 class="text-2xl font-bold text-gray-900 mb-6">{{ $t('courses.lessons') }}</h2>
        
        <div v-if="lessonsLoading" class="text-center py-8">
          <div class="flex items-center justify-center">
            <svg class="animate-spin h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ $t('common.loading') }}
          </div>
        </div>

        <div v-else-if="lessons.length === 0" class="text-center py-8">
          <p class="text-gray-500">{{ $t('courses.no_lessons_available') }}</p>
        </div>

        <div v-else class="space-y-4">
          <div
            v-for="(lesson, index) in lessons"
            :key="lesson.id"
            class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow"
            :class="{ 'bg-primary-50 border-primary-200': lesson.id === nextLesson?.id }"
          >
            <div class="flex items-center justify-between">
              <div class="flex items-center space-x-4">
                <div class="flex-shrink-0">
                  <div 
                    class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-medium"
                    :class="getLessonStatusClass(lesson.status)"
                  >
                    <span v-if="lesson.status === 'completed'">✓</span>
                    <span v-else>{{ index + 1 }}</span>
                  </div>
                </div>
                <div class="flex-1">
                  <h3 class="font-semibold text-gray-900">{{ lesson.title }}</h3>
                  <p class="text-sm text-gray-600">{{ lesson.description }}</p>
                  <div class="flex items-center space-x-4 mt-2 text-xs text-gray-500">
                    <span>
                      <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                      </svg>
                      {{ lesson.duration_minutes || 0 }} {{ $t('courses.minutes') }}
                    </span>
                    <span>
                      <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                      </svg>
                      {{ $t(`courses.lesson_type_${lesson.type}`) }}
                    </span>
                  </div>
                </div>
              </div>
              <div class="flex items-center space-x-2">
                <span 
                  :class="getLessonStatusClass(lesson.status)"
                  class="px-2 py-1 rounded-full text-xs font-medium"
                >
                  {{ $t(`courses.lesson_status_${lesson.status}`) }}
                </span>
                <button
                  @click="startLesson(lesson)"
                  class="btn-primary text-sm"
                  :disabled="lesson.status === 'locked'"
                >
                  {{ getLessonButtonText(lesson.status) }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Quizzes Section -->
      <div v-if="quizzes.length > 0" class="card mt-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-6">{{ $t('courses.quizzes') }}</h2>
        
        <div class="space-y-4">
          <div
            v-for="quiz in quizzes"
            :key="quiz.id"
            class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow"
          >
            <div class="flex items-center justify-between">
              <div class="flex items-center space-x-4">
                <div class="flex-shrink-0">
                  <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center">
                    <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                  </div>
                </div>
                <div class="flex-1">
                  <h3 class="font-semibold text-gray-900">{{ quiz.title }}</h3>
                  <p class="text-sm text-gray-600">{{ quiz.description }}</p>
                  <div class="flex items-center space-x-4 mt-2 text-xs text-gray-500">
                    <span>{{ quiz.questions_count || 0 }} {{ $t('courses.questions') }}</span>
                    <span>{{ quiz.time_limit || 0 }} {{ $t('courses.minutes') }}</span>
                    <span>{{ quiz.max_attempts || 0 }} {{ $t('courses.attempts') }}</span>
                  </div>
                </div>
              </div>
              <div class="flex items-center space-x-2">
                <span 
                  v-if="quiz.best_score"
                  class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-medium"
                >
                  {{ $t('courses.best_score') }}: {{ quiz.best_score }}%
                </span>
                <button
                  @click="startQuiz(quiz)"
                  class="btn-primary text-sm"
                >
                  {{ quiz.attempts_count > 0 ? $t('courses.retake_quiz') : $t('courses.start_quiz') }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { coursesAPI, lessonsAPI, quizzesAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useI18n } from 'vue-i18n'

const route = useRoute()
const router = useRouter()
const { showToast } = useToast()
const { t } = useI18n()

// Reactive data
const course = ref<any>(null)
const lessons = ref<any[]>([])
const quizzes = ref<any[]>([])
const loading = ref(false)
const lessonsLoading = ref(false)

// Computed
const nextLesson = computed(() => {
  return lessons.value.find(lesson => lesson.status === 'not_started' || lesson.status === 'in_progress')
})

// Methods
const loadCourse = async () => {
  loading.value = true
  try {
    const courseId = route.params.id
    const response = await coursesAPI.getById(courseId)
    course.value = response.data?.data || response.data
  } catch (error: any) {
    console.error('Error loading course:', error)
    showToast(t('student_app.error_loading_course', { message: error.response?.data?.message || error.message }), 'error')
    course.value = null
  } finally {
    loading.value = false
  }
}

const loadLessons = async () => {
  lessonsLoading.value = true
  try {
    const courseId = route.params.id
    const response = await lessonsAPI.getByCourse(courseId)
    lessons.value = response.data?.data?.data || response.data?.data || []
  } catch (error: any) {
    console.error('Error loading lessons:', error)
    showToast(t('lessons.error_loading'), 'error')
    lessons.value = []
  } finally {
    lessonsLoading.value = false
  }
}

const loadQuizzes = async () => {
  try {
    const courseId = route.params.id
    const response = await quizzesAPI.getByCourse(courseId)
    quizzes.value = response.data?.data?.data || response.data?.data || []
  } catch (error: any) {
    console.error('Error loading quizzes:', error)
    showToast(t('student_app.error_loading_quizzes'), 'error')
    quizzes.value = []
  }
}

const formatDate = (dateString: string) => {
  if (!dateString) return t('student_app.not_available')
  return new Date(dateString).toLocaleDateString()
}

const getStatusClass = (status: string) => {
  switch (status) {
    case 'active': return 'bg-green-100 text-green-800'
    case 'completed': return 'bg-blue-100 text-blue-800'
    case 'paused': return 'bg-yellow-100 text-yellow-800'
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

const getLessonButtonText = (status: string) => {
  switch (status) {
    case 'completed': return t('student_app.review')
    case 'in_progress': return t('student_app.continue')
    case 'not_started': return t('student_app.start')
    case 'locked': return t('student_app.locked')
    default: return t('student_app.start')
  }
}

const startCourse = () => {
  if (nextLesson.value) {
    startLesson(nextLesson.value)
  } else if (lessons.value.length > 0) {
    startLesson(lessons.value[0])
  }
}

const startLesson = (lesson: any) => {
  if (lesson.status === 'locked') {
    showToast(t('student_app.lesson_locked'), 'warning')
    return
  }
  router.push(`/student/lessons/${lesson.id}`)
}

const startQuiz = (quiz: any) => {
  router.push(`/student/quizzes/${quiz.id}`)
}

const viewCertificate = () => {
  showToast(t('student_app.certificate_coming_soon'), 'info')
}

// Lifecycle
onMounted(() => {
  loadCourse()
  loadLessons()
  loadQuizzes()
})
</script>
