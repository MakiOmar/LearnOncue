<template>
  <div>
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-secondary-900">{{ $t('dashboard.teacher_dashboard') }}</h1>
      <p class="mt-2 text-secondary-600">{{ $t('dashboard.welcome_back') }}, {{ authStore.user?.name }}!</p>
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
            <p class="text-sm font-medium text-secondary-600">{{ $t('dashboard.my_subjects_count') }}</p>
            <p class="text-2xl font-semibold text-secondary-900">{{ stats.subjects || 0 }}</p>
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
            <p class="text-sm font-medium text-secondary-600">{{ $t('dashboard.my_content_count') }}</p>
            <p class="text-2xl font-semibold text-secondary-900">{{ stats.content || 0 }}</p>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <div class="h-8 w-8 bg-blue-100 rounded-lg flex items-center justify-center">
              <svg class="h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
              </svg>
            </div>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-secondary-600">{{ $t('dashboard.my_students_count') }}</p>
            <p class="text-2xl font-semibold text-secondary-900">{{ stats.students || 0 }}</p>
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
            <p class="text-sm font-medium text-secondary-600">{{ $t('dashboard.total_views') }}</p>
            <p class="text-2xl font-semibold text-secondary-900">{{ stats.views || 0 }}</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="card">
        <h3 class="text-lg font-medium text-secondary-900 mb-4">{{ $t('dashboard.quick_actions') }}</h3>
        <div class="space-y-3">
          <router-link
            to="/teacher/subjects"
            class="flex items-center p-3 rounded-lg border border-secondary-200 hover:bg-secondary-50 transition-colors"
          >
            <svg class="h-5 w-5 text-primary-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
            </svg>
            <span class="text-secondary-700">{{ $t('dashboard.view_my_subjects') }}</span>
          </router-link>

          <router-link
            to="/teacher/content"
            class="flex items-center p-3 rounded-lg border border-secondary-200 hover:bg-secondary-50 transition-colors"
          >
            <svg class="h-5 w-5 text-primary-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            <span class="text-secondary-700">{{ $t('dashboard.manage_content') }}</span>
          </router-link>

          <router-link
            to="/teacher/students"
            class="flex items-center p-3 rounded-lg border border-secondary-200 hover:bg-secondary-50 transition-colors"
          >
            <svg class="h-5 w-5 text-primary-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
            </svg>
            <span class="text-secondary-700">{{ $t('dashboard.view_my_students') }}</span>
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
import { ref, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { dashboardAPI } from '@/services/api'

const authStore = useAuthStore()

const stats = ref({
  subjects: 0,
  content: 0,
  students: 0,
  views: 0
})

const recentActivity = ref([
  {
    id: 1,
    message: 'New content published: Mathematics Lesson 1',
    time: '2 hours ago'
  },
  {
    id: 2,
    message: 'Student Ahmed completed Lesson 1',
    time: '4 hours ago'
  },
  {
    id: 3,
    message: 'New student enrolled in your course',
    time: '1 day ago'
  }
])

const loading = ref(true)

const loadStats = async () => {
  loading.value = true
  try {
    const response = await dashboardAPI.getTeacherStats()
    // Handle paginated response structure
    const statsData = response.data?.data?.data || response.data?.data || response.data
    stats.value = statsData || {}
  } catch (error: any) {
    console.error('Error loading stats:', error)
    // showToast('Error loading dashboard stats', 'error')
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  await loadStats()
})
</script> 