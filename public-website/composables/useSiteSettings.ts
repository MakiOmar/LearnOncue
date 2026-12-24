const defaults = {
  site_name: 'LearnOnCue',
  site_name_ar: 'LearnOnCue',
  site_tagline: 'منصة التعلم متعددة المعلمين',
  site_tagline_ar: 'منصة التعلم متعددة المعلمين',
  logo_url: '',
  primary_color: '#1E1B4B',
  accent_color: '#0D9488',
  hero_title: 'تعلم تفاعلي يجمع نخبة المعلمين',
  hero_title_ar: 'تعلم تفاعلي يجمع نخبة المعلمين',
  hero_subtitle: 'دورات منشورة من معلمين معتمدين، مع دروس واختبارات ومتابعة للتقدم.',
  hero_subtitle_ar: 'دورات منشورة من معلمين معتمدين، مع دروس واختبارات ومتابعة للتقدم.',
  hero_image_url: '',
  footer_text: 'منصة تعليمية تربط الطلاب بالمعلمين المعتمدين في كتالوج واحد.',
  footer_text_ar: 'منصة تعليمية تربط الطلاب بالمعلمين المعتمدين في كتالوج واحد.',
  social_facebook: '',
  social_x: '',
  social_youtube: '',
  social_instagram: '',
  contact_phone: '',
  default_language: 'ar',
  search_indexing_enabled: true
}

export const useSiteSettings = () => {
  const settings = useState<Record<string, any>>('site-settings', () => ({ ...defaults }))
  const loaded = useState('site-settings-loaded', () => false)

  const applyColors = () => {
    if (!process.client) return
    const root = document.documentElement
    root.style.setProperty('--brand-primary', settings.value.primary_color || defaults.primary_color)
    root.style.setProperty('--brand-accent', settings.value.accent_color || defaults.accent_color)
  }

  const applyPayload = (payload: Record<string, any> | undefined) => {
    settings.value = { ...defaults, ...(payload || {}) }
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
      const response = await $fetch<{ data?: Record<string, any> }>(`${baseURL}/settings`)
      applyPayload(response?.data)
    } catch {
      if (!loaded.value) {
        settings.value = { ...defaults }
      }
      applyColors()
    }
    return settings.value
  }

  const brandName = computed(() => settings.value.site_name_ar || settings.value.site_name || 'LearnOnCue')
  const tagline = computed(() => settings.value.site_tagline_ar || settings.value.site_tagline || '')
  const heroTitle = computed(() => settings.value.hero_title_ar || settings.value.hero_title || defaults.hero_title_ar)
  const heroSubtitle = computed(() => settings.value.hero_subtitle_ar || settings.value.hero_subtitle || defaults.hero_subtitle_ar)
  const footerText = computed(() => settings.value.footer_text_ar || settings.value.footer_text || defaults.footer_text_ar)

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
