export const HOMEPAGE_ANCHORS: Record<string, string> = {
  hero: 'home',
  teachers: 'teachers',
  stages: 'courses',
  subjects: 'levels',
  features: 'features',
}

/** Splits off the last word so the hero headline can accent it. */
export const splitHeadlineAccent = (title: string | undefined) => {
  const text = (title || '').trim()
  const cut = text.search(/\s+\S+$/)
  if (cut <= 0) return { lead: text, accent: '' }
  return { lead: text.slice(0, cut), accent: text.slice(cut).trim() }
}

export const prefersReducedMotion = () =>
  import.meta.client && window.matchMedia('(prefers-reduced-motion: reduce)').matches
