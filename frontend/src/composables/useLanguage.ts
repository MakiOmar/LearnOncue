import { ref, computed, watch } from 'vue'
import { useI18n } from 'vue-i18n'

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

const currentLanguageCode = ref<string>('ar')
const availableLanguages = ref<Language[]>([])

export function useLanguage() {
  const { locale } = useI18n()

  const currentLanguage = computed(() => {
    return availableLanguages.value.find(lang => lang.code === currentLanguageCode.value)
  })

  const isRTL = computed(() => {
    return currentLanguage.value?.is_rtl || false
  })

  const setLanguage = (languageCode: string) => {
    const language = availableLanguages.value.find(lang => lang.code === languageCode)
    if (!language) return

    currentLanguageCode.value = languageCode
    locale.value = languageCode

    // Update document attributes
    document.documentElement.setAttribute('dir', language.is_rtl ? 'rtl' : 'ltr')
    document.documentElement.setAttribute('lang', languageCode)

    // Update body class for RTL-specific styles
    if (language.is_rtl) {
      document.body.classList.add('rtl')
      document.body.classList.remove('ltr')
    } else {
      document.body.classList.add('ltr')
      document.body.classList.remove('rtl')
    }

    // Store in localStorage
    localStorage.setItem('selectedLanguage', languageCode)

    // Emit custom event for other components
    window.dispatchEvent(new CustomEvent('language-changed', { 
      detail: { language, languageCode } 
    }))
  }

  const setLanguages = (languages: Language[]) => {
    availableLanguages.value = languages
  }

  const initializeLanguage = () => {
    // Load saved language or use default
    const savedLanguage = localStorage.getItem('selectedLanguage')
    const defaultLanguage = availableLanguages.value.find(lang => lang.is_default)
    
    if (savedLanguage && availableLanguages.value.find(lang => lang.code === savedLanguage)) {
      setLanguage(savedLanguage)
    } else if (defaultLanguage) {
      setLanguage(defaultLanguage.code)
    }
  }

  // Watch for locale changes
  watch(() => locale.value, (newLocale) => {
    if (newLocale !== currentLanguageCode.value) {
      currentLanguageCode.value = newLocale
    }
  })

  return {
    currentLanguage,
    currentLanguageCode: computed(() => currentLanguageCode.value),
    availableLanguages: computed(() => availableLanguages.value),
    isRTL,
    setLanguage,
    setLanguages,
    initializeLanguage,
  }
}
