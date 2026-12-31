<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Loading -->
    <div v-if="loading" class="flex justify-center items-center min-h-[60vh]">
      <div class="text-center">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
        <p class="text-gray-600">{{ $t('courses.loading_lesson') }}</p>
      </div>
    </div>

    <div v-else-if="locked" class="flex justify-center items-center min-h-[60vh]">
      <div class="text-center max-w-md px-4">
        <svg class="w-12 h-12 mx-auto mb-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
        </svg>
        <h1 class="text-2xl font-bold text-gray-900 mb-4">{{ $t('courses.lesson_locked') }}</h1>
        <p class="text-gray-600 mb-6">{{ $t('courses.lesson_access_denied') }}</p>
        <div class="flex flex-col sm:flex-row gap-3 justify-center">
          <NuxtLink :to="localePath(`/courses/${slug}`)" class="btn-primary px-6 py-2 text-center">
            {{ $t('courses.back_to_course') }}
          </NuxtLink>
          <NuxtLink v-if="!token" :to="loginUrl" class="btn-outline px-6 py-2 text-center">
            {{ $t('auth.login') }}
          </NuxtLink>
        </div>
      </div>
    </div>

    <!-- Error -->
    <div v-else-if="error && !lesson" class="flex justify-center items-center min-h-[60vh]">
      <div class="text-center max-w-md px-4">
        <h2 class="text-2xl font-bold text-gray-900 mb-4">{{ $t('common.error') }}</h2>
        <p class="text-gray-600 mb-6">{{ error }}</p>
        <div class="flex flex-col sm:flex-row gap-3 justify-center">
          <button @click="loadLesson" class="btn-primary px-6 py-2">
            {{ $t('common.retry') }}
          </button>
          <NuxtLink :to="localePath(`/courses/${slug}`)" class="btn-outline px-6 py-2 text-center">
            {{ $t('courses.back_to_course') }}
          </NuxtLink>
        </div>
      </div>
    </div>

    <!-- Lesson content -->
    <div v-else-if="lesson">
      <!-- Lesson header -->
      <section class="bg-white border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
          <nav class="flex mb-4 text-sm" :aria-label="$t('common.breadcrumb')">
            <ol class="flex items-center flex-wrap gap-x-2 gap-y-1">
              <li>
                <NuxtLink :to="localePath('/')" class="text-gray-400 hover:text-gray-600">{{ $t('common.home') }}</NuxtLink>
              </li>
              <li class="flex items-center text-gray-300">
                <svg class="h-4 w-4 mx-2 rtl:rotate-180" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                </svg>
                <NuxtLink :to="localePath('/courses')" class="text-gray-400 hover:text-gray-600">{{ $t('navigation.courses') }}</NuxtLink>
              </li>
              <li class="flex items-center text-gray-300">
                <svg class="h-4 w-4 mx-2 rtl:rotate-180" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                </svg>
                <NuxtLink :to="localePath(`/courses/${slug}`)" class="text-gray-400 hover:text-gray-600 line-clamp-1">
                  {{ lesson.course?.title || slug }}
                </NuxtLink>
              </li>
              <li class="flex items-center text-gray-300">
                <svg class="h-4 w-4 mx-2 rtl:rotate-180" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                </svg>
                <span class="text-gray-600 line-clamp-1">{{ lesson.title }}</span>
              </li>
            </ol>
          </nav>

          <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-3">{{ lesson.title }}</h1>
          <div class="flex flex-wrap items-center gap-3 text-sm text-gray-600">
            <span :class="typeBadgeClass">{{ lessonTypeLabel }}</span>
            <span v-if="lesson.duration_minutes" class="inline-flex items-center gap-1">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              {{ lesson.duration_minutes }} {{ $t('courses.minutes') }}
            </span>
          </div>
        </div>
      </section>

      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <div class="lg:col-span-2">
            <div v-if="error" class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
              {{ error }}
              <NuxtLink v-if="!token" :to="loginUrl" class="ms-2 font-medium underline">{{ $t('auth.login') }}</NuxtLink>
            </div>
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 md:p-8">
              <h2 class="text-xl font-bold text-gray-900 mb-6">{{ $t('courses.lesson_content') }}</h2>
              <LessonContent :lesson="lesson" @progress="onVideoProgress" @ended="markComplete" />
            </div>

            <div v-if="token && canTrackProgress" class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-200 bg-white p-4">
              <p class="text-sm text-gray-700">
                {{ $t('courses.course_progress') }}: {{ Math.round(courseProgress) }}%
                <span v-if="lessonCompleted" class="ms-2 font-medium text-green-700">{{ $t('courses.completed') }}</span>
              </p>
              <button
                type="button"
                class="btn-primary px-4 py-2 text-sm"
                :disabled="markingComplete || lessonCompleted"
                @click="markComplete"
              >
                {{ markingComplete ? $t('courses.marking_complete') : (lessonCompleted ? $t('courses.completed') : $t('courses.mark_complete')) }}
              </button>
            </div>

            <div class="flex flex-wrap justify-between items-center mt-6 gap-4">
              <NuxtLink
                :to="localePath(`/courses/${slug}`)"
                class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 hover:text-primary-600 transition-colors"
              >
                <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                {{ $t('courses.back_to_course') }}
              </NuxtLink>
              <div class="flex items-center gap-3">
                <NuxtLink
                  v-if="previousLesson"
                  :to="localePath(`/courses/${slug}/lessons/${previousLesson.id}`)"
                  class="btn-outline px-4 py-2 text-sm"
                >
                  {{ $t('courses.previous_lesson') }}
                </NuxtLink>
                <NuxtLink
                  v-if="nextLesson"
                  :to="localePath(`/courses/${slug}/lessons/${nextLesson.id}`)"
                  class="btn-primary px-4 py-2 text-sm"
                >
                  {{ $t('courses.next_lesson') }}
                </NuxtLink>
              </div>
            </div>
          </div>

          <aside v-if="courseLessons.length" class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 h-fit">
            <h2 class="text-base font-semibold text-gray-900 mb-3">{{ $t('courses.course_lessons') }}</h2>
            <ol class="space-y-1">
              <li v-for="(item, index) in courseLessons" :key="item.id">
                <NuxtLink
                  v-if="item.can_access"
                  :to="localePath(`/courses/${slug}/lessons/${item.id}`)"
                  class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm"
                  :class="String(item.id) === String(lesson.id) ? 'bg-primary-50 text-primary-700 font-medium' : 'text-gray-700 hover:bg-gray-50'"
                >
                  <span class="w-5 text-xs text-gray-500">{{ index + 1 }}</span>
                  <span class="line-clamp-2">{{ item.title }}</span>
                  <span v-if="item.completed" class="ms-auto text-xs text-green-700">{{ $t('courses.completed') }}</span>
                </NuxtLink>
                <div v-else class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-gray-400">
                  <span class="w-5 text-xs">{{ index + 1 }}</span>
                  <span class="line-clamp-2">{{ item.title }}</span>
                </div>
              </li>
            </ol>
          </aside>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
