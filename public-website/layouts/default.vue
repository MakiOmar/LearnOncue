<template>
  <div class="site-shell min-h-screen bg-slate-50 text-slate-900" :style="shellStyle">
    <header :class="headerShellClass">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="relative flex items-center justify-center lg:justify-between gap-4" :style="{ height: 'var(--site-header-h)' }" dir="ltr">
          <NuxtLink :to="localePath('/')" class="flex items-center gap-2.5 min-w-0 max-w-[60%] lg:max-w-none lg:shrink-0" :class="headerOnDark ? 'text-white' : ''">
            <SiteLogo
              :settings="settings"
              :alt="brandName"
              :surface="headerOnDark ? 'dark' : 'light'"
              :tile-background="settings.primary_color || '#1E1B4B'"
            />
            <div v-if="showBrandTextBesideLogo" class="min-w-0" :dir="contentDir">
              <div class="font-extrabold text-lg truncate" :class="headerOnDark ? 'text-white' : ''" :style="headerOnDark ? undefined : { color: settings.primary_color || '#1E1B4B' }">{{ brandName }}</div>
              <div v-if="displayTagline" class="text-xs truncate hidden sm:block" :class="headerOnDark ? 'text-white/70' : 'text-slate-500'">{{ displayTagline }}</div>
            </div>
          </NuxtLink>

          <nav class="hidden lg:flex items-center gap-4 xl:gap-7 text-sm xl:text-[15px] font-semibold whitespace-nowrap" :dir="contentDir">
            <ChromeNavLinks
              :items="primaryNav.length ? primaryNav : fallbackNav"
              :link-class="headerOnDark ? 'relative py-1 text-white/90 hover:text-gold transition' : 'relative py-1 text-navy/90 hover:text-olive transition'"
              :active-class="(headerOnDark ? '!text-white ' : '!text-navy ') + `after:content-[''] after:absolute after:bottom-0 after:inset-x-0 after:h-0.5 after:bg-olive after:rounded-full`"
            />
          </nav>

          <div class="contents lg:flex items-center gap-3">
            <div class="hidden lg:block" :dir="contentDir">
              <LanguageSwitcher />
            </div>
            <button
              type="button"
              class="hidden lg:flex w-10 h-10 rounded-full items-center justify-center transition"
              :class="headerOnDark ? 'bg-white/10 hover:bg-white/20 text-white' : 'bg-navy/10 hover:bg-navy/20 text-navy'"
              :aria-label="$t('common.search')"
              :aria-expanded="showSearch"
              aria-controls="site-search"
              @click="toggleSearch"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </button>
            <NuxtLink
              v-if="!isAuthenticated"
              :to="localePath('/login')"
              class="hidden lg:inline-flex items-center gap-2 bg-olive hover:bg-olive-hover text-white font-bold text-sm px-5 py-2.5 rounded-full shadow-sm transition transform hover:-translate-y-0.5 active:translate-y-0 whitespace-nowrap"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
              <span>{{ $t('auth.login') }}</span>
            </NuxtLink>
            <div v-else class="relative hidden lg:block" :dir="contentDir">
              <button type="button" class="flex items-center gap-2 px-2 py-1 rounded-xl" :class="headerOnDark ? 'hover:bg-white/10' : 'hover:bg-slate-100'" :aria-expanded="showUserMenu" @click="showUserMenu = !showUserMenu">
                <span class="h-8 w-8 rounded-full text-white text-sm font-medium flex items-center justify-center" :style="{ background: settings.accent_color || '#0D9488' }">
                  {{ user?.name?.charAt(0)?.toUpperCase() || 'U' }}
                </span>
                <span class="text-sm font-medium max-w-[8rem] truncate">{{ user?.name }}</span>
              </button>
              <div v-show="showUserMenu" class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg py-1 z-50 border border-slate-100">
                <NuxtLink :to="localePath('/profile')" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">{{ $t('navigation.profile') }}</NuxtLink>
                <NuxtLink v-if="isStudent" :to="localePath('/student')" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">{{ $t('navigation.student_panel') }}</NuxtLink>
                <NuxtLink v-if="isStudent" :to="localePath('/payment-requests')" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">{{ $t('payments.requests_title') }}</NuxtLink>
                <NuxtLink v-if="isStudent" :to="localePath('/purchases')" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">{{ $t('payments.purchases_title') }}</NuxtLink>
                <a v-if="isTeacher || isAdmin" href="/dashboard" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">{{ isAdmin ? $t('navigation.admin_panel') : $t('navigation.teacher_panel') }}</a>
                <hr class="my-1">
                <button @click="handleLogout" class="block w-full text-start px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">{{ $t('auth.logout') }}</button>
              </div>
            </div>
            <button
              type="button"
              class="lg:hidden absolute left-0 w-10 h-10 rounded-xl flex items-center justify-center"
              :aria-label="$t('navigation.menu')"
              :aria-expanded="showMobileMenu"
              @click="showMobileMenu = !showMobileMenu"
            >
              <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
              </svg>
            </button>
          </div>
        </div>

        <form v-if="showSearch" id="site-search" class="hidden lg:block pb-4" role="search" @submit.prevent="goSearch" @keydown.esc="showSearch = false">
          <div class="relative max-w-xl mx-auto">
            <input
              ref="searchInput"
              v-model="search"
              type="text"
              class="w-full border-0 bg-white text-navy placeholder-slate-400 rounded-full py-2.5 ps-5 pe-12 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-gold shadow-inner"
              :placeholder="$t('navigation.search_placeholder')"
              :aria-label="$t('common.search')"
            />
            <button type="submit" class="absolute end-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-olive hover:bg-olive-hover text-white flex items-center justify-center transition" :aria-label="$t('common.search')">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </button>
          </div>
        </form>
      </div>

      <div v-show="showMobileMenu" class="lg:hidden bg-navy-dark text-white border-t border-white/10 px-4 py-4 space-y-2 max-h-[calc(100vh-var(--site-header-h))] overflow-y-auto">
        <div v-if="isMultilingual" class="flex justify-end"><LanguageSwitcher /></div>
        <form role="search" @submit.prevent="goSearch">
          <input v-model="search" type="search" class="w-full border-0 bg-white text-navy rounded-full py-2.5 px-5 text-sm font-semibold focus:ring-2 focus:ring-gold" :placeholder="$t('navigation.search_placeholder')" :aria-label="$t('common.search')" />
        </form>
        <ChromeNavLinks
          :items="drawerNav"
          mobile
          :link-class="drawerLinkClass"
          active-class="bg-white/10 !font-bold !text-white"
          @navigate="showMobileMenu = false"
        />
        <template v-if="!isAuthenticated">
          <NuxtLink :to="localePath('/register')" :class="drawerLinkClass" @click="showMobileMenu = false">{{ $t('auth.register') }}</NuxtLink>
          <NuxtLink :to="localePath('/login')" class="w-full inline-flex items-center justify-center gap-2 bg-olive hover:bg-olive-hover text-white font-bold text-sm px-5 py-3 rounded-full transition" @click="showMobileMenu = false">{{ $t('auth.login') }}</NuxtLink>
        </template>
        <template v-else>
          <NuxtLink :to="localePath('/profile')" :class="drawerLinkClass" @click="showMobileMenu = false">{{ $t('navigation.profile') }}</NuxtLink>
          <NuxtLink v-if="isStudent" :to="localePath('/student')" :class="drawerLinkClass" @click="showMobileMenu = false">{{ $t('navigation.student_panel') }}</NuxtLink>
          <NuxtLink v-if="isStudent" :to="localePath('/payment-requests')" :class="drawerLinkClass" @click="showMobileMenu = false">{{ $t('payments.requests_title') }}</NuxtLink>
          <NuxtLink v-if="isStudent" :to="localePath('/purchases')" :class="drawerLinkClass" @click="showMobileMenu = false">{{ $t('payments.purchases_title') }}</NuxtLink>
          <a v-if="isTeacher || isAdmin" href="/dashboard" :class="drawerLinkClass">{{ isAdmin ? $t('navigation.admin_panel') : $t('navigation.teacher_panel') }}</a>
          <button type="button" :class="drawerLinkClass" class="w-full text-start" @click="handleLogout">{{ $t('auth.logout') }}</button>
        </template>
      </div>
    </header>

    <main>
      <slot />
    </main>

    <footer class="bg-navy text-slate-200">
      <div class="max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
          <div class="md:col-span-2">
            <div class="text-xl font-extrabold text-white mb-3">{{ brandName }}</div>
            <p class="text-slate-300 mb-4">{{ chrome.footer?.footer_line || footerText }}</p>
            <p v-if="settings.contact_phone" class="text-slate-300">{{ settings.contact_phone }}</p>
            <NuxtLink :to="localePath('/contact')" class="inline-block mt-3 text-gold hover:text-gold-light">{{ $t('cta.contact_us') }}</NuxtLink>
          </div>
          <div>
            <h3 class="text-lg font-semibold mb-4 text-white">{{ $t('footer.stages') }}</h3>
            <ul class="space-y-2">
              <li v-for="stage in stages" :key="stage.id">
                <NuxtLink :to="{ path: localePath('/courses'), query: { educational_stage_id: stage.id } }" class="text-slate-300 hover:text-white">
                  {{ stage.name }}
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
              <li v-for="item in legalLinks" :key="item.id">
                <NuxtLink :to="localePath(item.href)" class="text-slate-300 hover:text-white">{{ item.label }}</NuxtLink>
              </li>
              <template v-if="!legalLinks.length">
                <li><NuxtLink :to="localePath('/courses')" class="text-slate-300 hover:text-white">{{ $t('navigation.courses') }}</NuxtLink></li>
                <li><NuxtLink :to="localePath('/teachers')" class="text-slate-300 hover:text-white">{{ $t('navigation.teachers') }}</NuxtLink></li>
                <li><NuxtLink :to="localePath('/privacy')" class="text-slate-300 hover:text-white">{{ $t('footer.privacy_policy') }}</NuxtLink></li>
                <li><NuxtLink :to="localePath('/terms')" class="text-slate-300 hover:text-white">{{ $t('footer.terms_of_service') }}</NuxtLink></li>
              </template>
            </ul>
            <div class="flex gap-3 mt-4">
              <a
                v-for="item in socialLinks"
                :key="item.id"
                :href="item.href"
                class="text-slate-300 hover:text-white"
                rel="noopener noreferrer"
                target="_blank"
              >{{ socialLinkLabel(item) }}</a>
            </div>
          </div>
        </div>
        <div class="border-t border-white/15 mt-8 pt-8 text-center text-slate-400">
          &copy; {{ new Date().getFullYear() }} {{ brandName }}. {{ $t('footer.all_rights_reserved') }}
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup lang="ts">
import { logoHeights, shouldShowSiteNameBesideLogo } from '~/lib/siteLogo'
import type { ChromeMenuItem } from '~/composables/useSiteChrome'

