export default defineNuxtRouteMiddleware(async (to) => {
  const { syncLocaleFromRoute, pathWithoutLocalePrefix } = useContentLocale()
  syncLocaleFromRoute(to.path)

  const { loadLanguages } = useActiveSiteLanguages()
  await loadLanguages()

  const isRtl = to.path === '/en' || to.path.startsWith('/en/') ? false : true
  const lang = isRtl ? 'ar' : 'en'

  const { registerSeoAlternates } = usePublicSeoAlternates(pathWithoutLocalePrefix(to.path))
  registerSeoAlternates()

  useHead({
    htmlAttrs: {
      lang,
      dir: isRtl ? 'rtl' : 'ltr',
    },
  })
})