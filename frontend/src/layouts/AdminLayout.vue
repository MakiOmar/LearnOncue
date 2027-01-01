<template>
  <div class="min-h-screen bg-slate-50" @keydown.esc="sidebarOpen = false">
    <a
      href="#admin-main-content"
      class="sr-only focus:not-sr-only focus:absolute focus:z-[60] focus:top-2 focus:start-2 focus:px-4 focus:py-2 focus:rounded-lg focus:bg-white focus:text-slate-900 focus:ring-2 focus:ring-offset-2 focus:ring-teal-500"
    >
      {{ $t('navigation.skip_to_content') }}
    </a>
    <header
      class="sticky top-0 z-50"
      :style="{ background: brand.primary_color || 'var(--brand-primary)', color: headerForeground }"
    >
      <div class="flex h-16 items-center justify-between gap-2 px-4 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-2 sm:gap-3">
          <button
            type="button"
            class="header-control w-10 lg:!hidden"
            :aria-label="$t('navigation.open_menu')"
            :aria-expanded="sidebarOpen"
            aria-controls="admin-sidebar"
            @click="sidebarOpen = true"
          >
            <Bars3Icon class="h-5 w-5" aria-hidden="true" />
          </button>
          <SiteLogo :settings="brand" :alt="brandName" :surface="headerLogoSurface" :tile-background="tileColor" />
          <span v-if="showBrandNameInHeader" class="truncate text-lg font-extrabold max-sm:sr-only sm:text-xl">{{ brandName }}</span>
          <span class="hidden shrink-0 rounded-full bg-white/15 px-2 py-1 text-xs font-medium sm:inline">{{ $t('roles.admin') }}</span>
        </div>

        <div class="flex shrink-0 items-center gap-2 sm:gap-3">
          <ContentLocaleSwitcher inverse />
          <LanguageSwitcher inverse />
          <span class="hidden max-w-40 truncate text-sm font-medium md:inline">{{ authStore.user?.name || $t('roles.admin') }}</span>
          <button type="button" class="header-control min-w-10 whitespace-nowrap px-2 sm:px-3" :aria-label="$t('auth.logout')" :title="$t('auth.logout')" @click="logout">
            <ArrowRightStartOnRectangleIcon class="h-5 w-5 rtl:-scale-x-100" aria-hidden="true" />
            <span class="hidden sm:inline">{{ $t('auth.logout') }}</span>
          </button>
        </div>
      </div>
    </header>

    <div v-if="sidebarOpen" class="fixed inset-0 z-40 bg-black/40 lg:hidden" @click="sidebarOpen = false" />

    <div class="flex">
      <div class="order-2 min-w-0 flex-1">
        <main id="admin-main-content" tabindex="-1" class="py-6 outline-none md:py-8">
          <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <router-view />
          </div>
        </main>
      </div>

      <aside
        id="admin-sidebar"
        class="order-1 start-0 h-[calc(100vh-4rem)] w-64 shrink-0 overflow-y-auto border-e border-slate-200 bg-white transition-transform duration-200 max-lg:fixed max-lg:top-16 max-lg:z-50 lg:sticky lg:top-16 lg:translate-x-0 lg:rtl:translate-x-0"
        :class="sidebarOpen ? 'max-lg:translate-x-0' : 'max-lg:invisible max-lg:-translate-x-full max-lg:rtl:translate-x-full'"
      >
        <div class="flex items-center justify-between px-4 pt-3 lg:hidden">
          <span class="truncate text-sm font-semibold text-slate-900">{{ brandName }}</span>
          <button type="button" class="btn-icon" :aria-label="$t('navigation.close_menu')" @click="sidebarOpen = false">
            <XMarkIcon class="h-5 w-5" aria-hidden="true" />
          </button>
        </div>
        <div class="relative mx-3 mt-2 lg:mt-4">
          <label for="admin-menu-filter" class="sr-only">{{ $t('navigation.filter_menu') }}</label>
          <MagnifyingGlassIcon class="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" aria-hidden="true" />
          <input id="admin-menu-filter" v-model="menuFilter" type="search" class="input-field !ps-9" :placeholder="$t('navigation.filter_menu')" />
        </div>
        <nav class="mt-3 space-y-2 px-3 pb-8" :aria-label="$t('navigation.main_menu')">
          <p v-if="!visibleGroups.length" class="px-3 py-2 text-sm text-slate-600">{{ $t('navigation.no_menu_results') }}</p>
          <div v-for="group in visibleGroups" :key="group.key">
            <button
              type="button"
              class="flex min-h-10 w-full items-center justify-between gap-2 rounded-lg px-3 text-xs font-semibold uppercase tracking-wide text-slate-600 hover:text-slate-900"
              :aria-expanded="isOpen(group.key)"
              :aria-controls="`nav-${group.key}`"
              @click="toggleGroup(group.key)"
            >
              <span>{{ $t(`navigation.group_${group.key}`) }}</span>
              <span class="flex items-center gap-2">
                <span v-if="!isOpen(group.key) && groupCount(group)" class="rounded-full bg-amber-100 px-2 text-xs font-semibold text-amber-900">{{ formatNumber(groupCount(group)) }}</span>
                <ChevronDownIcon class="h-4 w-4 transition-transform" :class="{ '-rotate-90 rtl:rotate-90': !isOpen(group.key) }" aria-hidden="true" />
              </span>
            </button>
            <ul v-show="isOpen(group.key)" :id="`nav-${group.key}`" class="space-y-0.5">
              <li v-for="item in group.items" :key="item.to">
                <router-link
                  :to="item.to"
                  class="sidebar-link"
                  :class="isActive(item.to) ? 'sidebar-link-active' : 'sidebar-link-inactive'"
                  :aria-current="isActive(item.to) ? 'page' : undefined"
                >
                  <component :is="item.icon" class="h-5 w-5 shrink-0" aria-hidden="true" />
                  <span class="min-w-0 flex-1 truncate">{{ $t(`navigation.${item.label}`) }}</span>
                  <span
                    v-if="badge(item)"
                    class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold tabular-nums text-amber-900"
                    :aria-label="$t('navigation.pending_count', { count: badge(item) })"
                  >{{ formatNumber(badge(item)) }}</span>
                </router-link>
              </li>
            </ul>
          </div>
        </nav>
      </aside>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch, type Component } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute, useRouter } from 'vue-router'
