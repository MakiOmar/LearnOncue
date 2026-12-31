/**
 * Unknown two-letter URL prefixes (other than /en and /ar) return a 404.
 * Non-HTML clients get JSON with an explicit not-found message instead of Nuxt's generic payload.
 */
export default defineEventHandler(async (event) => {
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

  const acceptLanguage = getRequestHeader(event, 'accept-language') || ''
  const locale = acceptLanguage.toLowerCase().startsWith('en') ? 'en' : 'ar'
  const catalog = locale === 'en' ? await import('../../locales/en.json') : await import('../../locales/ar.json')
  const msg = String(catalog.default.errors.page_not_found_path).replace('{path}', path)
  setResponseStatus(event, 404)
  return {
    error: true,
    url: url.href,
    statusCode: 404,
    statusMessage: msg,
    message: msg,
  }
})