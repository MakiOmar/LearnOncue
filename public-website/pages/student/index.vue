<template>
  <div class="min-h-screen bg-slate-50">
    <!-- Loading -->
    <div v-if="pageLoading" class="flex justify-center items-center min-h-[60vh]">
      <div class="text-center">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600 mx-auto mb-4"></div>
        <p class="text-gray-600">{{ $t('dashboard.loading_dashboard') }}</p>
      </div>
    </div>

    <template v-else>
      <!-- Page header -->
      <div class="bg-indigo-950 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
          <h1 class="text-3xl font-extrabold">{{ $t('dashboard.student_dashboard') }}</h1>
          <p class="mt-2 text-slate-200">
            {{ $t('dashboard.welcome_back_named', { name: user?.name }) }}
          </p>
        </div>
      </div>

      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
          <div
            v-for="stat in statCards"
            :key="stat.key"
            class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6"
          >
            <div class="flex items-center">
              <div :class="['flex-shrink-0 h-10 w-10 rounded-lg flex items-center justify-center', stat.bgClass]">
                <svg class="h-5 w-5" :class="stat.iconClass" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="stat.icon" />
                </svg>
              </div>
              <div class="ms-4">
                <p class="text-sm font-medium text-gray-600">{{ stat.label }}</p>
                <p class="text-2xl font-semibold text-gray-900">{{ stat.value }}</p>
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
          <!-- Enrolled courses -->
          <div class="lg:col-span-2">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
              <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-gray-900">{{ $t('dashboard.my_courses') }}</h2>
                <NuxtLink :to="localePath('/courses')" class="text-sm font-medium text-primary-600 hover:text-primary-500">
                  {{ $t('dashboard.browse_courses') }}
                </NuxtLink>
              </div>

              <div v-if="coursesLoading" class="flex justify-center py-12">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary-600"></div>
              </div>

              <div v-else-if="enrolledCourses.length === 0" class="text-center py-12">
                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                  <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                  </svg>
                </div>
                <p class="text-gray-900 font-medium mb-2">{{ $t('dashboard.no_enrolled_courses') }}</p>
                <p class="text-gray-600 mb-6">{{ $t('dashboard.start_learning') }}</p>
                <NuxtLink :to="localePath('/courses')" class="btn-primary inline-flex px-6 py-2">
                  {{ $t('dashboard.browse_courses') }}
                </NuxtLink>
              </div>

              <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div
                  v-for="course in enrolledCourses"
                  :key="course.id"
                  class="border border-slate-100 rounded-2xl overflow-hidden hover:shadow-md transition-shadow"
                >
                  <div class="aspect-video bg-slate-100 relative">
                    <img
                      :src="courseThumbnailSrc(course.thumbnail)"
                      :alt="courseThumbnailAlt(course)"
                      class="w-full h-full object-cover"
                      @error="onCourseThumbnailError"
                    />
                  </div>
                  <div class="p-4">
                    <h3 class="font-semibold text-gray-900 line-clamp-2 mb-2">{{ course.title }}</h3>
                    <p v-if="course.instructor?.name" class="text-sm text-gray-500 mb-3">
                      {{ $t('courses.instructor') }}: {{ course.instructor.name }}
                    </p>
                    <p v-if="course.payment_approved_unopened" class="mb-2 text-sm font-medium text-green-700">
                      {{ $t('courses.payment_approved_start') }}
                    </p>
                    <div class="mb-1 flex items-center justify-between text-xs text-gray-600">
                      <span>{{ $t('courses.course_progress') }}</span>
                      <span>{{ Math.round(course.progress_percentage || course.enrollment?.progress_percentage || 0) }}%</span>
                    </div>
                    <div class="h-2 bg-slate-100 rounded-full mb-3">
                      <div class="h-2 bg-teal-600 rounded-full" :style="{ width: `${course.progress_percentage || course.enrollment?.progress_percentage || 0}%` }"></div>
                    </div>
                    <NuxtLink
                      :to="localePath(`/courses/${course.slug}`)"
                      class="text-sm font-medium text-teal-700"
                    >
                      {{ $t('dashboard.view_course') }}
                    </NuxtLink>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Quick actions -->
          <div>
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
              <h2 class="text-xl font-bold text-gray-900 mb-4">{{ $t('dashboard.continue_learning') }}</h2>
              <div class="space-y-3">
                <NuxtLink
                  v-if="enrolledCourses.length"
                  :to="localePath(`/courses/${enrolledCourses[0].slug}`)"
                  class="flex items-center p-3 rounded-lg border border-gray-200 hover:bg-primary-50 transition-colors"
                >
                  <svg class="h-5 w-5 text-primary-600 me-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                  <span class="text-gray-700">{{ enrolledCourses[0].title }}</span>
                </NuxtLink>
                <NuxtLink
                  :to="localePath('/courses')"
                  class="flex items-center p-3 rounded-lg border border-gray-200 hover:bg-primary-50 transition-colors"
                >
                  <svg class="h-5 w-5 text-primary-600 me-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                  </svg>
                  <span class="text-gray-700">{{ $t('dashboard.browse_courses') }}</span>
                </NuxtLink>
                <NuxtLink
                  :to="localePath('/payment-requests')"
                  class="flex items-center p-3 rounded-lg border border-gray-200 hover:bg-primary-50 transition-colors"
                >
                  <svg class="h-5 w-5 text-primary-600 me-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a5 5 0 00-10 0v2M5 9h14l-1 11H6L5 9z" />
                  </svg>
                  <span class="text-gray-700">{{ $t('payments.requests_title') }}</span>
                </NuxtLink>
                <NuxtLink
                  :to="localePath('/purchases')"
                  class="flex items-center p-3 rounded-lg border border-gray-200 hover:bg-primary-50 transition-colors"
                >
                  <svg class="h-5 w-5 text-primary-600 me-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h18v4H3V3zm2 6h14v12H5V9z" />
                  </svg>
                  <span class="text-gray-700">{{ $t('payments.purchases_title') }}</span>
                </NuxtLink>
                <NuxtLink
                  :to="localePath('/student/progress')"
                  class="flex items-center p-3 rounded-lg border border-gray-200 hover:bg-primary-50 transition-colors"
                >
                  <svg class="h-5 w-5 text-primary-600 me-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                  </svg>
                  <span class="text-gray-700">{{ $t('progress.my_progress') }}</span>
                </NuxtLink>
                <NuxtLink
                  :to="localePath('/profile')"
                  class="flex items-center p-3 rounded-lg border border-gray-200 hover:bg-primary-50 transition-colors"
                >
                  <svg class="h-5 w-5 text-primary-600 me-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                  </svg>
                  <span class="text-gray-700">{{ $t('navigation.profile') }}</span>
                </NuxtLink>
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'default'
})

