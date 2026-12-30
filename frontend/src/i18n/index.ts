import { createI18n } from 'vue-i18n'
import en from './locales/en.json'
import ar from './locales/ar.json'

export type Locale = 'en' | 'ar'

export const locales: Record<Locale, { name: string; nativeName: string; dir: 'ltr' | 'rtl' }> = {
  en: {
    name: 'English',
    nativeName: 'English',
    dir: 'ltr'
  },
  ar: {
    name: 'Arabic',
    nativeName: 'العربية',
    dir: 'rtl'
  }
}

export const defaultLocale: Locale = 'ar'

// Get the stored locale or default to English
const getStoredLocale = (): Locale => {
  const stored = localStorage.getItem('selectedLanguage') || localStorage.getItem('locale')
  return stored === 'en' || stored === 'ar' ? stored : defaultLocale
}

// Set the document direction based on locale
const setDocumentDirection = (locale: Locale) => {
  const dir = locales[locale].dir
  document.documentElement.dir = dir
  document.documentElement.lang = locale
}

// Initialize document direction
setDocumentDirection(getStoredLocale())

export const i18n = createI18n({
  legacy: false, // Use Composition API
  locale: getStoredLocale(),
  fallbackLocale: 'en',
  missingWarn: false,
  fallbackWarn: false,
  messages: {
    en,
    ar
  }
})

// Export a function to change locale
export const setLocale = (locale: Locale) => {
  i18n.global.locale.value = locale
  localStorage.setItem('locale', locale)
  localStorage.setItem('selectedLanguage', locale)
  setDocumentDirection(locale)
}

// Export current locale getter
export const getCurrentLocale = (): Locale => {
  return i18n.global.locale.value as Locale
}

// Export current direction getter
export const getCurrentDirection = (): 'ltr' | 'rtl' => {
  return locales[getCurrentLocale()].dir
} 