const PLACEHOLDER = '/placeholder-course.svg'

export function courseThumbnailSrc(thumbnail?: string | null) {
  return thumbnail?.trim() ? thumbnail : PLACEHOLDER
}

export function courseThumbnailAlt(course: { title?: string; thumbnail_alt?: string | null }) {
  const alt = course.thumbnail_alt?.trim()
  return alt || course.title || ''
}

export function onCourseThumbnailError(event: Event) {
  const img = event.target as HTMLImageElement | null
  if (!img || img.src.endsWith(PLACEHOLDER)) return
  img.src = PLACEHOLDER
}