const route = useRoute()
const { localePath } = useLocalizedRoute()
const { t } = useLocale()
const slug = computed(() => route.params.slug as string)
const lessonId = computed(() => route.params.lessonId as string)

const loading = ref(true)
const error = ref('')
const locked = ref(false)
const { init, token } = useAuth()
const loginUrl = computed(() => localePath(`/login?redirect=${encodeURIComponent(localePath(`/courses/${slug.value}/lessons/${lessonId.value}`))}`))
const lesson = ref<any>(null)
const courseLessons = ref<any[]>([])
const courseProgress = ref(0)
const markingComplete = ref(false)
const lastProgressSent = ref(0)
let playbackHeartbeat: ReturnType<typeof setInterval> | null = null
const lessonCompleted = computed(() => lesson.value?.user_progress?.status === 'completed' || Number(lesson.value?.user_progress?.progress_percentage) >= 100)
const canTrackProgress = computed(() => Boolean(token.value && lesson.value && !locked.value))

const stopPlaybackHeartbeat = () => {
  if (playbackHeartbeat) {
    clearInterval(playbackHeartbeat)
    playbackHeartbeat = null
  }
}
const accessibleLessons = computed(() => courseLessons.value.filter((item) => item.can_access))
const currentIndex = computed(() => accessibleLessons.value.findIndex((item) => String(item.id) === String(lessonId.value)))
const previousLesson = computed(() => currentIndex.value > 0 ? accessibleLessons.value[currentIndex.value - 1] : null)
const nextLesson = computed(() => currentIndex.value >= 0 && currentIndex.value < accessibleLessons.value.length - 1 ? accessibleLessons.value[currentIndex.value + 1] : null)

const lessonTypeLabel = computed(() => {
  const type = lesson.value?.type || 'text'
  const key = `courses.lesson_type_${type}`
  const translated = t(key)
  return translated !== key ? translated : type
})

