const configuredBase = String(import.meta.env.VITE_PUBLIC_SITE_URL || '').replace(/\/$/, '')
const configuredIsLoopback = /^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?$/i.test(configuredBase)
const base = configuredBase && (import.meta.env.DEV || !configuredIsLoopback)
  ? configuredBase
  : (import.meta.env.DEV ? 'http://localhost:3000' : '')

export const publicSiteUrl = (path = '/') => `${base}${path.startsWith('/') ? path : `/${path}`}`

export const publicCourseUrl = (slug: string) => publicSiteUrl(`/courses/${encodeURIComponent(slug)}`)

export function studentPublicPath(dashboardPath: string) {
  return dashboardPath === '/student/progress' || dashboardPath.startsWith('/student/progress/')
    ? '/student/progress'
    : '/student'
}

export function openStudentArea(path = '/student') {
  const token = localStorage.getItem('auth_token')
  const target = new URL(publicSiteUrl(path), window.location.origin)
  localStorage.removeItem('auth_token')
  localStorage.removeItem('user')
  if (!token || target.hostname !== window.location.hostname) {
    window.location.href = publicSiteUrl('/')
    return
  }
  const secure = window.location.protocol === 'https:' ? '; Secure' : ''
  document.cookie = `auth_token=${encodeURIComponent(token)}; Path=/; Max-Age=${60 * 60 * 24 * 7}; SameSite=Lax${secure}`
  window.location.href = target.href
}
