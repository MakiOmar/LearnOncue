import { computed, ref } from 'vue'
import api from '@/services/api'

const brand = ref({
  site_name: 'LearnOnCue',
  site_name_ar: 'LearnOnCue',
  logo_url: '',
  primary_color: '#1E1B4B',
  accent_color: '#0D9488'
})

let loading: Promise<void> | null = null

const applyColors = () => {
  document.documentElement.style.setProperty('--brand-primary', brand.value.primary_color || '#1E1B4B')
  document.documentElement.style.setProperty('--brand-accent', brand.value.accent_color || '#0D9488')
}

const fetchBrand = () => {
  loading = api.get('/settings').then((response) => {
    brand.value = { ...brand.value, ...(response.data?.data || {}) }
    applyColors()
  }).catch(() => {
    applyColors()
  })
  return loading
}

export function useSiteBrand() {
  const load = async () => {
    if (!loading) {
      fetchBrand()
    }
    await loading
  }

  const reload = async () => {
    await fetchBrand()
  }

  const brandName = computed(() => brand.value.site_name_ar || brand.value.site_name || 'LearnOnCue')

  return { brand, brandName, load, reload, applyColors }
}
