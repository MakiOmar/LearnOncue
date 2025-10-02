import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { setLocale, getCurrentLocale, getCurrentDirection, locales, type Locale } from '@/i18n'

export function useLanguage() {
  const { t, locale } = useI18n()

  // Computed properties
  const currentLocale = computed(() => getCurrentLocale())
  const isRTL = computed(() => getCurrentDirection() === 'rtl')
  const isLTR = computed(() => getCurrentDirection() === 'ltr')

  const currentLanguage = computed(() => {
    const current = locales[currentLocale.value]
    return {
      code: currentLocale.value,
      name: current.name,
      nativeName: current.nativeName,
      dir: current.dir
    }
  })

  const availableLanguages = computed(() => {
    return Object.entries(locales).map(([code, locale]) => ({
      code: code as Locale,
      name: locale.name,
      nativeName: locale.nativeName,
      dir: locale.dir
    }))
  })

  // Methods
  const changeLanguage = (newLocale: Locale) => {
    setLocale(newLocale)
    return {
      success: true,
      message: t('language.language_changed'),
      locale: newLocale
    }
  }

  const getLanguageName = (localeCode: Locale) => {
    const lang = locales[localeCode]
    return lang ? lang.nativeName : localeCode
  }

  const isCurrentLanguage = (localeCode: Locale) => {
    return currentLocale.value === localeCode
  }

  const getDirection = (localeCode?: Locale) => {
    const code = localeCode || currentLocale.value
    return locales[code]?.dir || 'ltr'
  }

  const isRTLForLocale = (localeCode: Locale) => {
    return getDirection(localeCode) === 'rtl'
  }

  const isLTRForLocale = (localeCode: Locale) => {
    return getDirection(localeCode) === 'ltr'
  }

  // Utility functions for RTL/LTR classes
  const getTextAlignClass = (localeCode?: Locale) => {
    const dir = getDirection(localeCode)
    return dir === 'rtl' ? 'text-right' : 'text-left'
  }

  const getFloatClass = (localeCode?: Locale) => {
    const dir = getDirection(localeCode)
    return dir === 'rtl' ? 'float-right' : 'float-left'
  }

  const getMarginClass = (localeCode?: Locale) => {
    const dir = getDirection(localeCode)
    return dir === 'rtl' ? 'mr-auto' : 'ml-auto'
  }

  const getPaddingClass = (localeCode?: Locale) => {
    const dir = getDirection(localeCode)
    return dir === 'rtl' ? 'pr-4' : 'pl-4'
  }

  const getBorderClass = (localeCode?: Locale) => {
    const dir = getDirection(localeCode)
    return dir === 'rtl' ? 'border-r' : 'border-l'
  }

  // Direction-aware spacing
  const getSpaceClass = (localeCode?: Locale) => {
    const dir = getDirection(localeCode)
    return dir === 'rtl' ? 'space-x-reverse' : ''
  }

  // Direction-aware flex order
  const getFlexOrderClass = (localeCode?: Locale) => {
    const dir = getDirection(localeCode)
    return dir === 'rtl' ? 'flex-row-reverse' : 'flex-row'
  }

  return {
    // State
    currentLocale,
    currentLanguage,
    availableLanguages,
    isRTL,
    isLTR,

    // Methods
    changeLanguage,
    getLanguageName,
    isCurrentLanguage,
    getDirection,
    isRTLForLocale,
    isLTRForLocale,

    // Utility functions
    getTextAlignClass,
    getFloatClass,
    getMarginClass,
    getPaddingClass,
    getBorderClass,
    getSpaceClass,
    getFlexOrderClass,

    // Translation helper
    t
  }
} 