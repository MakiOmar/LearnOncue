export const resolveHomepagePath = (path: string | undefined, localePath: (p: string) => string) => {
  const raw = (path || '/').trim()
  if (!raw || raw === '#') {
    return localePath('/')
  }
  if (/^https?:\/\//i.test(raw)) {
    return raw
  }
  const normalized = raw.startsWith('/') ? raw : `/${raw}`
  return localePath(normalized)
}