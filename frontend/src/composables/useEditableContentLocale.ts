import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useSiteLanguages, type SiteLanguage } from '@/composables/useSiteLanguages'

export function useEditableContentLocale(options?: { syncQueryLang?: boolean }) {
  const syncQueryLang = options?.syncQueryLang ?? false
  const route = useRoute()
  const router = useRouter()
  const { activeLanguages, defaultSiteLanguage, loadLanguages } = useSiteLanguages()
  const selectedLocale = ref('')
  const ready = ref(false)

  const pickInitial = (): string => {
    const codes = activeLanguages.value.map((lang) => lang.code)
    if (codes.length === 0) {
      return 'ar'
    }
    const fromQuery = syncQueryLang ? String(route.query.lang || '') : ''
    if (fromQuery && codes.includes(fromQuery)) {
      return fromQuery
    }
    const def = defaultSiteLanguage.value?.code
    if (def && codes.includes(def)) {
      return def
    }
    return codes[0]
  }

  const selectedLanguage = computed(
    (): SiteLanguage | null =>
      activeLanguages.value.find((lang) => lang.code === selectedLocale.value) ?? null,
  )

  const setLocale = (code: string) => {
    if (!activeLanguages.value.some((lang) => lang.code === code)) {
      return
    }
    selectedLocale.value = code
    if (syncQueryLang) {
      router.replace({ query: { ...route.query, lang: code } })
    }
  }

  const init = async () => {
    await loadLanguages()
    selectedLocale.value = pickInitial()
    ready.value = true
  }

  watch(
    () => activeLanguages.value.map((lang) => lang.code).join(','),
    () => {
      if (!ready.value) {
        return
      }
      if (!activeLanguages.value.some((lang) => lang.code === selectedLocale.value)) {
        selectedLocale.value = pickInitial()
      }
    },
  )

  return {
    ready,
    selectedLocale,
    selectedLanguage,
    activeLanguages,
    defaultSiteLanguage,
    init,
    setLocale,
    loadLanguages,
  }
}