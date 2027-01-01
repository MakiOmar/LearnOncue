<template>
  <div class="min-h-screen bg-slate-50">
    <nav
      class="sticky top-0 z-50"
      :style="{ background: brand.primary_color || 'var(--brand-primary)', color: headerForeground }"
    >
      <div class="px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
          <div class="flex items-center gap-3">
            <SiteLogo :settings="brand" :alt="brandName" :surface="headerLogoSurface" :tile-background="tileColor" />
            <span v-if="showBrandNameInHeader" class="text-xl font-extrabold">{{ brandName }}</span>
            <span class="px-2 py-1 text-xs bg-white/15 rounded-full font-medium">{{ $t('roles.teacher') }}</span>
          </div>
          <div class="flex items-center gap-4">
            <ContentLocaleSwitcher inverse />
            <LanguageSwitcher inverse />
            <span class="text-sm font-medium">{{ authStore.user?.name || $t('roles.teacher') }}</span>
            <button @click="logout" class="text-sm border border-white/30 rounded-xl px-3 py-2">
              {{ $t('auth.logout') }}
            </button>
          </div>
        </div>
      </div>
    </nav>

    <div class="flex">
      <aside
        class="w-64 min-h-screen"
        :style="{ background: brand.primary_color || 'var(--brand-primary)', color: headerForeground }"
      >
        <nav class="mt-5 px-3 space-y-1">
          <router-link
            v-if="authStore.user?.approval_status === 'pending'"
            to="/teacher/pending"
            class="block rounded-xl px-3 py-2 text-sm"
            :class="$route.name === 'teacher-pending' ? 'bg-white/15' : 'hover:bg-white/10'"
          >
            بانتظار الموافقة
          </router-link>
          <template v-else>
            <router-link to="/teacher/dashboard" class="block rounded-xl px-3 py-2 text-sm" :class="$route.name === 'teacher-dashboard' ? 'bg-white/15' : 'hover:bg-white/10'">
              {{ $t('navigation.dashboard') }}
            </router-link>
            <router-link to="/teacher/courses" class="block rounded-xl px-3 py-2 text-sm" :class="$route.path.startsWith('/teacher/courses') ? 'bg-white/15' : 'hover:bg-white/10'">
              {{ $t('navigation.courses_management') }}
            </router-link>
            <router-link to="/teacher/media" class="block rounded-xl px-3 py-2 text-sm" :class="$route.name === 'teacher-media' ? 'bg-white/15' : 'hover:bg-white/10'">
              {{ $t('navigation.media_library') }}
            </router-link>
            <router-link to="/teacher/students" class="block rounded-xl px-3 py-2 text-sm" :class="$route.name === 'teacher-students' ? 'bg-white/15' : 'hover:bg-white/10'">
              {{ $t('navigation.my_students') }}
            </router-link>
            <router-link to="/teacher/payment-requests" class="block rounded-xl px-3 py-2 text-sm" :class="$route.name === 'teacher-payment-requests' ? 'bg-white/15' : 'hover:bg-white/10'">
              طلبات الدفع
            </router-link>
            <router-link to="/teacher/essay-grading" class="block rounded-xl px-3 py-2 text-sm" :class="$route.name === 'teacher-essay-grading' ? 'bg-white/15' : 'hover:bg-white/10'">
              {{ $t('navigation.essay_grading') }}
            </router-link>
            <router-link to="/teacher/subjects" class="block rounded-xl px-3 py-2 text-sm" :class="$route.name === 'teacher-subjects' ? 'bg-white/15' : 'hover:bg-white/10'">
              {{ $t('navigation.my_subjects') }}
            </router-link>
            <router-link to="/teacher/content" class="block rounded-xl px-3 py-2 text-sm" :class="$route.name === 'teacher-content' ? 'bg-white/15' : 'hover:bg-white/10'">
              {{ $t('navigation.my_content') }}
            </router-link>
          </template>
        </nav>
      </aside>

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
import { computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'
import LanguageSwitcher from '@/components/LanguageSwitcher.vue'
import ContentLocaleSwitcher from '@/components/ContentLocaleSwitcher.vue'
import { useSiteBrand } from '@/composables/useSiteBrand'
import SiteLogo from '@/components/SiteLogo.vue'
import { logoSurfaceFromHeaderForeground, shouldShowSiteNameBesideLogo } from '@/lib/siteLogo'

const authStore = useAuthStore()
const router = useRouter()
const { brand, brandName, tileColor, headerForeground, load } = useSiteBrand()
const showBrandNameInHeader = computed(() => shouldShowSiteNameBesideLogo(brand.value))
const headerLogoSurface = computed(() => logoSurfaceFromHeaderForeground(headerForeground.value))

const logout = async () => {
  await authStore.logout()
  router.push('/login')
}

onMounted(() => {
  load()
})
</script>
