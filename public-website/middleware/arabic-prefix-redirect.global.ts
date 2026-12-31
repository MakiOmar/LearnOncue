/**
 * Arabic content uses unprefixed URLs. /ar/... redirects to the equivalent path.
 * Other unknown locale prefixes (not /en) return a site-branded 404.
 */
const redirectPreservingQuery = (path: string, query: Record<string, unknown>, hash: string, code: number) => {
  return navigateTo(
    { path, query, hash: hash || undefined },
    { redirectCode: code },
  )
}

export default defineNuxtRouteMiddleware((to) => {
  if (to.path === '/ar' || to.path.startsWith('/ar/')) {
    const target = to.path === '/ar' ? '/' : to.path.slice(3) || '/'
    return redirectPreservingQuery(target, to.query as Record<string, unknown>, to.hash, 301)
  }

  const prefixMatch = to.path.match(/^\/([a-z]{2})(\/|$)/)
  if (prefixMatch && prefixMatch[1] !== 'en') {
    const notFoundMessage = `${useLocale().t('errors.page_not_found_title')}: ${to.path}`
    throw createError({
      statusCode: 404,
      statusMessage: notFoundMessage,
      message: notFoundMessage,
      fatal: true,
    })
  }
})