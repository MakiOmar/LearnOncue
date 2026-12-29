export type HomepageSection = {
  key: string
  type: string
  sort_order: number
  config?: Record<string, unknown>
  fields: Record<string, string>
  items: HomepageItem[]
  selection?: HomepageSelection | null
}

export type HomepageItem = {
  id: number
  sort_order: number
  image_url?: string | null
  link_url?: string | null
  icon?: string | null
  fields: Record<string, string>
}

export type HomepageSelection = {
  mode: string
  records: Record<string, unknown>[]
  record_ids?: number[]
  filter?: Record<string, unknown>
  limit?: number | null
}

export type PublicHomePayload = {
  teachers: number
  courses: number
  lessons: number
  students: number
  sections: HomepageSection[]
  chrome: { header: unknown; footer: unknown }
}

export const usePublicHomepage = () => {
  const config = useRuntimeConfig()
  const { locale } = useContentLocale()
  const { chrome } = useSiteChrome()
  const payload = useState<PublicHomePayload | null>('public-home-payload', () => null)

  const fetchHome = async () => {
    const baseURL = import.meta.server ? config.public.apiServerBase : config.public.apiBase
    const contentLocale = locale.value || 'ar'

    const response = await $fetch<{ data?: PublicHomePayload }>(`${baseURL}/public/home`, {
      headers: {
        'Accept-Language': contentLocale,
        'X-Content-Locale': contentLocale,
      },
    })

    const data = response?.data ?? null
    payload.value = data

    if (data?.chrome) {
      chrome.value = {
        header: (data.chrome as { header?: unknown }).header ?? null,
        footer: (data.chrome as { footer?: unknown }).footer ?? null,
      }
    }

    return data
  }

  const sections = computed(() => payload.value?.sections ?? [])
  const stats = computed(() => ({
    teachers: payload.value?.teachers ?? 0,
    courses: payload.value?.courses ?? 0,
    lessons: payload.value?.lessons ?? 0,
    students: payload.value?.students ?? 0,
  }))
  const hasRenderableSections = computed(() => sections.value.length > 0)

  return {
    payload,
    sections,
    stats,
    hasRenderableSections,
    fetchHome,
  }
}