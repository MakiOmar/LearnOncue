import { PLATFORM_NAME_FALLBACK } from '@/lib/brandColors'

let lastSiteTitle = ''

export function currentBrandTitle(): string {
  try {
    const stored = JSON.parse(localStorage.getItem('site_brand') || 'null')
    const name = stored?.site_name
    if (name) return name
    const lang = document.documentElement.lang || 'ar'
    return lang === 'ar' ? PLATFORM_NAME_FALLBACK.ar : PLATFORM_NAME_FALLBACK.en
  } catch {
    return PLATFORM_NAME_FALLBACK.ar
  }
}

export function applyRouteDocumentTitle(page: string): void {
  const site = currentBrandTitle()
  lastSiteTitle = site
  document.title = page ? `${page} · ${site}` : site
}

export function syncDocumentTitleWithBrand(): void {
  const site = currentBrandTitle()
  if (!lastSiteTitle) {
    lastSiteTitle = site
    if (!document.title) document.title = site
    return
  }
  if (document.title === lastSiteTitle) {
    document.title = site
  } else if (document.title.endsWith(` · ${lastSiteTitle}`)) {
    document.title = `${document.title.slice(0, -lastSiteTitle.length)}${site}`
  }
  lastSiteTitle = site
}
