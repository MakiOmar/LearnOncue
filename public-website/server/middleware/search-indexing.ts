export default defineEventHandler(async (event) => {
  const path = getRequestURL(event).pathname
  if (
    path.startsWith('/_nuxt/') ||
    path.startsWith('/__nuxt') ||
    /\.(?:js|css|map|png|jpe?g|gif|svg|webp|ico|woff2?|ttf)$/i.test(path)
  ) {
    return
  }

  const locale = path === '/en' || path.startsWith('/en/') ? 'en' : 'ar'
  if (await isSearchIndexingEnabled(locale)) {
    return
  }

  setHeader(event, 'X-Robots-Tag', 'noindex, nofollow')
})
