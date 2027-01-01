import { computed, ref } from 'vue'
import { fetchSiteLanguages, rememberActiveContentLocales, type ContentLanguage } from '@/lib/contentLocale'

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

function asSiteLanguages(rows: ContentLanguage[]): SiteLanguage[] {
  return rows
    .filter((row): row is ContentLanguage & { code: string } => Boolean(row.code))
    .map((row, index) => ({
      id: Number(row.id) || index + 1,
      code: row.code,
      name: row.name || row.code,
      native_name: row.native_name || row.name || row.code,
      flag: row.flag || '',
      is_rtl: Boolean(row.is_rtl ?? row.code === 'ar'),
      is_active: row.is_active !== false,
      is_default: Boolean(row.is_default),
      sort_order: Number(row.sort_order) || index + 1,
    }))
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
      const rows = await fetchSiteLanguages()
      languages.value = asSiteLanguages(rows)
      rememberActiveContentLocales(languages.value)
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
