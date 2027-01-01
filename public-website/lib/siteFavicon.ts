export const DEFAULT_FAVICON_HREF = '/favicon.ico'

export const siteFaviconHref = (url?: string | null): string => {
  const href = String(url || '').trim()
  return href || DEFAULT_FAVICON_HREF
}

export const siteFaviconLinks = (url?: string | null) => {
  const href = siteFaviconHref(url)
  return [
    { rel: 'icon', href, key: 'site-favicon' },
    { rel: 'apple-touch-icon', href, key: 'site-apple-touch-icon' },
  ]
}
