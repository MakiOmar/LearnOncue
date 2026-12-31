<template>
  <div class="min-h-screen bg-secondary-50">
    <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
      <div class="px-4 py-6 sm:px-0">
        <div class="text-center">
          <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600 mx-auto mb-4"></div>
          <h1 class="text-3xl font-bold text-secondary-900">{{ $t('dashboard.redirecting') }}</h1>
          <p class="mt-2 text-secondary-600">{{ $t('dashboard.taking_you_to_dashboard') }}</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'
import { onMounted } from 'vue'

const authStore = useAuthStore()
const router = useRouter()

onMounted(() => {
  // Small delay to ensure auth store is fully loaded
  setTimeout(() => {
    // Redirect based on user role
    if (authStore.isAdmin) {
      router.replace('/admin/dashboard')
    } else if (authStore.isTeacher) {
      router.replace('/teacher/dashboard')
    } else if (authStore.isStudent) {
      router.replace('/student/dashboard')
    } else {
      // If no role, logout and redirect to login
      authStore.logout()
      router.replace('/login')
    }
  }, 100)
})
</script>
