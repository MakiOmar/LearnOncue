const CONTENT_LOCALE_KEY = 'contentLocale'

export const useContentLocale = () => {
  const locale = useState<string>(CONTENT_LOCALE_KEY, () => 'ar')

  const isEnglishPath = (path: string) => path === '/en' || path.startsWith('/en/')

  const localeFromPath = (path: string): 'ar' | 'en' => (isEnglishPath(path) ? 'en' : 'ar')

  const pathWithoutLocalePrefix = (path: string): string => {
    if (path === '/en') return '/'
    if (path.startsWith('/en/')) return path.slice(3) || '/'
    return path
  }

  const localizedPath = (path: string, targetLocale?: string): string => {
    const code = targetLocale || locale.value
    const base = path.startsWith('/') ? path : `/${path}`
    const normalized = base === '/' ? '/' : base.replace(/\/+$/, '') || '/'

    if (code === 'en') {
      const { isMultilingual, hasActiveLocale } = useActiveSiteLanguages()
      if (!isMultilingual.value || !hasActiveLocale('en')) {
        return normalized
      }

      return normalized === '/' ? '/en' : `/en${normalized}`
    }

    return normalized
  }

  const syncLocaleFromRoute = (path: string) => {
    const code = localeFromPath(path)
    locale.value = code

    const { setLocale, applyDocumentLocale } = useLocale()
    setLocale(code)
    if (import.meta.client) {
      applyDocumentLocale(code, code === 'ar')
    }
  }

  return {
    locale,
    localeFromPath,
    pathWithoutLocalePrefix,
    localizedPath,
    syncLocaleFromRoute,
  }
}