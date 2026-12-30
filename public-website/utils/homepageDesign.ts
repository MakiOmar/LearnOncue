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

/**
 * Two balanced lines for short display copy. Authored line breaks win, and copy
 * outside the length window stays on one flowing line.
 */
export const splitDisplayLines = (value: string | undefined, minWords: number, maxWords: number): string[] => {
  const text = (value || '').trim()
  if (!text) return []
  if (text.includes('\n')) return text.split(/\r?\n/)

  const words = text.split(/\s+/)
  if (words.length < minWords || words.length > maxWords) return [text]

  const comma = words.findIndex((word, i) => i > 0 && i < words.length - 1 && /[،,]$/.test(word))
  let cut = comma > 0 ? comma + 1 : 1
  if (comma <= 0) {
    const half = text.length / 2
    let length = 0
    let best = Infinity
    for (let i = 1; i < words.length; i++) {
      length += words[i - 1]!.length + 1
      // On a tie prefer the longer first line.
      if (Math.abs(length - half) <= best) {
        best = Math.abs(length - half)
        cut = i
      }
    }
  }
  return [words.slice(0, cut).join(' '), words.slice(cut).join(' ')]
}

export const shortStageName = (name: string | undefined) =>
  (name || '').trim().replace(/^المرحلة\s+/, '').replace(/\s+stage$/i, '') || name || ''

export const prefersReducedMotion = () =>
  import.meta.client && window.matchMedia('(prefers-reduced-motion: reduce)').matches
