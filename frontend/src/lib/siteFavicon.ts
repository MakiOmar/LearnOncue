export const DEFAULT_FAVICON_HREF = '/favicon.ico'

export const siteFaviconHref = (url?: string | null): string => {
  const href = String(url || '').trim()
  return href || DEFAULT_FAVICON_HREF
}

const upsertLink = (rel: string, href: string) => {
  let link = document.head.querySelector(`link[rel="${rel}"]`) as HTMLLinkElement | null
  if (!link) {
    link = document.createElement('link')
    link.rel = rel
    document.head.appendChild(link)
  }
  if (link.getAttribute('href') !== href) {
    link.setAttribute('href', href)
  }
}

export function applySiteFavicon(url?: string | null): void {
  if (typeof document === 'undefined') return
  const href = siteFaviconHref(url)
  upsertLink('icon', href)
  upsertLink('apple-touch-icon', href)
}
