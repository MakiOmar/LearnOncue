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

/** Shared across SSR requests on one Nitro worker to avoid /languages rate limits during crawls. */
let serverLanguageCache: { data: SiteLanguage[]; fetchedAt: number } | null = null
const SERVER_LANGUAGE_CACHE_MS = 60_000

export const useActiveSiteLanguages = () => {
  const languages = useState<SiteLanguage[]>('siteLanguages', () => [])

  const activeLanguages = computed(() =>
    languages.value.filter((lang) => lang.is_active),
  )

  const isMultilingual = computed(() => activeLanguages.value.length >= 2)

  const defaultLanguage = computed(
    () =>
      activeLanguages.value.find((lang) => lang.is_default) ||
      activeLanguages.value[0] ||
      null,
  )

  const hasActiveLocale = (code: string) =>
    activeLanguages.value.some((lang) => lang.code === code)

  let loadPromise: Promise<void> | null = null

  const loadLanguages = async () => {
    if (languages.value.length > 0) {
      return
    }

    if (
      import.meta.server &&
      serverLanguageCache &&
      Date.now() - serverLanguageCache.fetchedAt < SERVER_LANGUAGE_CACHE_MS
    ) {
      languages.value = serverLanguageCache.data
      return
    }

    if (loadPromise) {
      await loadPromise
      if (languages.value.length > 0) {
        return
      }
    }

    loadPromise = (async () => {
      try {
        const config = useRuntimeConfig()
        const base = import.meta.server ? config.public.apiServerBase : config.public.apiBase
        const fetcher = import.meta.server ? useRequestFetch() : $fetch
        const contentLocale = useContentLocale().locale.value || 'ar'
        const response = await fetcher<{ success?: boolean; data?: SiteLanguage[] }>(
          `${base}/languages`,
          {
            params: { locale: contentLocale },
            headers: {
              Accept: 'application/json',
              'Accept-Language': contentLocale,
              'X-Content-Locale': contentLocale,
            },
          },
        )
        const list = response?.data ?? []
        const normalized = Array.isArray(list) ? list : []
        languages.value = normalized
        if (import.meta.server && normalized.length > 0) {
          serverLanguageCache = { data: normalized, fetchedAt: Date.now() }
        }
      } catch {
        if (import.meta.server && serverLanguageCache) {
          languages.value = serverLanguageCache.data
        } else {
          languages.value = []
        }
      }
    })()

    try {
      await loadPromise
    } finally {
      loadPromise = null
    }
  }

  return {
    languages,
    activeLanguages,
    isMultilingual,
    defaultLanguage,
    hasActiveLocale,
    loadLanguages,
  }
}