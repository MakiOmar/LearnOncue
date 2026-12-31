import type { Composer } from 'vue-i18n'

const STORAGE_KEY = 'selectedLanguage'

export const useLocale = () => {
  const nuxtApp = useNuxtApp()

  const getI18n = (): Composer | null => {
    const i18n = nuxtApp.$i18n as { global?: Composer } | undefined
    return i18n?.global ?? null
  }

  const getSavedLocale = (): string => {
    if (import.meta.client) {
      return localStorage.getItem(STORAGE_KEY) || 'ar'
    }
    return 'ar'
  }

  const getCurrentLocale = (): string => {
    return getI18n()?.locale.value || getSavedLocale()
  }

  const t = (key: string, params?: Record<string, unknown>): string => {
    const i18n = getI18n()
    if (i18n) {
      return params ? String(i18n.t(key, params)) : String(i18n.t(key))
    }
    return key
  }

  const applyDocumentLocale = (code: string, isRtl = code === 'ar') => {
    if (!import.meta.client) return

    document.documentElement.setAttribute('dir', isRtl ? 'rtl' : 'ltr')
    document.documentElement.setAttribute('lang', code)
    document.body.classList.toggle('rtl', isRtl)
    document.body.classList.toggle('ltr', !isRtl)
  }

  const setLocale = (code: string, isRtl?: boolean) => {
    if (import.meta.client) {
      localStorage.setItem(STORAGE_KEY, code)
      applyDocumentLocale(code, isRtl ?? code === 'ar')
    }

    const i18n = getI18n()
    if (i18n) {
      i18n.locale.value = code
    }
  }

  return {
    getSavedLocale,
    getCurrentLocale,
    t,
    applyDocumentLocale,
    setLocale
  }
}