<template>
  <div class="min-h-screen bg-slate-50">
    <a
      href="#admin-main-content"
      class="sr-only focus:not-sr-only focus:absolute focus:z-[60] focus:top-2 focus:start-2 focus:px-4 focus:py-2 focus:rounded-lg focus:bg-white focus:text-slate-900 focus:ring-2 focus:ring-offset-2 focus:ring-teal-500"
    >
      {{ $t('navigation.skip_to_content') }}
    </a>
    <div id="admin-live-region" class="sr-only" aria-live="polite" aria-atomic="true" />
    <nav class="sticky top-0 z-50 text-white" :style="{ background: brand.primary_color || '#1E1B4B' }">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
          <div class="flex items-center gap-3 min-w-0">
            <button
              type="button"
              class="lg:hidden inline-flex items-center justify-center h-10 w-10 rounded-xl border border-white/30"
              :aria-label="$t('navigation.open_menu')"
              :aria-expanded="sidebarOpen"
              @click="sidebarOpen = true"
            >
              <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
              </svg>
            </button>
            <img v-if="brand.logo_url" :src="brand.logo_url" :alt="brandName" class="h-9 w-9 rounded-xl object-cover" />
            <div v-else class="h-9 w-9 rounded-xl flex items-center justify-center font-bold" :style="{ background: brand.accent_color || '#0D9488' }">
              {{ brandName.charAt(0) }}
            </div>
            <span class="text-xl font-extrabold truncate">{{ brandName }}</span>
            <span class="hidden sm:inline px-2 py-1 text-xs bg-white/15 rounded-full font-medium">{{ $t('roles.admin') }}</span>
          </div>

          <div class="flex items-center gap-4">
            <LanguageSwitcher />
            <span class="hidden sm:inline text-sm font-medium">{{ authStore.user?.name || $t('roles.admin') }}</span>
            <button type="button" @click="logout" class="text-sm border border-white/30 rounded-xl px-3 py-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/80 focus-visible:ring-offset-2 focus-visible:ring-offset-transparent">
              {{ $t('auth.logout') }}
            </button>
          </div>
        </div>
      </div>
    </nav>

    <div
      v-if="sidebarOpen"
      class="fixed inset-0 z-40 bg-black/40 lg:hidden"
      @click="sidebarOpen = false"
    />

    <div class="flex">
      <div class="flex-1 min-w-0 order-2 lg:order-2">
        <main id="admin-main-content" tabindex="-1" class="py-8 outline-none">
          <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <router-view />
          </div>
        </main>
      </div>

      <aside
        class="order-1 lg:order-1 w-64 shrink-0 bg-white shadow-sm h-[calc(100vh-4rem)] overflow-y-auto transition-transform duration-200 start-0 max-lg:fixed max-lg:top-16 max-lg:z-50 lg:sticky lg:top-16 lg:translate-x-0 lg:rtl:translate-x-0"
        :class="sidebarOpen ? 'max-lg:translate-x-0' : 'max-lg:-translate-x-full max-lg:rtl:translate-x-full'"
      >
        <div class="flex items-center justify-between px-3 pt-4 lg:hidden">
          <span class="text-sm font-medium text-secondary-700">{{ $t('navigation.dashboard') }}</span>
          <button
            type="button"
            class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-secondary-600"
            :aria-label="$t('navigation.close_menu')"
            @click="sidebarOpen = false"
          >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
        <nav class="mt-4 lg:mt-6 px-3 pb-8">
          <router-link
            to="/admin/dashboard"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-dashboard' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z"></path>
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5a2 2 0 012-2h4a2 2 0 012 2v6H8V5z"></path>
            </svg>
            {{ $t('navigation.dashboard') }}
          </router-link>

          <router-link
            to="/admin/users"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-users' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
            </svg>
            {{ $t('navigation.users') }}
          </router-link>

          <router-link
            to="/admin/school-types"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-school-types' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
            </svg>
            {{ $t('navigation.school_types') }}
          </router-link>

          <router-link
            to="/admin/educational-stages"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-educational-stages' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
            </svg>
            {{ $t('navigation.educational_stages') }}
          </router-link>

          <router-link
            to="/admin/educational-paths"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-educational-paths' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path>
            </svg>
            {{ $t('navigation.educational_paths') }}
          </router-link>

          <router-link
            to="/admin/levels"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-levels' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
            </svg>
            {{ $t('navigation.levels_management') }}
          </router-link>

          <router-link
            to="/admin/subjects"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-subjects' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
            </svg>
            {{ $t('navigation.subjects') }}
          </router-link>

          <router-link
            to="/admin/courses"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-courses' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
            </svg>
            {{ $t('navigation.courses_management') }}
          </router-link>

          <router-link
            to="/admin/currencies"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-currencies' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
            </svg>
            {{ $t('navigation.currencies_management') }}
          </router-link>

          <router-link
            to="/admin/media"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-media' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
            </svg>
            {{ $t('navigation.media_library') }}
          </router-link>
          <router-link
            to="/admin/teachers"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-teachers' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            {{ $t('navigation.teacher_approvals') }}
          </router-link>
          <router-link
            to="/admin/payment-requests"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-payment-requests' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            {{ $t('navigation.payment_requests') }}
          </router-link>
          <router-link
            to="/admin/essay-grading"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-essay-grading' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            {{ $t('navigation.essay_grading') }}
          </router-link>
          <router-link
            to="/admin/settings"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-settings' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
            </svg>
            {{ $t('navigation.site_settings') }}
          </router-link>

          <router-link
            to="/admin/language-settings"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-language-settings' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"></path>
            </svg>
            {{ $t('navigation.language_settings') }}
          </router-link>

          <router-link
            to="/admin/content"
            class="sidebar-link group mb-1"
            :class="[$route.name === 'admin-content' ? 'sidebar-link-active' : 'sidebar-link-inactive']"
          >
            <svg class="h-5 w-5" :class="{ 'ml-3 mr-0': isRTL, 'mr-3': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            {{ $t('navigation.content') }}
          </router-link>
        </nav>
      </aside>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useRoute, useRouter } from 'vue-router'
import { useLanguage } from '@/composables/useLanguage'
import LanguageSwitcher from '@/components/LanguageSwitcher.vue'
import { useSiteBrand } from '@/composables/useSiteBrand'

const authStore = useAuthStore()
const router = useRouter()
const route = useRoute()
const { isRTL } = useLanguage()
const { brand, brandName, load } = useSiteBrand()
const sidebarOpen = ref(false)

watch(() => route.fullPath, () => {
  sidebarOpen.value = false
})

const logout = async () => {
  await authStore.logout()
  router.push('/login')
}

onMounted(() => {
  load()
})
</script>

<style scoped>
:deep(main .card),
:deep(main .bg-white.rounded-lg.shadow-sm),
:deep(main .bg-white.rounded-lg.border) {
  max-width: 100%;
  overflow-x: auto;
}
</style>
