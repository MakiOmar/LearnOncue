import { computed, ref } from 'vue'
import api from '@/services/api'
import {
  PLATFORM_COLOR_DEFAULTS,
  PLATFORM_NAME_FALLBACK,
  applyBrandTokensToElement,
  computeBrandTokens,
  contrastWithWhite,
  foregroundOnBackground,
} from '@/lib/brandColors'
import { syncDocumentTitleWithBrand } from '@/lib/brandTitle'

const defaultBrand = {
  site_name: '',
  logo_url: '',
  mobile_logo_url: '',
  logo_display_mode: 'image',
  logo_height_desktop: 40,
  logo_height_mobile: 28,
  logo_show_site_name: false,
  primary_color: PLATFORM_COLOR_DEFAULTS.primary,
  accent_color: PLATFORM_COLOR_DEFAULTS.accent,
}

const readStoredBrand = () => {
  try {
    const fromWindow = (window as any).__SITE_BRAND__
    if (fromWindow) return { ...defaultBrand, ...fromWindow }
    const stored = localStorage.getItem('site_brand')
    return stored ? { ...defaultBrand, ...JSON.parse(stored) } : defaultBrand
  } catch {
    return defaultBrand
  }
}

const brand = ref(readStoredBrand())

let loading: Promise<void> | null = null

const applyColors = () => {
  const tokens = computeBrandTokens(brand.value.primary_color, brand.value.accent_color)
  applyBrandTokensToElement(document.documentElement, tokens)
}

applyColors()

const persistBrand = () => {
  try {
    localStorage.setItem('site_brand', JSON.stringify(brand.value))
  } catch {
    // ignore quota / private mode
  }
}

const hasStoredBrand = () => {
  try {
    return Boolean(localStorage.getItem('site_brand'))
  } catch {
    return false
  }
}

const fetchBrand = () => {
  loading = api.get('/settings').then((response) => {
    brand.value = { ...brand.value, ...(response.data?.data || {}) }
    persistBrand()
    applyColors()
    syncDocumentTitleWithBrand()
  }).catch(() => {
    applyColors()
  })
  return loading
}

export { contrastWithWhite } from '@/lib/brandColors'

export function useSiteBrand() {
  const load = async () => {
    if (!loading) {
      const hadCache = hasStoredBrand()
      fetchBrand()
      if (hadCache) {
        return
      }
    }
    await loading
  }

  const reload = async () => {
    await fetchBrand()
  }

  const brandName = computed(() => {
    const name = brand.value.site_name
    if (name) return name
    const lang = typeof document !== 'undefined' ? document.documentElement.lang : 'ar'
    return lang === 'ar' ? PLATFORM_NAME_FALLBACK.ar : PLATFORM_NAME_FALLBACK.en
  })

  const tileColor = computed(() => contrastWithWhite(brand.value.accent_color))

  const headerForeground = computed(() => foregroundOnBackground(brand.value.primary_color))

  return { brand, brandName, tileColor, headerForeground, load, reload, applyColors }
}