import {
  AcademicCapIcon, ArrowRightStartOnRectangleIcon, BanknotesIcon, Bars3Icon, BookOpenIcon, BuildingLibraryIcon, ChartBarIcon,
  ChevronDownIcon, ClipboardDocumentCheckIcon, Cog6ToothIcon, CreditCardIcon, DocumentTextIcon, HomeIcon, LanguageIcon,
  MagnifyingGlassIcon, MapIcon, PencilSquareIcon, PhotoIcon, RectangleStackIcon, UsersIcon, XMarkIcon,
} from '@heroicons/vue/24/outline'
import LanguageSwitcher from '@/components/LanguageSwitcher.vue'
import ContentLocaleSwitcher from '@/components/ContentLocaleSwitcher.vue'
import SiteLogo from '@/components/SiteLogo.vue'
import { logoSurfaceFromHeaderForeground, shouldShowSiteNameBesideLogo } from '@/lib/siteLogo'
import { useQueueCounts, type QueueCounts } from '@/composables/useQueueReview'
import { useSiteBrand } from '@/composables/useSiteBrand'
import { useAuthStore } from '@/stores/auth'
import { formatNumber } from '@/utils/format'

type NavItem = { to: string; label: string; icon: Component; count?: keyof QueueCounts }
type NavGroup = { key: string; items: NavItem[] }

const STORAGE_KEY = 'admin_sidebar_collapsed'

