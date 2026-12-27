export default defineNuxtRouteMiddleware((to) => {
  const { syncLocaleFromRoute } = useContentLocale()
  syncLocaleFromRoute(to.path)

  const isRtl = to.path === '/en' || to.path.startsWith('/en/') ? false : true
  const lang = isRtl ? 'ar' : 'en'

  useHead({
    htmlAttrs: {
      lang,
      dir: isRtl ? 'rtl' : 'ltr',
    },
  })
})