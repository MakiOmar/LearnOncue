const base = String(import.meta.env.VITE_PUBLIC_SITE_URL || (import.meta.env.DEV ? 'http://localhost:3000' : '')).replace(/\/$/, '')

export const publicSiteUrl = (path = '/') => `${base}${path.startsWith('/') ? path : `/${path}`}`

export const publicCourseUrl = (slug: string) => publicSiteUrl(`/courses/${encodeURIComponent(slug)}`)
