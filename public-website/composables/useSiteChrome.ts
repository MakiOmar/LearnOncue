export type ChromeMenuItem = {
  id: number
  label: string
  href: string
  target_type: string
  provider?: string | null
  children?: ChromeMenuItem[]
}

type ChromeRegion = {
  style?: Record<string, unknown>
  menus?: {
    primary?: ChromeMenuItem[]
    mobile?: ChromeMenuItem[]
    social?: ChromeMenuItem[]
    legal?: ChromeMenuItem[]
  }
  tagline?: string | null
  footer_line?: string | null
} | null

export const useSiteChrome = () => {
  const chrome = useState<{ header: ChromeRegion; footer: ChromeRegion }>('site-chrome', () => ({
    header: null,
    footer: null,
  }))
  const loaded = useState('site-chrome-loaded', () => false)

  const load = async (force = false) => {
    if (loaded.value && !force) {
      return chrome.value
    }
    try {
      const config = useRuntimeConfig()
      const baseURL = import.meta.server ? config.public.apiServerBase : config.public.apiBase
      const { locale } = useContentLocale()
      const contentLocale = locale.value || 'ar'
      const response = await $fetch<{ data?: { header?: ChromeRegion; footer?: ChromeRegion } }>(`${baseURL}/public/chrome`, {
        headers: {
          'Accept-Language': contentLocale,
          'X-Content-Locale': contentLocale,
        },
      })
      chrome.value = {
        header: response?.data?.header ?? null,
        footer: response?.data?.footer ?? null,
      }
      loaded.value = true
    } catch {
      if (!loaded.value) {
        chrome.value = { header: null, footer: null }
      }
    }
    return chrome.value
  }

  const primaryNav = computed(() => chrome.value.header?.menus?.primary ?? [])
  const mobileNav = computed(() => chrome.value.header?.menus?.mobile ?? [])
  const legalLinks = computed(() => chrome.value.footer?.menus?.legal ?? [])
  const socialLinks = computed(() => chrome.value.footer?.menus?.social ?? [])
  const headerTagline = computed(() => chrome.value.header?.tagline || '')

  return {
    chrome,
    loaded,
    load,
    primaryNav,
    mobileNav,
    legalLinks,
    socialLinks,
    headerTagline,
  }
}

export const chromeLinkIsExternal = (href: string) => /^https?:\/\//i.test(href)