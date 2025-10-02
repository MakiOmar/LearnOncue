<template>
  <div class="min-h-screen bg-secondary-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b border-secondary-200 sticky top-0 z-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
          <!-- Logo and Brand -->
          <div class="flex items-center">
            <div class="flex-shrink-0 flex items-center">
              <div class="h-8 w-8 bg-primary-600 rounded-lg flex items-center justify-center">
                <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                </svg>
              </div>
              <span :class="{ 'mr-3 ml-0': isRTL, 'ml-3': !isRTL }" class="text-xl font-bold text-secondary-900">LearnOnCue</span>
              <span :class="{ 'mr-2 ml-0': isRTL, 'ml-2': !isRTL }" class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full font-medium">{{ $t('roles.teacher') }}</span>
            </div>
          </div>

          <!-- User Menu -->
          <div class="flex items-center space-x-6" :class="{ 'space-x-reverse': isRTL }">
            <LanguageSwitcher />
            <span class="text-sm text-secondary-700 font-medium">{{ authStore.user?.name || $t('roles.teacher') }}</span>
            <button
              @click="logout"
              class="btn-outline text-sm"
            >
              {{ $t('auth.logout') }}
            </button>
          </div>
        </div>
      </div>
    </nav>

    <!-- Sidebar and Main Content -->
    <div class="flex">
      <!-- Sidebar -->
      <div class="w-64 bg-white shadow-sm min-h-screen">
        <nav class="mt-5 px-2">
          <router-link
            to="/teacher/dashboard"
            class="sidebar-link group mb-1"
            :class="[
              $route.name === 'teacher-dashboard'
                ? 'sidebar-link-active'
                : 'sidebar-link-inactive'
            ]"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z"></path>
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5a2 2 0 012-2h4a2 2 0 012 2v6H8V5z"></path>
            </svg>
            {{ $t('navigation.dashboard') }}
          </router-link>

          <router-link
            to="/teacher/subjects"
            class="sidebar-link group mb-1"
            :class="[
              $route.name === 'teacher-subjects'
                ? 'sidebar-link-active'
                : 'sidebar-link-inactive'
            ]"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
            </svg>
            {{ $t('navigation.my_subjects') }}
          </router-link>

          <router-link
            to="/teacher/content"
            class="sidebar-link group mb-1"
            :class="[
              $route.name === 'teacher-content'
                ? 'sidebar-link-active'
                : 'sidebar-link-inactive'
            ]"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            {{ $t('navigation.my_content') }}
          </router-link>

          <router-link
            to="/teacher/students"
            class="sidebar-link group mb-1"
            :class="[
              $route.name === 'teacher-students'
                ? 'sidebar-link-active'
                : 'sidebar-link-inactive'
            ]"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
            </svg>
            {{ $t('navigation.my_students') }}
          </router-link>
        </nav>
      </div>

      <!-- Main Content -->
      <div class="flex-1">
        <main class="py-6">
          <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <router-view />
          </div>
        </main>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useLanguage } from '@/composables/useLanguage'
import LanguageSwitcher from '@/components/LanguageSwitcher.vue'

const authStore = useAuthStore()
const router = useRouter()
const { t } = useI18n()
const { isRTL } = useLanguage()

const logout = async () => {
  await authStore.logout()
  router.push('/login')
}
</script> 