const { user, isAuthenticated, isAdmin, isTeacher, isStudent, logout } = useAuth()
const { settings, brandName, tagline, footerText, applyColors } = useSiteSettings()
const { chrome, primaryNav, mobileNav, legalLinks, socialLinks, headerTagline, load: loadChrome } = useSiteChrome()
const { localePath } = useLocalizedRoute()
const { t } = useLocale()
const { locale } = useContentLocale()
const { isMultilingual } = useActiveSiteLanguages()
const contentDir = computed(() => ((locale.value || 'ar') === 'ar' ? 'rtl' : 'ltr'))

const displayTagline = computed(() => headerTagline.value || tagline.value)

const showBrandTextBesideLogo = computed(() => shouldShowSiteNameBesideLogo(settings.value))

const headerOnDark = computed(() => {
  const style = chrome.value.header?.style || {}
  return style.transparent !== true
})

const headerSticky = computed(() => chrome.value.header?.style?.sticky !== false)

const headerShellClass = computed(() => [
  headerOnDark.value ? 'bg-navy text-white shadow-md' : 'bg-white/95 backdrop-blur shadow-[inset_0_-1px_0_#f1f5f9] text-navy',
  headerSticky.value ? 'sticky top-0 z-50' : 'relative z-50',
])

const shellStyle = computed(() => {
  const heights = logoHeights(settings.value)
  const mobile = Math.max(72, heights.mobile + 16)
  const desktop = Math.max(72, heights.desktop + 16)
  return {
    '--site-header-mobile': `${mobile}px`,
    '--site-header-desktop': `${desktop}px`,
    '--site-header-offset': headerSticky.value ? 'var(--site-header-h)' : '0px',
  }
})

