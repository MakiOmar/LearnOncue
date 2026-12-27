<template>
  <div class="relative">
    <!-- Language Switcher Button -->
    <button
      @click="toggleDropdown"
      class="flex items-center space-x-2 px-3 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500"
      :class="{ 'rtl:space-x-reverse': currentLanguage?.is_rtl }"
    >
      <span class="text-lg">{{ currentLanguage?.flag }}</span>
      <span>{{ currentLanguage?.native_name || currentLanguage?.name }}</span>
      <svg
        class="w-4 h-4 transition-transform duration-200"
        :class="{ 'rotate-180': isOpen }"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
      >
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
      </svg>
    </button>

    <!-- Dropdown Menu -->
    <div
      v-if="isOpen"
      class="absolute right-0 mt-2 w-48 bg-white border border-gray-200 rounded-md shadow-lg z-50"
      :class="{ 'rtl:right-auto rtl:left-0': currentLanguage?.is_rtl }"
    >
      <div class="py-1">
        <button
          v-for="language in availableLanguages"
          :key="language.code"
          @click="selectLanguage(language)"
          class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 focus:outline-none focus:bg-gray-100"
          :class="{ 'rtl:flex-row-reverse': language.is_rtl }"
        >
          <span class="text-lg mr-3" :class="{ 'rtl:mr-0 rtl:ml-3': language.is_rtl }">
            {{ language.flag }}
          </span>
          <div class="flex flex-col">
            <span class="font-medium">{{ language.native_name }}</span>
            <span class="text-xs text-gray-500">{{ language.name }}</span>
          </div>
        </button>
      </div>
    </div>

    <!-- Backdrop -->
    <div
      v-if="isOpen"
      @click="closeDropdown"
      class="fixed inset-0 z-40"
    ></div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted, computed } from 'vue'
import axios from 'axios'
import { useLanguage } from '@/composables/useLanguage'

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
  availableLanguages: activeLanguages,
  setLanguage,
  setLanguages,
  initializeLanguage 
} = useLanguage()

const FALLBACK_LANGUAGES: Language[] = [
  { id: 1, code: 'ar', name: 'Arabic', native_name: 'العربية', flag: '🇪🇬', is_rtl: true, is_active: true, is_default: true, sort_order: 1 },
  { id: 2, code: 'en', name: 'English', native_name: 'English', flag: '🇬🇧', is_rtl: false, is_active: true, is_default: false, sort_order: 2 },
]

const isOpen = ref(false)
const languages = ref<Language[]>(FALLBACK_LANGUAGES)
setLanguages(FALLBACK_LANGUAGES)
initializeLanguage()

const availableLanguages = computed(() => {
  return languages.value.filter(lang => lang.is_active)
})

const toggleDropdown = () => {
  isOpen.value = !isOpen.value
}

const closeDropdown = () => {
  isOpen.value = false
}

const selectLanguage = async (language: Language) => {
  setLanguage(language.code)
  closeDropdown()
  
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
  const target = event.target as HTMLElement
  if (!target.closest('.relative')) {
    closeDropdown()
  }
}

onMounted(() => {
  loadLanguages()
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})

const emit = defineEmits<{
  languageChanged: [language: Language]
}>()
</script>