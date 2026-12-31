let lastPageTitle = ''

export function currentBrandTitle(): string {
  try {
    const stored = JSON.parse(localStorage.getItem('site_brand') || 'null')
    const name = stored?.site_name
    if (typeof name === 'string' && name.trim()) return name.trim()
    return ''
  } catch {
    return ''
  }
}

function composeTitle(page: string, site: string): string {
  if (page && site) return `${page} · ${site}`
  return page || site
}

export function applyRouteDocumentTitle(page: string): void {
  lastPageTitle = page
  document.title = composeTitle(lastPageTitle, currentBrandTitle())
}

export function syncDocumentTitleWithBrand(): void {
  applyRouteDocumentTitle(lastPageTitle)
}
