/**
 * When English is not an active site language, /en URLs redirect to the Arabic equivalent.
 */
export default defineNuxtRouteMiddleware(async (to) => {
  if (to.path !== '/en' && !to.path.startsWith('/en/')) {
    return
  }

  const { loadLanguages, languages, hasActiveLocale, isMultilingual } = useActiveSiteLanguages()
  await loadLanguages()

  // If the API is unreachable, do not strip /en URLs.
  if (languages.value.length === 0) {
    return
  }

  if (isMultilingual.value && hasActiveLocale('en')) {
    return
  }

  const { pathWithoutLocalePrefix } = useContentLocale()
  const target = pathWithoutLocalePrefix(to.path) || '/'

  return navigateTo(
    { path: target, query: to.query, hash: to.hash || undefined },
    { redirectCode: 302 },
  )
})