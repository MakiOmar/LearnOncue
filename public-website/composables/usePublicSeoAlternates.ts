/**
 * hreflang alternates: Arabic at unprefixed URLs, English under /en.
 */
export const usePublicSeoAlternates = (pathWithoutLocale?: string) => {
  const route = useRoute()
  const config = useRuntimeConfig()
  const { pathWithoutLocalePrefix, localizedPath } = useContentLocale()

  const canonicalPath = computed(() => {
    const raw = pathWithoutLocale ?? pathWithoutLocalePrefix(route.path)
    return raw || '/'
  })

  const siteOrigin = computed(() => (config.public.siteUrl || '').replace(/\/$/, ''))

  const alternateLinks = computed(() => {
    const base = canonicalPath.value
    const arHref = `${siteOrigin.value}${base === '/' ? '/' : base}`
    const enHref = `${siteOrigin.value}${localizedPath(base, 'en')}`

    return [
      { rel: 'alternate', hreflang: 'ar', href: arHref },
      { rel: 'alternate', hreflang: 'en', href: enHref },
      { rel: 'alternate', hreflang: 'x-default', href: arHref },
    ]
  })

  const applyAlternates = () => {
    useHead({
      link: alternateLinks,
    })
  }

  return { canonicalPath, alternateLinks, applyAlternates }
}