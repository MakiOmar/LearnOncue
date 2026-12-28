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

  const loadLanguages = async () => {
    if (languages.value.length > 0) {
      return
    }

    try {
      const api = useApi()
      const response = await api.get('/languages')
      const list = (response.data?.data ?? []) as SiteLanguage[]
      languages.value = Array.isArray(list) ? list : []
    } catch {
      languages.value = []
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