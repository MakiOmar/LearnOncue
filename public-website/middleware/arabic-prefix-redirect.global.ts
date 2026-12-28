/**
 * Arabic content uses unprefixed URLs. /ar/... redirects to the equivalent path.
 * Other unknown locale prefixes (not /en) return a site-branded 404.
 */
export default defineNuxtRouteMiddleware((to) => {
  if (to.path === '/ar' || to.path.startsWith('/ar/')) {
    const target = to.path === '/ar' ? '/' : to.path.slice(3) || '/'
    return navigateTo(target, { redirectCode: 301 })
  }

  const prefixMatch = to.path.match(/^\/([a-z]{2})(\/|$)/)
  if (prefixMatch && prefixMatch[1] !== 'en') {
    throw createError({
      statusCode: 404,
      statusMessage: `Page not found: ${to.path}`,
      fatal: true,
    })
  }
})