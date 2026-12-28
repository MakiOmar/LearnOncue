<template>
  <div class="min-h-screen bg-slate-50 text-slate-900">
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur border-b border-slate-100">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 gap-4">
          <NuxtLink :to="localePath('/')" class="flex items-center gap-3 min-w-0">
            <img
              v-if="settings.logo_url"
              :src="settings.logo_url"
              :alt="brandName"
              class="h-10 w-10 rounded-xl object-cover"
            />
            <div v-else class="h-10 w-10 rounded-xl flex items-center justify-center text-white font-bold" :style="{ background: settings.primary_color || '#1E1B4B' }">
              {{ brandName.charAt(0) }}
            </div>
            <div class="min-w-0">
              <div class="font-extrabold text-lg truncate" :style="{ color: settings.primary_color || '#1E1B4B' }">{{ brandName }}</div>
              <div v-if="tagline" class="text-xs text-slate-500 truncate hidden sm:block">{{ tagline }}</div>
            </div>
          </NuxtLink>

          <form class="hidden lg:flex flex-1 max-w-md" @submit.prevent="goSearch">
            <input
              v-model="search"
              type="search"
              class="form-input rounded-xl"
              :placeholder="$t('navigation.search_placeholder')"
            />
          </form>

          <nav class="hidden md:flex items-center gap-1">
            <NuxtLink :to="localePath('/courses')" class="px-3 py-2 text-sm font-medium text-slate-700 hover:text-slate-950">{{ $t('navigation.courses') }}</NuxtLink>
            <NuxtLink :to="localePath('/teachers')" class="px-3 py-2 text-sm font-medium text-slate-700 hover:text-slate-950">{{ $t('navigation.teachers') }}</NuxtLink>
            <NuxtLink :to="localePath('/contact')" class="px-3 py-2 text-sm font-medium text-slate-700 hover:text-slate-950">{{ $t('navigation.contact') }}</NuxtLink>
          </nav>

          <div class="flex items-center gap-2">
            <LanguageSwitcher />
            <div v-if="!isAuthenticated" class="hidden sm:flex items-center gap-2">
              <NuxtLink :to="localePath('/login')" class="px-3 py-2 text-sm font-medium text-slate-700">{{ $t('auth.login') }}</NuxtLink>
              <NuxtLink :to="localePath('/register')" class="btn-primary text-sm">{{ $t('auth.register') }}</NuxtLink>
            </div>
            <div v-else class="relative">
              <button @click="showUserMenu = !showUserMenu" class="flex items-center gap-2 px-2 py-1 rounded-xl hover:bg-slate-50">
                <span class="h-8 w-8 rounded-full text-white text-sm font-medium flex items-center justify-center" :style="{ background: settings.accent_color || '#0D9488' }">
                  {{ user?.name?.charAt(0)?.toUpperCase() || 'U' }}
                </span>
                <span class="hidden sm:inline text-sm font-medium">{{ user?.name }}</span>
              </button>
              <div v-show="showUserMenu" class="absolute left-0 mt-2 w-48 bg-white rounded-xl shadow-lg py-1 z-50 border border-slate-100">
                <NuxtLink :to="localePath('/profile')" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">{{ $t('navigation.profile') }}</NuxtLink>
                <NuxtLink v-if="isStudent" :to="localePath('/student')" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">{{ $t('navigation.student_panel') }}</NuxtLink>
                <a v-if="isTeacher || isAdmin" href="/dashboard" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">{{ isAdmin ? $t('navigation.admin_panel') : $t('navigation.teacher_panel') }}</a>
                <hr class="my-1">
                <button @click="handleLogout" class="block w-full text-start px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">{{ $t('auth.logout') }}</button>
              </div>
            </div>
            <button class="md:hidden p-2 rounded-lg text-slate-500" @click="showMobileMenu = !showMobileMenu" :aria-label="$t('navigation.menu')">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
              </svg>
            </button>
          </div>
        </div>
      </div>

      <div v-show="showMobileMenu" class="md:hidden border-t border-slate-100 bg-white px-4 py-3 space-y-2">
        <form @submit.prevent="goSearch">
          <input v-model="search" type="search" class="form-input" :placeholder="$t('navigation.search_placeholder')" />
        </form>
        <NuxtLink :to="localePath('/courses')" class="block py-2" @click="showMobileMenu = false">{{ $t('navigation.courses') }}</NuxtLink>
        <NuxtLink :to="localePath('/teachers')" class="block py-2" @click="showMobileMenu = false">{{ $t('navigation.teachers') }}</NuxtLink>
        <NuxtLink :to="localePath('/contact')" class="block py-2" @click="showMobileMenu = false">{{ $t('navigation.contact') }}</NuxtLink>
        <NuxtLink v-if="!isAuthenticated" :to="localePath('/login')" class="block py-2" @click="showMobileMenu = false">{{ $t('auth.login') }}</NuxtLink>
        <NuxtLink v-if="!isAuthenticated" :to="localePath('/register')" class="block py-2" @click="showMobileMenu = false">{{ $t('auth.register') }}</NuxtLink>
        <NuxtLink v-if="isStudent" :to="localePath('/student')" class="block py-2" @click="showMobileMenu = false">{{ $t('navigation.student_panel') }}</NuxtLink>
      </div>
    </header>

    <main>
      <slot />
    </main>

    <footer class="bg-slate-950 text-slate-200">
      <div class="max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
          <div class="md:col-span-2">
            <div class="text-xl font-extrabold text-white mb-3">{{ brandName }}</div>
            <p class="text-slate-300 mb-4">{{ footerText }}</p>
            <p v-if="settings.contact_phone" class="text-slate-300">{{ settings.contact_phone }}</p>
            <NuxtLink :to="localePath('/contact')" class="inline-block mt-3 text-teal-300 hover:text-teal-200">{{ $t('cta.contact_us') }}</NuxtLink>
          </div>
          <div>
            <h3 class="text-lg font-semibold mb-4 text-white">{{ $t('footer.stages') }}</h3>
            <ul class="space-y-2">
              <li v-for="stage in stages" :key="stage.id">
                <NuxtLink :to="{ path: localePath('/courses'), query: { educational_stage_id: stage.id } }" class="text-slate-300 hover:text-white">
                  {{ stage.name || stage.name_ar }}
                </NuxtLink>
              </li>
              <li v-if="stages.length === 0">
                <NuxtLink :to="localePath('/courses')" class="text-slate-300 hover:text-white">{{ $t('navigation.courses') }}</NuxtLink>
              </li>
            </ul>
          </div>
          <div>
            <h3 class="text-lg font-semibold mb-4 text-white">{{ $t('footer.quick_links') }}</h3>
            <ul class="space-y-2">
              <li><NuxtLink :to="localePath('/courses')" class="text-slate-300 hover:text-white">{{ $t('navigation.courses') }}</NuxtLink></li>
              <li><NuxtLink :to="localePath('/teachers')" class="text-slate-300 hover:text-white">{{ $t('navigation.teachers') }}</NuxtLink></li>
              <li><NuxtLink :to="localePath('/privacy')" class="text-slate-300 hover:text-white">{{ $t('footer.privacy_policy') }}</NuxtLink></li>
              <li><NuxtLink :to="localePath('/terms')" class="text-slate-300 hover:text-white">{{ $t('footer.terms_of_service') }}</NuxtLink></li>
            </ul>
            <div class="flex gap-3 mt-4">
              <a v-if="settings.social_facebook" :href="settings.social_facebook" class="text-slate-300 hover:text-white" rel="noopener noreferrer" target="_blank">{{ $t('footer.facebook') }}</a>
              <a v-if="settings.social_x" :href="settings.social_x" class="text-slate-300 hover:text-white" rel="noopener noreferrer" target="_blank">{{ $t('footer.x') }}</a>
              <a v-if="settings.social_youtube" :href="settings.social_youtube" class="text-slate-300 hover:text-white" rel="noopener noreferrer" target="_blank">{{ $t('footer.youtube') }}</a>
              <a v-if="settings.social_instagram" :href="settings.social_instagram" class="text-slate-300 hover:text-white" rel="noopener noreferrer" target="_blank">{{ $t('footer.instagram') }}</a>
            </div>
          </div>
        </div>
        <div class="border-t border-slate-800 mt-8 pt-8 text-center text-slate-400">
          &copy; {{ new Date().getFullYear() }} {{ brandName }}. {{ $t('footer.all_rights_reserved') }}
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup lang="ts">
const { user, isAuthenticated, isAdmin, isTeacher, isStudent, logout } = useAuth()
const { settings, brandName, tagline, footerText, applyColors } = useSiteSettings()
const { localePath } = useLocalizedRoute()

const showMobileMenu = ref(false)
const showUserMenu = ref(false)
const search = ref('')
const stages = ref<any[]>([])

const goSearch = async () => {
  showMobileMenu.value = false
  await navigateTo({
    path: localePath('/courses'),
    query: search.value ? { search: search.value } : {},
  })
}

const handleLogout = async () => {
  await logout()
  showUserMenu.value = false
}

onMounted(async () => {
  applyColors()
  try {
    const api = useApi()
    const response = await api.get('/educational-stages')
    stages.value = response.data?.data || []
  } catch {
    stages.value = []
  }
  document.addEventListener('click', (event) => {
    const target = event.target as HTMLElement
    if (!target.closest('.relative')) {
      showUserMenu.value = false
    }
  })
})
</script>
