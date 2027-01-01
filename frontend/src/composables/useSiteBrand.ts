import { computed, ref } from 'vue'
import api from '@/services/api'
import {
  PLATFORM_COLOR_DEFAULTS,
  applyBrandTokensToElement,
  computeBrandTokens,
  contrastWithWhite,
  foregroundOnBackground,
} from '@/lib/brandColors'
import { syncDocumentTitleWithBrand } from '@/lib/brandTitle'
import { applySiteFavicon } from '@/lib/siteFavicon'

const defaultBrand = {
  site_name: '',
  logo_url: '',
  mobile_logo_url: '',
  dark_logo_url: '',
  dark_mobile_logo_url: '',
  favicon_url: '',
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
if (String(brand.value.favicon_url || '').trim()) {
  applySiteFavicon(brand.value.favicon_url)
}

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
    applySiteFavicon(brand.value.favicon_url)
    syncDocumentTitleWithBrand()
  }).catch(() => {
    applyColors()
  })
  return loading
}

if (typeof window !== 'undefined') {
  fetchBrand()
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
    return typeof name === 'string' ? name.trim() : ''
  })

  const tileColor = computed(() => contrastWithWhite(brand.value.accent_color))

  const headerForeground = computed(() => foregroundOnBackground(brand.value.primary_color))

  return { brand, brandName, tileColor, headerForeground, load, reload, applyColors }
}
