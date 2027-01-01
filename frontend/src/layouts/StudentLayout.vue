<template>
  <div class="min-h-screen bg-secondary-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b border-secondary-200 sticky top-0 z-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
          <!-- Logo and Brand -->
          <div class="flex items-center">
            <div class="flex-shrink-0 flex items-center">
              <SiteLogo
                :settings="brand"
                :alt="brandName"
                surface="light"
                :tile-background="tileColor"
                tile-class="shrink-0 flex items-center justify-center rounded-lg text-sm font-bold text-white"
              />
              <span
                v-if="showBrandNameInHeader"
                :class="{ 'mr-3 ml-0': isRTL, 'ml-3': !isRTL }"
                class="text-xl font-bold text-secondary-900"
              >{{ brandName }}</span>
              <span :class="{ 'mr-2 ml-0': isRTL, 'ml-2': !isRTL }" class="px-2 py-1 text-xs bg-blue-100 text-blue-800 rounded-full font-medium">{{ $t('roles.student') }}</span>
            </div>
          </div>

          <!-- User Menu -->
          <div class="flex items-center space-x-6" :class="{ 'space-x-reverse': isRTL }">
            <ContentLocaleSwitcher />
            <LanguageSwitcher />
            <span class="text-sm text-secondary-700 font-medium">{{ authStore.user?.name || $t('roles.student') }}</span>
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
            to="/student/dashboard"
            class="sidebar-link group mb-1"
            :class="[
              $route.name === 'student-dashboard'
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
            to="/student/subjects"
            class="sidebar-link group mb-1"
            :class="[
              $route.name === 'student-subjects'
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
            to="/student/courses"
            class="sidebar-link group mb-1"
            :class="[
              $route.name === 'student-courses' || $route.name === 'student-course-details'
                ? 'sidebar-link-active'
                : 'sidebar-link-inactive'
            ]"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
            </svg>
            {{ $t('navigation.my_courses') }}
          </router-link>

          <router-link
            to="/student/content"
            class="sidebar-link group mb-1"
            :class="[
              $route.name === 'student-content'
                ? 'sidebar-link-active'
                : 'sidebar-link-inactive'
            ]"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            {{ $t('navigation.learning_content') }}
          </router-link>

          <router-link
            to="/student/progress"
            class="sidebar-link group mb-1"
            :class="[
              $route.name === 'student-progress'
                ? 'sidebar-link-active'
                : 'sidebar-link-inactive'
            ]"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
            </svg>
            {{ $t('navigation.my_progress') }}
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
import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useLanguage } from '@/composables/useLanguage'
import { useSiteBrand } from '@/composables/useSiteBrand'
import SiteLogo from '@/components/SiteLogo.vue'
import { shouldShowSiteNameBesideLogo } from '@/lib/siteLogo'
import LanguageSwitcher from '@/components/LanguageSwitcher.vue'
import ContentLocaleSwitcher from '@/components/ContentLocaleSwitcher.vue'

const { brand, brandName, tileColor } = useSiteBrand()
const showBrandNameInHeader = computed(() => shouldShowSiteNameBesideLogo(brand.value))

const authStore = useAuthStore()
const router = useRouter()
const { t } = useI18n()
const { isRTL } = useLanguage()

const logout = async () => {
  await authStore.logout()
  router.push('/login')
}
</script> 