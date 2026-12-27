import { computed, ref } from 'vue'
import api from '@/services/api'

const defaultBrand = {
  site_name: 'LearnOnCue',
  site_name_ar: 'LearnOnCue',
  logo_url: '',
  primary_color: '#1E1B4B',
  accent_color: '#0D9488'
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
  document.documentElement.style.setProperty('--brand-primary', brand.value.primary_color || '#1E1B4B')
  document.documentElement.style.setProperty('--brand-accent', brand.value.accent_color || '#0D9488')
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
  }).catch(() => {
    applyColors()
  })
  return loading
}

const luminance = (rgb: number[]) => {
  const [r, g, b] = rgb.map((value) => {
    const c = value / 255
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4
  })
  return 0.2126 * r + 0.7152 * g + 0.0722 * b
}

export function contrastWithWhite(color: string | null | undefined, fallback = '#0F766E') {
  const hex = /^#[0-9a-f]{6}$/i.test(color || '') ? color! : fallback
  let rgb = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16))
  while (1.05 / (luminance(rgb) + 0.05) < 4.6) rgb = rgb.map((value) => Math.floor(value * 0.95))
  return `#${rgb.map((value) => value.toString(16).padStart(2, '0')).join('')}`
}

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

  const brandName = computed(() => brand.value.site_name_ar || brand.value.site_name || 'LearnOnCue')

  const tileColor = computed(() => contrastWithWhite(brand.value.accent_color))

  return { brand, brandName, tileColor, load, reload, applyColors }
}
