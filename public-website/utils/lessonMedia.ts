export type VideoEmbed =
  | { kind: 'iframe'; src: string }
  | { kind: 'video'; src: string }

/** Resolve storage-relative paths to absolute URLs */
export function resolveMediaUrl(url: string | null | undefined, origin: string): string {
  if (!url?.trim()) return ''
  const trimmed = url.trim()
  if (/^https?:\/\//i.test(trimmed)) return trimmed
  const base = origin.replace(/\/+$/, '')
  return trimmed.startsWith('/') ? `${base}${trimmed}` : `${base}/${trimmed}`
}

function extractYouTubeId(url: string): string | null {
  const patterns = [
    /(?:youtube\.com\/watch\?.*v=|youtube\.com\/embed\/|youtu\.be\/)([a-zA-Z0-9_-]{11})/,
    /^([a-zA-Z0-9_-]{11})$/
  ]
  for (const pattern of patterns) {
    const match = url.match(pattern)
    if (match?.[1]) return match[1]
  }
  return null
}

function extractVimeoId(url: string): string | null {
  const match = url.match(/(?:vimeo\.com\/|player\.vimeo\.com\/video\/)(\d+)/)
  return match?.[1] ?? null
}

/** YouTube / Vimeo iframe embed, or direct file for native video element */
export function getVideoEmbed(url: string, origin: string): VideoEmbed | null {
  const resolved = resolveMediaUrl(url, origin)
  if (!resolved) return null

  const youtubeId = extractYouTubeId(resolved)
  if (youtubeId) {
    return { kind: 'iframe', src: `https://www.youtube.com/embed/${youtubeId}` }
  }

  const vimeoId = extractVimeoId(resolved)
  if (vimeoId) {
    return { kind: 'iframe', src: `https://player.vimeo.com/video/${vimeoId}` }
  }

  return { kind: 'video', src: resolved }
}

export function pickHtmlField(
  lesson: Record<string, unknown>,
  fields: string[]
): string {
  for (const field of fields) {
    const value = lesson[field]
    if (typeof value === 'string' && value.trim()) {
      return value
    }
  }
  return ''
}
