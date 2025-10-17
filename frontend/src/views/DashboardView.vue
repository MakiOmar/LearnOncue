<template>
  <div class="min-h-screen bg-secondary-50">
    <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
      <div class="px-4 py-6 sm:px-0">
        <div class="text-center">
          <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600 mx-auto mb-4"></div>
          <h1 class="text-3xl font-bold text-secondary-900">Redirecting...</h1>
          <p class="mt-2 text-secondary-600">Taking you to your dashboard</p>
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
  console.log('Dashboard redirect - User:', authStore.user)
  console.log('Dashboard redirect - Role:', authStore.user?.role)
  console.log('Dashboard redirect - isAdmin:', authStore.isAdmin)
  console.log('Dashboard redirect - isTeacher:', authStore.isTeacher)
  console.log('Dashboard redirect - isStudent:', authStore.isStudent)
  
  // Small delay to ensure auth store is fully loaded
  setTimeout(() => {
    console.log('After timeout - isAdmin:', authStore.isAdmin)
    
    // Redirect based on user role
    if (authStore.isAdmin) {
      console.log('Redirecting to admin dashboard')
      router.replace('/admin/dashboard')
    } else if (authStore.isTeacher) {
      console.log('Redirecting to teacher dashboard')
      router.replace('/teacher/dashboard')
    } else if (authStore.isStudent) {
      console.log('Redirecting to student dashboard')
      router.replace('/student/dashboard')
    } else {
      console.log('No valid role found, logging out')
      // If no role, logout and redirect to login
      authStore.logout()
      router.replace('/login')
    }
  }, 100)
})
</script> 