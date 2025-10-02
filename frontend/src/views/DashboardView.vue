<template>
  <div class="min-h-screen bg-secondary-50">
    <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
      <div class="px-4 py-6 sm:px-0">
        <h1 class="text-3xl font-bold text-secondary-900">Dashboard</h1>
        <p class="mt-2 text-secondary-600">Welcome to LearnOnCue!</p>
        <button @click="logout" class="btn-primary mt-4">
          Logout
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'

const authStore = useAuthStore()
const router = useRouter()

const logout = async () => {
  await authStore.logout()
  router.push('/login')
}
</script> 