const groups: NavGroup[] = [
  { key: 'overview', items: [{ to: '/admin/dashboard', label: 'dashboard', icon: HomeIcon }] },
  {
    key: 'users',
    items: [
      { to: '/admin/users', label: 'users', icon: UsersIcon },
      { to: '/admin/teachers', label: 'teacher_approvals', icon: ClipboardDocumentCheckIcon, count: 'pending_teacher_approvals' },
    ],
  },
  {
    key: 'content',
    items: [
      { to: '/admin/courses', label: 'courses_management', icon: AcademicCapIcon },
      { to: '/admin/content', label: 'content', icon: DocumentTextIcon },
      { to: '/admin/subjects', label: 'subjects', icon: BookOpenIcon },
      { to: '/admin/educational-stages', label: 'educational_stages', icon: RectangleStackIcon },
      { to: '/admin/educational-paths', label: 'educational_paths', icon: MapIcon },
      { to: '/admin/levels', label: 'levels_management', icon: ChartBarIcon },
      { to: '/admin/school-types', label: 'school_types', icon: BuildingLibraryIcon },
      { to: '/admin/media', label: 'media_library', icon: PhotoIcon },
    ],
  },
  {
    key: 'operations',
    items: [
      { to: '/admin/payment-requests', label: 'payment_requests', icon: CreditCardIcon, count: 'pending_payment_requests' },
      { to: '/admin/essay-grading', label: 'essay_grading', icon: PencilSquareIcon, count: 'ungraded_essays' },
      { to: '/admin/currencies', label: 'currencies_management', icon: BanknotesIcon },
    ],
  },
  {
    key: 'settings',
    items: [
      { to: '/admin/settings', label: 'site_settings', icon: Cog6ToothIcon },
      { to: '/admin/homepage', label: 'homepage', icon: HomeIcon },
      { to: '/admin/menus', label: 'menus', icon: RectangleStackIcon },
      { to: '/admin/chrome/header', label: 'header_chrome', icon: Bars3Icon },
      { to: '/admin/chrome/footer', label: 'footer_chrome', icon: DocumentTextIcon },
      { to: '/admin/language-settings', label: 'language_settings', icon: LanguageIcon },
    ],
  },
]

const { t } = useI18n()
const authStore = useAuthStore()
const router = useRouter()
const route = useRoute()
const { brand, brandName, tileColor, headerForeground, load } = useSiteBrand()
const showBrandNameInHeader = computed(() => shouldShowSiteNameBesideLogo(brand.value))
const headerLogoSurface = computed(() => logoSurfaceFromHeaderForeground(headerForeground.value))
const { counts, refresh } = useQueueCounts()
const sidebarOpen = ref(false)
const menuFilter = ref('')

const readCollapsed = (): string[] => {
  try {
    const stored = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]')
    return Array.isArray(stored) ? stored : []
  } catch {
    return []
  }
}
const collapsed = ref<string[]>(readCollapsed())

const isOpen = (key: string) => !!menuFilter.value.trim() || !collapsed.value.includes(key)
const toggleGroup = (key: string) => {
  collapsed.value = collapsed.value.includes(key) ? collapsed.value.filter((item) => item !== key) : [...collapsed.value, key]
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(collapsed.value))
  } catch {
    // Storage can be unavailable in private browsing.
  }
}

const visibleGroups = computed(() => {
  const term = menuFilter.value.trim().toLowerCase()
  if (!term) return groups
  return groups
    .map((group) => ({ ...group, items: group.items.filter((item) => t(`navigation.${item.label}`).toLowerCase().includes(term)) }))
    .filter((group) => group.items.length)
})

const isActive = (to: string) => route.path === to || route.path.startsWith(`${to}/`)
const badge = (item: NavItem) => (item.count ? counts.value[item.count] || 0 : 0)
const groupCount = (group: NavGroup) => group.items.reduce((sum, item) => sum + badge(item), 0)

watch(() => route.path, () => {
  sidebarOpen.value = false
})

const logout = async () => {
  await authStore.logout()
  router.push('/login')
}

onMounted(() => {
  load()
  if (route.name !== 'admin-dashboard') refresh()
})
</script>

<style scoped>
.header-control {
  @apply inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-control border border-white/30 text-sm font-medium hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/80;
}

:deep(main .card),
:deep(main .bg-white.rounded-lg.shadow-sm),
:deep(main .bg-white.rounded-lg.border) {
  max-width: 100%;
  overflow-x: auto;
}
</style>
