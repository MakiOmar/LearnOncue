import { ref, computed, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { loadLocaleMessages, type Locale } from '@/i18n'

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

const storedLanguage = (() => {
  try {
    return localStorage.getItem('selectedLanguage') || localStorage.getItem('locale') || 'ar'
  } catch {
    return 'ar'
  }
})()

const currentLanguageCode = ref<string>(storedLanguage)
const availableLanguages = ref<Language[]>([])

export function useLanguage() {
  const { locale } = useI18n()

  const currentLanguage = computed(() => {
    return availableLanguages.value.find(lang => lang.code === currentLanguageCode.value)
  })

  const isRTL = computed(() => {
    if (currentLanguage.value) return currentLanguage.value.is_rtl
    return currentLanguageCode.value === 'ar'
  })

  const setLanguage = async (languageCode: string) => {
    const language = availableLanguages.value.find(lang => lang.code === languageCode)
    if (!language) return

    if (languageCode === 'en' || languageCode === 'ar') {
      await loadLocaleMessages(languageCode as Locale)
    }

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
    const active = availableLanguages.value.filter((lang) => lang.is_active)
    const defaultLanguage = active.find((lang) => lang.is_default) || active[0]

    if (active.length < 2) {
      if (defaultLanguage) {
        setLanguage(defaultLanguage.code)
      }
      return
    }

    const savedLanguage = localStorage.getItem('selectedLanguage')
    const savedIsConfigured = savedLanguage && active.some((lang) => lang.code === savedLanguage)

    if (savedIsConfigured && savedLanguage) {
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
