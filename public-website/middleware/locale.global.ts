export default defineNuxtRouteMiddleware(async (to) => {
  const { syncLocaleFromRoute, pathWithoutLocalePrefix } = useContentLocale()
  syncLocaleFromRoute(to.path)

  const isRtl = to.path === '/en' || to.path.startsWith('/en/') ? false : true
  const lang = isRtl ? 'ar' : 'en'

  const { applyAlternates } = usePublicSeoAlternates(pathWithoutLocalePrefix(to.path))
  await applyAlternates()

  useHead({
    htmlAttrs: {
      lang,
      dir: isRtl ? 'rtl' : 'ltr',
    },
  })
})