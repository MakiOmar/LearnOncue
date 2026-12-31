import { computed, ref } from 'vue'
import axios from 'axios'
import { rememberActiveContentLocales } from '@/lib/contentLocale'

export interface SiteLanguage {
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

const API_BASE_URL = import.meta.env.VITE_API_URL || '/api'

const languages = ref<SiteLanguage[]>([])
let loadPromise: Promise<void> | null = null

const activeLanguages = computed(() => languages.value.filter((lang) => lang.is_active))

export const isMultilingualSite = computed(() => activeLanguages.value.length >= 2)

export const defaultSiteLanguage = computed(
  () =>
    activeLanguages.value.find((lang) => lang.is_default) ||
    activeLanguages.value[0] ||
    null,
)

/** Active locales other than the deployment default (secondary translation fields). */
export const secondarySiteLocales = computed(() => {
  const def = defaultSiteLanguage.value?.code
  return activeLanguages.value
    .map((lang) => lang.code)
    .filter((code) => code !== def)
})

export function activeSiteLocaleCodes(): string[] {
  const codes = activeLanguages.value.map((lang) => lang.code)
  if (codes.length > 0) {
    return codes
  }
  const stored = typeof localStorage !== 'undefined' ? localStorage.getItem('contentLocale') : null
  return stored ? [stored] : ['ar']
}

export function useSiteLanguages() {
  const loadLanguages = async () => {
    if (languages.value.length > 0) {
      return
    }
    if (loadPromise) {
      await loadPromise
      return
    }

    loadPromise = (async () => {
      try {
        const token = localStorage.getItem('auth_token')
        const config = token ? { headers: { Authorization: `Bearer ${token}` } } : {}
        const response = await axios.get(`${API_BASE_URL}/languages`, config)
        const list = response.data?.data as SiteLanguage[] | undefined
        languages.value = Array.isArray(list) ? list : []
        rememberActiveContentLocales(languages.value)
      } catch {
        languages.value = []
      }
    })()

    await loadPromise
  }

  return {
    languages,
    activeLanguages,
    isMultilingualSite,
    defaultSiteLanguage,
    secondarySiteLocales,
    loadLanguages,
  }
}