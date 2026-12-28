/**
 * Unknown two-letter URL prefixes (other than /en and /ar) return a 404.
 * Non-HTML clients get JSON with an explicit not-found message instead of Nuxt's generic payload.
 */
export default defineEventHandler((event) => {
  const url = getRequestURL(event)
  const path = url.pathname
  const prefixMatch = path.match(/^\/([a-z]{2})(\/|$)/)
  if (!prefixMatch) {
    return
  }

  const code = prefixMatch[1]
  if (code === 'en' || code === 'ar') {
    return
  }

  const accept = getRequestHeader(event, 'accept') || ''
  const wantsHtml = accept.includes('text/html')

  if (wantsHtml) {
    return
  }

  const msg = `Page not found: ${path}`
  setResponseStatus(event, 404)
  return {
    error: true,
    url: url.href,
    statusCode: 404,
    statusMessage: msg,
    message: msg,
  }
})