<template>
  <div class="relative">
    <!-- Language Switcher Button -->
    <button
      @click="toggleDropdown"
      class="flex items-center space-x-2 px-3 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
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

const isOpen = ref(false)
const languages = ref<Language[]>([])
const currentLanguageCode = ref('ar') // Default to Arabic

const availableLanguages = computed(() => {
  return languages.value.filter(lang => lang.is_active)
})

const currentLanguage = computed(() => {
  return languages.value.find(lang => lang.code === currentLanguageCode.value)
})

const toggleDropdown = () => {
  isOpen.value = !isOpen.value
}

const closeDropdown = () => {
  isOpen.value = false
}

const selectLanguage = async (language: Language) => {
  currentLanguageCode.value = language.code
  
  // Update document direction
  document.documentElement.setAttribute('dir', language.is_rtl ? 'rtl' : 'ltr')
  document.documentElement.setAttribute('lang', language.code)
  
  // Store in localStorage
  localStorage.setItem('selectedLanguage', language.code)
  
  closeDropdown()
  
  // Emit event for parent components
  emit('languageChanged', language)
}

const loadLanguages = async () => {
  try {
    const api = useApi()
    const response = await api.get('/languages')
    languages.value = response.data.data
    
    // Load saved language or use default
    const savedLanguage = localStorage.getItem('selectedLanguage')
    const defaultLanguage = languages.value.find(lang => lang.is_default)
    
    let selectedLanguage = null
    
    if (savedLanguage && languages.value.find(lang => lang.code === savedLanguage)) {
      selectedLanguage = languages.value.find(lang => lang.code === savedLanguage)
      currentLanguageCode.value = savedLanguage
    } else if (defaultLanguage) {
      selectedLanguage = defaultLanguage
      currentLanguageCode.value = defaultLanguage.code
      // Save default language to localStorage
      localStorage.setItem('selectedLanguage', defaultLanguage.code)
    }
    
    // Set initial document attributes
    if (selectedLanguage) {
      document.documentElement.setAttribute('dir', selectedLanguage.is_rtl ? 'rtl' : 'ltr')
      document.documentElement.setAttribute('lang', selectedLanguage.code)
      
      // Update body class for RTL/LTR
      if (selectedLanguage.is_rtl) {
        document.body.classList.add('rtl')
        document.body.classList.remove('ltr')
      } else {
        document.body.classList.add('ltr')
        document.body.classList.remove('rtl')
      }
    }
  } catch (error) {
    console.error('Failed to load languages:', error)
    // Fallback to Arabic if API fails
    const fallbackLang = 'ar'
    currentLanguageCode.value = fallbackLang
    document.documentElement.setAttribute('dir', 'rtl')
    document.documentElement.setAttribute('lang', fallbackLang)
    document.body.classList.add('rtl')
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