const { localePath } = useLocalizedRoute()
const { t: translate } = useLocale()

useHead({
  title: () => translate('navigation.student_panel'),
  meta: [
    { name: 'robots', content: 'noindex, nofollow' }
  ]
})

const { t } = useLocale()
const { user, isStudent, init, goHome } = useAuth()

const pageLoading = ref(true)
const coursesLoading = ref(false)
const stats = ref({
  enrollments: 0,
  completed: 0,
  hours: 0,
  score: 0
})
const enrolledCourses = ref<any[]>([])

const statCards = computed(() => [
  {
    key: 'enrollments',
    label: t('dashboard.enrolled_courses'),
    value: stats.value.enrollments,
    bgClass: 'bg-primary-100',
    iconClass: 'text-primary-600',
    icon: 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'
  },
  {
    key: 'completed',
    label: t('dashboard.completed_lessons_count'),
    value: stats.value.completed,
    bgClass: 'bg-green-100',
    iconClass: 'text-green-600',
    icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'
  },
  {
    key: 'hours',
    label: t('dashboard.study_hours'),
    value: `${stats.value.hours}h`,
    bgClass: 'bg-blue-100',
    iconClass: 'text-blue-600',
    icon: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'
  },
  {
    key: 'score',
    label: t('dashboard.average_score'),
    value: `${stats.value.score}%`,
    bgClass: 'bg-purple-100',
    iconClass: 'text-purple-600',
    icon: 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'
  }
])

const loadStats = async () => {
  try {
    const api = useApi()
    const response = await api.get('/dashboard/student-stats')
    const data = response.data.data
    stats.value = {
      enrollments: data.enrollments ?? 0,
      completed: data.completed ?? 0,
      hours: data.hours ?? 0,
      score: data.score ?? 0
    }
  } catch (error) {
    console.error('Failed to load student stats:', error)
  }
}

const loadEnrolledCourses = async () => {
  coursesLoading.value = true
  try {
    const api = useApi()
    const response = await api.get('/courses/enrolled', {
      params: {
        per_page: 6,
        status: 'published',
        exclude_description: true
      }
    })
    const responseData = response.data.data
    enrolledCourses.value = responseData.data || responseData || []
  } catch (error) {
    console.error('Failed to load enrolled courses:', error)
    enrolledCourses.value = []
  } finally {
    coursesLoading.value = false
  }
}

onMounted(async () => {
  await init()

  if (!user.value) {
    const sessionReplaced = useState('auth.sessionReplaced', () => false)
    const replaced = sessionReplaced.value ? '&session=replaced' : ''
    await navigateTo(`/login?redirect=/student${replaced}`)
    return
  }

  if (!isStudent.value) {
    await goHome(user.value)
    return
  }

  const settings = await useApi().get('/settings')
  const year = settings.data.data?.current_academic_year
  if (!user.value.educational_stage_id || !user.value.level_id || user.value.level_confirmed_year !== year) {
    await navigateTo({ path: localePath('/profile'), query: { need: 'stage' } })
    return
  }

  await Promise.all([loadStats(), loadEnrolledCourses()])
  pageLoading.value = false
})
</script>
