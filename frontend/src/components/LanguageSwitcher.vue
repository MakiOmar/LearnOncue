<template>
  <div v-if="showSwitcher" ref="root" class="relative" @keydown.esc="closeDropdown(true)">
    <button
      ref="trigger"
      type="button"
      class="inline-flex h-10 min-w-10 items-center justify-center gap-2 rounded-control px-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 sm:px-3"
      :class="inverse ? 'border border-white/30 text-white hover:bg-white/10 focus-visible:ring-white/80' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 focus-visible:ring-primary-500'"
      :aria-label="`${$t('navigation.change_language')}: ${currentLanguage?.native_name || currentLanguage?.name || ''}`"
      aria-haspopup="menu"
      :aria-expanded="isOpen"
      @click="toggleDropdown"
    >
      <span class="text-base leading-none" aria-hidden="true">{{ currentLanguage?.flag }}</span>
      <span class="hidden sm:inline">{{ currentLanguage?.native_name || currentLanguage?.name }}</span>
      <ChevronDownIcon class="hidden h-4 w-4 transition-transform sm:block" :class="{ 'rotate-180': isOpen }" aria-hidden="true" />
    </button>

    <div v-if="isOpen" role="menu" class="absolute end-0 z-50 mt-2 w-44 rounded-control border border-slate-200 bg-white py-1 shadow-overlay">
      <button
        v-for="language in availableLanguages"
        :key="language.code"
        type="button"
        role="menuitemradio"
        :aria-checked="language.code === currentLanguageCode"
        :lang="language.code"
        class="flex min-h-10 w-full items-center gap-3 px-3 text-start text-sm hover:bg-slate-50 focus:bg-slate-50 focus:outline-none"
        :class="language.code === currentLanguageCode ? 'bg-primary-50 font-semibold text-primary-800' : 'text-slate-700'"
        @click="selectLanguage(language)"
      >
        <span class="text-base leading-none" aria-hidden="true">{{ language.flag }}</span>
        <span class="flex-1">{{ language.native_name || language.name }}</span>
        <CheckIcon v-if="language.code === currentLanguageCode" class="h-4 w-4" aria-hidden="true" />
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted, computed } from 'vue'
import axios from 'axios'
import { CheckIcon, ChevronDownIcon } from '@heroicons/vue/24/outline'

defineProps<{ inverse?: boolean }>()
import { useLanguage } from '@/composables/useLanguage'
import { isMultilingualSite, useSiteLanguages } from '@/composables/useSiteLanguages'

const API_BASE_URL = import.meta.env.VITE_API_URL || '/api'

interface Language {
  id: number
  code: string
  name: string
  native_name: string
  flag: string
  is_rtl: boolean
  is_active: boolean
  is_default: boolean
  sort_order: number
}

const { 
  currentLanguage, 
  currentLanguageCode, 
  setLanguage,
  setLanguages,
  initializeLanguage 
} = useLanguage()

const FALLBACK_LANGUAGES: Language[] = [
  { id: 1, code: 'ar', name: 'Arabic', native_name: 'العربية', flag: '🇪🇬', is_rtl: true, is_active: true, is_default: true, sort_order: 1 },
]

const { loadLanguages: loadSiteLanguages } = useSiteLanguages()
const showSwitcher = isMultilingualSite

const isOpen = ref(false)
const root = ref<HTMLElement | null>(null)
const trigger = ref<HTMLButtonElement | null>(null)
const languages = ref<Language[]>(FALLBACK_LANGUAGES)
setLanguages(FALLBACK_LANGUAGES)
initializeLanguage()

const availableLanguages = computed(() => {
  return languages.value.filter(lang => lang.is_active)
})

const toggleDropdown = () => {
  isOpen.value = !isOpen.value
}

const closeDropdown = (restore = false) => {
  if (!isOpen.value) return
  isOpen.value = false
  if (restore) trigger.value?.focus()
}

const selectLanguage = async (language: Language) => {
  setLanguage(language.code)
  closeDropdown(true)
  
  // Emit event for parent components
  emit('languageChanged', language)
}

const LANGUAGES_CACHE_KEY = 'cached_languages_list'

const applyLanguages = (list: Language[]) => {
  languages.value = list.length ? list : FALLBACK_LANGUAGES
  setLanguages(languages.value)
  initializeLanguage()
}

const readLanguagesCache = (): Language[] | null => {
  try {
    const raw = sessionStorage.getItem(LANGUAGES_CACHE_KEY)
    if (!raw) return null
    const parsed = JSON.parse(raw) as Language[]
    return Array.isArray(parsed) && parsed.length ? parsed : null
  } catch {
    return null
  }
}

const writeLanguagesCache = (list: Language[]) => {
  try {
    sessionStorage.setItem(LANGUAGES_CACHE_KEY, JSON.stringify(list))
  } catch {
    // ignore quota / private mode
  }
}

const loadLanguages = async () => {
  const cached = readLanguagesCache()
  if (cached) {
    applyLanguages(cached)
  }

  try {
    const token = localStorage.getItem('auth_token')
    const config = token ? { headers: { Authorization: `Bearer ${token}` } } : {}

    const response = await axios.get(`${API_BASE_URL}/languages`, config)
    const list = response.data.data?.length ? response.data.data : FALLBACK_LANGUAGES
    writeLanguagesCache(list)
    applyLanguages(list)
  } catch {
    if (!cached) {
      applyLanguages(FALLBACK_LANGUAGES)
    }
  }
}

const handleClickOutside = (event: Event) => {
  if (!root.value?.contains(event.target as Node)) closeDropdown()
}

onMounted(async () => {
  await loadSiteLanguages()
  await loadLanguages()
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})

const emit = defineEmits<{
  languageChanged: [language: Language]
}>()
</script>
