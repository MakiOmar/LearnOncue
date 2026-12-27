const base = String(import.meta.env.VITE_PUBLIC_SITE_URL || (import.meta.env.DEV ? 'http://localhost:3000' : '')).replace(/\/$/, '')

export const publicSiteUrl = (path = '/') => `${base}${path.startsWith('/') ? path : `/${path}`}`

export const publicCourseUrl = (slug: string) => publicSiteUrl(`/courses/${encodeURIComponent(slug)}`)

export function openStudentArea() {
  const token = localStorage.getItem('auth_token')
  const target = new URL(publicSiteUrl('/student'), window.location.origin)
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
