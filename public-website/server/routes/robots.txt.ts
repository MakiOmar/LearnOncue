export default defineEventHandler(async (event) => {
  setHeader(event, 'Content-Type', 'text/plain; charset=utf-8')
  setHeader(event, 'Cache-Control', 'no-store')

  const path = getRequestURL(event).pathname
  const locale = path === '/en' || path.startsWith('/en/') ? 'en' : 'ar'
  if (!(await isSearchIndexingEnabled(locale))) {
    return 'User-agent: *\nDisallow: /\n'
  }

  return 'User-agent: *\nAllow: /\n'
})