const typeBadgeClass = computed(() => {
  const type = lesson.value?.type || 'text'
  const colors: Record<string, string> = {
    video: 'px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800',
    text: 'px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800',
    audio: 'px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800',
    document: 'px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800',
    file: 'px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800',
    live: 'px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800',
    interactive: 'px-2.5 py-0.5 rounded-full text-xs font-medium bg-cyan-100 text-cyan-800',
    assignment: 'px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800',
    quiz: 'px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800'
  }
  return colors[type] || colors.text
})

const loadLesson = async () => {
  loading.value = true
  error.value = ''
  locked.value = false

  await init()
  stopPlaybackHeartbeat()

  const redirectUrl = `/courses/${slug.value}/lessons/${lessonId.value}`
  courseLessons.value = []
  lastProgressSent.value = 0

  try {
    const api = useApi()
    const lessonResponse = await api.get(`/lessons/${lessonId.value}`)
    lesson.value = lessonResponse.data.data
    try {
      const courseResponse = await api.get(`/courses/slug/${slug.value}`)
      courseLessons.value = courseResponse.data.data?.lessons || []
      courseProgress.value = Number(courseResponse.data.data?.progress_percentage || courseResponse.data.data?.enrollment?.progress_percentage || 0)
    } catch {
      courseLessons.value = []
    }
    if (lesson.value?.type === 'video' || lesson.value?.video_provider) {
      try {
        let sessionId: string | undefined
        if (token.value) {
          const started = await api.post(`/lessons/${lessonId.value}/playback/start`, { takeover: true })
          sessionId = started.data.data?.playback_session_id
        }
        const playback = await api.get(`/lessons/${lessonId.value}/playback`, {
          params: sessionId ? { playback_session_id: sessionId } : undefined
        })
        lesson.value.video_url = playback.data.data?.url
        if (sessionId) {
          playbackHeartbeat = setInterval(() => {
            api.post('/lessons/playback/heartbeat', { playback_session_id: sessionId }).catch(() => {
              stopPlaybackHeartbeat()
              if (lesson.value) lesson.value.video_url = null
              error.value = t('courses.playback_busy')
            })
          }, 30000)
        }
      } catch (playbackErr: any) {
        if (playbackErr.response?.status === 409) {
          error.value = t('courses.playback_busy')
        } else if (!token.value) {
          error.value = t('courses.preview_sign_in_to_play')
        } else {
          error.value = playbackErr.response?.data?.message || t('courses.lesson_load_failed')
        }
      }
    }
  } catch (err: any) {
    if (err.response?.status === 401 && token.value) {
      loading.value = false
      await navigateTo(`/login?redirect=${encodeURIComponent(redirectUrl)}`)
      return
    }
    if (err.response?.status === 409) {
      error.value = t('courses.playback_busy')
    } else if (err.response?.status === 403) {
      locked.value = true
    } else {
      error.value = err.response?.data?.message || t('courses.lesson_load_failed')
    }
  } finally {
    loading.value = false
  }
}

useHead(() => ({
  title: lesson.value?.title || t('courses.lesson_content')
}))

onMounted(() => {
  loadLesson()
})

watch(lessonId, () => {
  loadLesson()
})

const applyEnrollment = (enrollment: any) => {
  if (!enrollment) return
  courseProgress.value = Number(enrollment.progress_percentage || 0)
}

const markComplete = async () => {
  if (!canTrackProgress.value || markingComplete.value || lessonCompleted.value) return
  markingComplete.value = true
  try {
    const api = useApi()
    const response = await api.post(`/lessons/${lessonId.value}/complete`)
    if (lesson.value) {
      lesson.value.user_progress = response.data.data?.progress || { status: 'completed', progress_percentage: 100 }
    }
    applyEnrollment(response.data.data?.enrollment)
    const current = courseLessons.value.find((item) => String(item.id) === String(lessonId.value))
    if (current) current.completed = true
  } catch (err: any) {
    error.value = err.response?.data?.message || t('courses.lesson_complete_failed')
  } finally {
    markingComplete.value = false
  }
}

const onVideoProgress = async ({ currentTime, duration }: { currentTime: number; duration: number }) => {
  if (!canTrackProgress.value || lessonCompleted.value) return
  const percentage = Math.min(99, Math.round((currentTime / duration) * 100))
  if (percentage < lastProgressSent.value + 10) return
  lastProgressSent.value = percentage
  try {
    const api = useApi()
    const response = await api.post(`/lessons/${lessonId.value}/progress`, {
      progress_percentage: percentage,
      watch_time: Math.round(currentTime),
    })
    applyEnrollment(response.data.data?.enrollment)
  } catch {
    // Progress updates are best-effort while the lesson stays open.
  }
}

onUnmounted(() => {
  stopPlaybackHeartbeat()
})
</script>
