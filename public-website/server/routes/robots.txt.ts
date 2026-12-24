export default defineEventHandler(async (event) => {
  setHeader(event, 'Content-Type', 'text/plain; charset=utf-8')
  setHeader(event, 'Cache-Control', 'no-store')

  if (!(await isSearchIndexingEnabled())) {
    return 'User-agent: *\nDisallow: /\n'
  }

  return 'User-agent: *\nAllow: /\n'
})
