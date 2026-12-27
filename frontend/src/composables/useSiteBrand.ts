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

  return { brand, brandName, load, reload, applyColors }
}
