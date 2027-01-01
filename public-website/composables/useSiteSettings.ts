const defaultsByLocale = {
  ar: {
    site_name: '',
    site_tagline: 'منصة التعلم متعددة المعلمين',
    logo_url: '',
    mobile_logo_url: '',
    dark_logo_url: '',
    dark_mobile_logo_url: '',
    favicon_url: '',
    logo_display_mode: 'image',
    logo_height_desktop: 40,
    logo_height_mobile: 28,
    logo_show_site_name: false,
    primary_color: '#1E1B4B',
    accent_color: '#0D9488',
    hero_title: 'تعلم تفاعلي يجمع نخبة المعلمين',
    hero_subtitle: 'دورات منشورة من معلمين معتمدين، مع دروس واختبارات ومتابعة للتقدم.',
    hero_image_url: '',
    footer_text: 'منصة تعليمية تربط الطلاب بالمعلمين المعتمدين في كتالوج واحد.',
    contact_phone: '',
    default_language: 'ar',
    search_indexing_enabled: true
  },
  en: {
    site_name: '',
    site_tagline: 'Multi-teacher learning platform',
    logo_url: '',
    mobile_logo_url: '',
    dark_logo_url: '',
    dark_mobile_logo_url: '',
    favicon_url: '',
    logo_display_mode: 'image',
    logo_height_desktop: 40,
    logo_height_mobile: 28,
    logo_show_site_name: false,
    primary_color: '#1E1B4B',
    accent_color: '#0D9488',
    hero_title: 'Interactive learning with expert teachers',
    hero_subtitle: 'Published courses from approved teachers, with lessons, quizzes, and progress tracking.',
    hero_image_url: '',
    footer_text: 'An education platform that connects students with approved teachers in one catalog.',
    contact_phone: '',
    default_language: 'ar',
    search_indexing_enabled: true
  }
} as const

const defaultsFor = (locale: string) => (locale === 'en' ? defaultsByLocale.en : defaultsByLocale.ar)

export const useSiteSettings = () => {
  const { locale } = useContentLocale()
  const defaults = computed(() => defaultsFor(locale.value || 'ar'))
  const settings = useState<Record<string, any>>('site-settings', () => ({ ...defaultsFor(locale.value || 'ar') }))
  const loaded = useState('site-settings-loaded', () => false)

  const applyColors = () => {
    if (!process.client) return
    const root = document.documentElement
    root.style.setProperty('--brand-primary', settings.value.primary_color || defaults.value.primary_color)
    root.style.setProperty('--brand-accent', settings.value.accent_color || defaults.value.accent_color)
  }

  const applyPayload = (payload: Record<string, any> | undefined) => {
    settings.value = { ...defaults.value, ...(payload || {}) }
    loaded.value = true
    applyColors()
  }

  const load = async (force = false) => {
    if (loaded.value && !force) {
      applyColors()
      return settings.value
    }
    try {
      const config = useRuntimeConfig()
      const baseURL = import.meta.server ? config.public.apiServerBase : config.public.apiBase
      const contentLocale = locale.value || 'ar'
      const response = await $fetch<{ data?: Record<string, any> }>(`${baseURL}/settings`, {
        params: { locale: contentLocale },
        headers: {
          'Accept-Language': contentLocale,
          'X-Content-Locale': contentLocale,
        },
      })
      applyPayload(response?.data)
    } catch {
      if (!loaded.value) {
        settings.value = { ...defaults.value }
      }
      applyColors()
    }
    return settings.value
  }

  const brandName = computed(() => String(settings.value.site_name || '').trim())
  const tagline = computed(() => settings.value.site_tagline || '')
  const heroTitle = computed(() => settings.value.hero_title || defaults.value.hero_title)
  const heroSubtitle = computed(() => settings.value.hero_subtitle || defaults.value.hero_subtitle)
  const footerText = computed(() => settings.value.footer_text || defaults.value.footer_text)

  return {
    settings,
    loaded,
    load,
    applyColors,
    brandName,
    tagline,
    heroTitle,
    heroSubtitle,
    footerText
  }
}
