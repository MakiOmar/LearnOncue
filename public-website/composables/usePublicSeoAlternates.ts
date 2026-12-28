/**
 * hreflang alternates and canonical: Arabic at unprefixed URLs, English under /en when active.
 */
export const usePublicSeoAlternates = (pathWithoutLocale?: string) => {
  const route = useRoute()
  const config = useRuntimeConfig()
  const { pathWithoutLocalePrefix, locale: contentLocale } = useContentLocale()
  const { activeLanguages, isMultilingual, loadLanguages } = useActiveSiteLanguages()

  const englishAlternatePath = (base: string): string | null => {
    const activeCodes = activeLanguages.value.map((lang) => lang.code)
    if (!isMultilingual.value || !activeCodes.includes('en')) {
      return null
    }
    return base === '/' ? '/en' : `/en${base}`
  }

  const canonicalPath = computed(() => {
    const raw = pathWithoutLocale ?? pathWithoutLocalePrefix(route.path)
    return raw || '/'
  })

  const siteOrigin = computed(() => (config.public.siteUrl || '').replace(/\/$/, ''))

  const headLinks = computed(() => {
    const base = canonicalPath.value
    const arHref = `${siteOrigin.value}${base === '/' ? '/' : base}`
    const activeCodes = activeLanguages.value.map((lang) => lang.code)
    const enActive = activeCodes.includes('en')

    const currentLocale = contentLocale.value
    const enPath = englishAlternatePath(base)
    const canonicalHref =
      currentLocale === 'en' && enActive && enPath
        ? `${siteOrigin.value}${enPath}`
        : arHref

    const links: Array<{ rel: string; hreflang?: string; href: string }> = [
      { rel: 'canonical', href: canonicalHref },
    ]

    if (!isMultilingual.value) {
      return links
    }

    links.push({ rel: 'alternate', hreflang: 'ar', href: arHref })
    if (enActive && enPath) {
      links.push({
        rel: 'alternate',
        hreflang: 'en',
        href: `${siteOrigin.value}${enPath}`,
      })
    }
    links.push({ rel: 'alternate', hreflang: 'x-default', href: arHref })

    return links
  })

  /** Register canonical/hreflang in the same tick as routing (languages load in site-languages plugin). */
  const registerSeoAlternates = () => {
    if (import.meta.server) {
      void loadLanguages()
    }
    useHead({
      link: headLinks,
    })
  }

  return { canonicalPath, headLinks, registerSeoAlternates }
}