const socialLinkLabel = (item: { provider?: string | null; label: string }) => {
  const key = item.provider
  if (key === 'facebook') return t('footer.facebook')
  if (key === 'x') return t('footer.x')
  if (key === 'youtube') return t('footer.youtube')
  if (key === 'instagram') return t('footer.instagram')
  return item.label
}

const showMobileMenu = ref(false)
const showUserMenu = ref(false)
const search = ref('')
const showSearch = ref(false)
const searchInput = ref<HTMLInputElement | null>(null)
const stages = ref<any[]>([])

const drawerLinkClass = 'block px-4 py-2.5 rounded-xl hover:bg-white/5 font-semibold text-white/90'

const fallbackNav = computed<ChromeMenuItem[]>(() =>
  ['courses', 'teachers', 'contact'].map((key, index) => ({
    id: -(index + 1),
    label: t(`navigation.${key}`),
    href: `/${key}`,
    target_type: 'page',
  })),
)

const drawerNav = computed(() => (mobileNav.value.length ? mobileNav.value : fallbackNav.value))

const toggleSearch = async () => {
  showSearch.value = !showSearch.value
  if (showSearch.value) {
    await nextTick()
    searchInput.value?.focus()
  }
}

const goSearch = async () => {
  showMobileMenu.value = false
  showSearch.value = false
  await navigateTo({
    path: localePath('/courses'),
    query: search.value ? { search: search.value } : {},
  })
}

const handleLogout = async () => {
  await logout()
  showUserMenu.value = false
  showMobileMenu.value = false
}

onMounted(async () => {
  applyColors()
  await loadChrome()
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

await loadChrome()
</script>
