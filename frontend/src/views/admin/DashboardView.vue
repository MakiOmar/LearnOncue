<template>
  <div>
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-secondary-900">{{ $t('dashboard.welcome') }} {{ $t('roles.admin') }}</h1>
      <p class="mt-2 text-secondary-600">{{ $t('dashboard.welcome') }} {{ authStore.user?.name || $t('roles.admin') }}!</p>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex justify-center items-center py-12">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600"></div>
      <span class="ml-3 text-secondary-600">{{ $t('common.loading') }}...</span>
    </div>

    <!-- Stats Grid -->
    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
      <!-- Users -->
      <div class="card">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <div class="h-12 w-12 bg-primary-100 rounded-lg flex items-center justify-center">
              <svg class="h-6 w-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
              </svg>
            </div>
          </div>
          <div :class="{ 'mr-4 ml-0': isRTL, 'ml-4': !isRTL }">
            <p class="text-sm font-medium text-secondary-600">{{ $t('dashboard.total_users') }}</p>
            <p class="text-2xl font-semibold text-secondary-900">{{ stats.total_users || 0 }}</p>
            <p class="text-xs text-secondary-500">{{ stats.total_students || 0 }} {{ $t('dashboard.students') }}, {{ stats.total_teachers || 0 }} {{ $t('dashboard.teachers') }}</p>
          </div>
        </div>
      </div>

      <!-- Courses -->
      <div class="card">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <div class="h-12 w-12 bg-green-100 rounded-lg flex items-center justify-center">
              <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
              </svg>
            </div>
          </div>
          <div :class="{ 'mr-4 ml-0': isRTL, 'ml-4': !isRTL }">
            <p class="text-sm font-medium text-secondary-600">{{ $t('dashboard.total_courses') }}</p>
            <p class="text-2xl font-semibold text-secondary-900">{{ stats.total_courses || 0 }}</p>
            <p class="text-xs text-secondary-500">{{ stats.total_lessons || 0 }} {{ $t('dashboard.lessons') }}, {{ stats.total_quizzes || 0 }} {{ $t('dashboard.quizzes') }}</p>
          </div>
        </div>
      </div>

      <!-- Media & Live Lessons -->
      <div class="card">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <div class="h-12 w-12 bg-blue-100 rounded-lg flex items-center justify-center">
              <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
              </svg>
            </div>
          </div>
          <div :class="{ 'mr-4 ml-0': isRTL, 'ml-4': !isRTL }">
            <p class="text-sm font-medium text-secondary-600">{{ $t('dashboard.media_library') }}</p>
            <p class="text-2xl font-semibold text-secondary-900">{{ stats.total_media || 0 }}</p>
            <p class="text-xs text-secondary-500">{{ stats.total_live_lessons || 0 }} {{ $t('dashboard.live_lessons') }}</p>
          </div>
        </div>
      </div>

      <!-- Educational Data -->
      <div class="card">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <div class="h-12 w-12 bg-purple-100 rounded-lg flex items-center justify-center">
              <svg class="h-6 w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
              </svg>
            </div>
          </div>
          <div :class="{ 'mr-4 ml-0': isRTL, 'ml-4': !isRTL }">
            <p class="text-sm font-medium text-secondary-600">{{ $t('dashboard.educational_data') }}</p>
            <p class="text-2xl font-semibold text-secondary-900">{{ stats.total_subjects || 0 }}</p>
            <p class="text-xs text-secondary-500">{{ stats.total_stages || 0 }} {{ $t('dashboard.stages') }}</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick Actions and Recent Activity -->
    <div v-if="!loading" class="grid grid-cols-1 lg:grid-cols-2 gap-8">
      <div class="card">
        <h3 class="text-lg font-semibold text-secondary-900 mb-6">{{ $t('dashboard.quick_actions') }}</h3>
        <div class="space-y-3">
          <router-link
            to="/admin/users"
            class="flex items-center p-4 rounded-lg border border-secondary-200 hover:bg-secondary-50 transition-colors duration-200 group"
          >
            <div class="h-10 w-10 bg-primary-100 rounded-lg flex items-center justify-center group-hover:bg-primary-200 transition-colors" :class="{ 'ml-4 mr-0': isRTL, 'mr-4': !isRTL }">
              <svg class="h-5 w-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
              </svg>
            </div>
            <div>
              <p class="font-medium text-secondary-900">{{ $t('users.user_management') }}</p>
              <p class="text-sm text-secondary-600">{{ $t('users.user_management') }}</p>
            </div>
          </router-link>

          <router-link
            to="/admin/educational-stages"
            class="flex items-center p-4 rounded-lg border border-secondary-200 hover:bg-secondary-50 transition-colors duration-200 group"
          >
            <div class="h-10 w-10 bg-blue-100 rounded-lg flex items-center justify-center group-hover:bg-blue-200 transition-colors" :class="{ 'ml-4 mr-0': isRTL, 'mr-4': !isRTL }">
              <svg class="h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
              </svg>
            </div>
            <div>
              <p class="font-medium text-secondary-900">{{ $t('educational_stages.stage_management') }}</p>
              <p class="text-sm text-secondary-600">{{ $t('educational_stages.stage_management') }}</p>
            </div>
          </router-link>

          <router-link
            to="/admin/subjects"
            class="flex items-center p-4 rounded-lg border border-secondary-200 hover:bg-secondary-50 transition-colors duration-200 group"
          >
            <div class="h-10 w-10 bg-green-100 rounded-lg flex items-center justify-center group-hover:bg-green-200 transition-colors" :class="{ 'ml-4 mr-0': isRTL, 'mr-4': !isRTL }">
              <svg class="h-5 w-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
              </svg>
            </div>
            <div>
              <p class="font-medium text-secondary-900">{{ $t('subjects.subject_management') }}</p>
              <p class="text-sm text-secondary-600">{{ $t('subjects.subject_management') }}</p>
            </div>
          </router-link>

          <router-link
            to="/admin/courses"
            class="flex items-center p-4 rounded-lg border border-secondary-200 hover:bg-secondary-50 transition-colors duration-200 group"
          >
            <div class="h-10 w-10 bg-purple-100 rounded-lg flex items-center justify-center group-hover:bg-purple-200 transition-colors" :class="{ 'ml-4 mr-0': isRTL, 'mr-4': !isRTL }">
              <svg class="h-5 w-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
              </svg>
            </div>
            <div>
              <p class="font-medium text-secondary-900">{{ $t('courses.course_management') }}</p>
              <p class="text-sm text-secondary-600">{{ $t('courses.manage_courses') }}</p>
            </div>
          </router-link>

          <router-link
            to="/admin/media"
            class="flex items-center p-4 rounded-lg border border-secondary-200 hover:bg-secondary-50 transition-colors duration-200 group"
          >
            <div class="h-10 w-10 bg-indigo-100 rounded-lg flex items-center justify-center group-hover:bg-indigo-200 transition-colors" :class="{ 'ml-4 mr-0': isRTL, 'mr-4': !isRTL }">
              <svg class="h-5 w-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
              </svg>
            </div>
            <div>
              <p class="font-medium text-secondary-900">{{ $t('media.media_library') }}</p>
              <p class="text-sm text-secondary-600">{{ $t('media.manage_files') }}</p>
            </div>
          </router-link>

          <router-link
            to="/admin/live-lessons"
            class="flex items-center p-4 rounded-lg border border-secondary-200 hover:bg-secondary-50 transition-colors duration-200 group"
          >
            <div class="h-10 w-10 bg-red-100 rounded-lg flex items-center justify-center group-hover:bg-red-200 transition-colors" :class="{ 'ml-4 mr-0': isRTL, 'mr-4': !isRTL }">
              <svg class="h-5 w-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
              </svg>
            </div>
            <div>
              <p class="font-medium text-secondary-900">{{ $t('live_lessons.live_lessons') }}</p>
              <p class="text-sm text-secondary-600">{{ $t('live_lessons.manage_sessions') }}</p>
            </div>
          </router-link>
        </div>
      </div>

      <div class="card">
        <h3 class="text-lg font-semibold text-secondary-900 mb-6">{{ $t('dashboard.recent_activity') }}</h3>
        <div class="space-y-4">
          <div v-for="activity in recentActivity" :key="activity.id" class="flex items-start" :class="{ 'space-x-reverse space-x-3': isRTL, 'space-x-3': !isRTL }">
            <div class="flex-shrink-0">
              <div class="h-8 w-8 bg-secondary-100 rounded-full flex items-center justify-center">
                <svg class="h-4 w-4 text-secondary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
              </div>
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm text-secondary-900">{{ activity.message }}</p>
              <p class="text-xs text-secondary-500 mt-1">{{ activity.time }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Performance Dashboard -->
    <div v-if="!loading" class="mt-8">
      <PerformanceDashboard />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/stores/auth'
import { useLanguage } from '@/composables/useLanguage'
import { optimizedApiService, parallelDataLoaders } from '@/services/optimizedApi'
import { useToast } from '@/composables/useToast'
import PerformanceDashboard from '@/components/PerformanceDashboard.vue'

const { t } = useI18n()
const { isRTL } = useLanguage()

const authStore = useAuthStore()
const { showToast } = useToast()

const loading = ref(false)
const stats = ref({
  total_users: 0,
  total_students: 0,
  total_teachers: 0,
  total_admins: 0,
  total_content: 0,
  total_courses: 0,
  total_lessons: 0,
  total_quizzes: 0,
  total_media: 0,
  total_live_lessons: 0,
  total_stages: 0,
  total_subjects: 0
})

const recentActivity = ref([
  {
    id: 1,
    message: t('dashboard.recent_activity_new_user'),
    time: '2 hours ago'
  },
  {
    id: 2,
    message: t('dashboard.recent_activity_content_published'),
    time: '4 hours ago'
  },
  {
    id: 3,
    message: t('dashboard.recent_activity_new_subject'),
    time: '1 day ago'
  },
  {
    id: 4,
    message: t('dashboard.recent_activity_stage_updated'),
    time: '2 days ago'
  }
])

const loadStats = async () => {
  loading.value = true
  try {
    console.log('Loading dashboard stats...')
    
    // Load dashboard data with caching
    const data = await parallelDataLoaders.loadDashboardData('admin')
    console.log('Dashboard data received:', data)
    
    // Process stats data
    const statsData = data.stats?.data || data.stats || {}
    console.log('Stats data:', statsData)
    
    // Update stats with received data
    stats.value = {
      ...stats.value,
      ...statsData
    }
    
    // Additional data for admin dashboard
    if (data.users) {
      console.log('Users data loaded:', data.users)
    }
    
    if (data.courses) {
      console.log('Courses data loaded:', data.courses)
    }
    
  } catch (error: any) {
    console.error('Error loading stats:', error)
    console.error('Error details:', error.response?.data || error.message)
    
    // Set some default values for demo purposes
    stats.value = {
      total_users: 25,
      total_students: 20,
      total_teachers: 4,
      total_admins: 1,
      total_content: 15,
      total_courses: 8,
      total_lessons: 45,
      total_quizzes: 12,
      total_media: 0,
      total_live_lessons: 0,
      total_stages: 4,
      total_subjects: 6
    }
    
    showToast('Using demo data - API connection failed', 'warning')
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  loadStats()
})
</script> 