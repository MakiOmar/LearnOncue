<template>
  <div>
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-secondary-900">{{ $t('dashboard.student_dashboard') }}</h1>
      <p class="mt-2 text-secondary-600">{{ $t('dashboard.welcome_back_named', { name: authStore.user?.name }) }}</p>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
      <div class="card">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <div class="h-8 w-8 bg-primary-100 rounded-lg flex items-center justify-center">
              <svg class="h-5 w-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
              </svg>
            </div>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-secondary-600">{{ $t('dashboard.enrolled_courses') }}</p>
            <p class="text-2xl font-semibold text-secondary-900">{{ stats.enrollments || 0 }}</p>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <div class="h-8 w-8 bg-green-100 rounded-lg flex items-center justify-center">
              <svg class="h-5 w-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
              </svg>
            </div>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-secondary-600">{{ $t('dashboard.completed_lessons_count') }}</p>
            <p class="text-2xl font-semibold text-secondary-900">{{ stats.completed || 0 }}</p>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <div class="h-8 w-8 bg-blue-100 rounded-lg flex items-center justify-center">
              <svg class="h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </div>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-secondary-600">{{ $t('dashboard.study_hours') }}</p>
            <p class="text-2xl font-semibold text-secondary-900">{{ stats.hours || 0 }}h</p>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <div class="h-8 w-8 bg-purple-100 rounded-lg flex items-center justify-center">
              <svg class="h-5 w-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
              </svg>
            </div>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-secondary-600">{{ $t('dashboard.average_score') }}</p>
            <p class="text-2xl font-semibold text-secondary-900">{{ stats.score || 0 }}%</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="card">
        <h3 class="text-lg font-medium text-secondary-900 mb-4">{{ $t('dashboard.continue_learning') }}</h3>
        <div class="space-y-3">
          <router-link
            to="/student/courses"
            class="flex items-center p-3 rounded-lg border border-secondary-200 hover:bg-secondary-50 transition-colors"
          >
            <svg class="h-5 w-5 text-primary-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
            </svg>
            <span class="text-secondary-700">{{ $t('dashboard.browse_courses') }}</span>
          </router-link>

          <router-link
            to="/student/subjects"
            class="flex items-center p-3 rounded-lg border border-secondary-200 hover:bg-secondary-50 transition-colors"
          >
            <svg class="h-5 w-5 text-primary-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
            </svg>
            <span class="text-secondary-700">{{ $t('dashboard.browse_subjects') }}</span>
          </router-link>

          <router-link
            to="/student/content"
            class="flex items-center p-3 rounded-lg border border-secondary-200 hover:bg-secondary-50 transition-colors"
          >
            <svg class="h-5 w-5 text-primary-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            <span class="text-secondary-700">{{ $t('dashboard.view_learning_content') }}</span>
          </router-link>

          <router-link
            to="/student/progress"
            class="flex items-center p-3 rounded-lg border border-secondary-200 hover:bg-secondary-50 transition-colors"
          >
            <svg class="h-5 w-5 text-primary-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
            </svg>
            <span class="text-secondary-700">{{ $t('dashboard.view_my_progress') }}</span>
          </router-link>
        </div>
      </div>

      <div class="card">
        <h3 class="text-lg font-medium text-secondary-900 mb-4">{{ $t('dashboard.recent_activity') }}</h3>
        <div class="space-y-3">
          <div v-for="activity in recentActivity" :key="activity.id" class="flex items-start space-x-3">
            <div class="flex-shrink-0">
              <div class="h-8 w-8 bg-secondary-100 rounded-full flex items-center justify-center">
                <svg class="h-4 w-4 text-secondary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
              </div>
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm text-secondary-900">{{ activity.message }}</p>
              <p class="text-xs text-secondary-500">{{ activity.time }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { dashboardAPI } from '@/services/api'
import { useI18n } from 'vue-i18n'

const authStore = useAuthStore()
const { t } = useI18n()

const stats = ref({
  enrollments: 0,
  completed: 0,
  hours: 0,
  score: 0
})

const recentActivity = computed(() => [
  {
    id: 1,
    message: t('dashboard.completed_mathematics_lesson'),
    time: t('dashboard.hours_ago_count', { count: 2 })
  },
  {
    id: 2,
    message: t('dashboard.started_physics_chapter'),
    time: t('dashboard.day_ago_count', { count: 1 })
  },
  {
    id: 3,
    message: t('dashboard.achieved_chemistry_quiz'),
    time: t('dashboard.days_ago_count', { count: 2 })
  }
])

const loading = ref(true)

const loadStats = async () => {
  loading.value = true
  try {
    const response = await dashboardAPI.getStudentStats()
    // Handle paginated response structure
    const statsData = response.data?.data?.data || response.data?.data || response.data
    stats.value = statsData || {}
  } catch (error: any) {
    console.error('Error loading stats:', error)
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  await loadStats()
})
</script> 