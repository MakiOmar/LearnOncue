export function formatCourseDuration(
  course: { lessons_duration_minutes?: number | string | null; duration_hours?: number | string | null } | null | undefined,
  labels: { minutes: string; hours: string; duration?: string },
) {
  const minutes = Number(course?.lessons_duration_minutes || 0)
  if (minutes > 0) {
    if (minutes < 60) {
      return `${minutes} ${labels.minutes}`
    }
    const hours = Math.floor(minutes / 60)
    const rest = minutes % 60
    if (rest === 0) {
      return `${hours} ${labels.hours}`
    }
    return `${hours} ${labels.hours} ${rest} ${labels.minutes}`
  }

  const hours = Number(course?.duration_hours || 0)
  if (hours > 0) {
    return `${hours} ${labels.hours}`
  }

  return `0 ${labels.minutes}`
}
