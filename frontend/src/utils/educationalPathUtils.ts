import { localizedName } from '@/utils/format'

/**
 * Get the appropriate educational path name based on the current locale
 * @param path - The educational path object with a resolved name
 * @returns The localized educational path name
 */
export function getLocalizedEducationalPathName(path: any): string {
  return localizedName(path)
}

/**
 * Get the educational path display name with stage info if available
 * @param path - The educational path object
 * @returns The localized educational path name with optional stage info
 */
export function getEducationalPathDisplayName(path: any): string {
  const name = getLocalizedEducationalPathName(path)
  const stage = path?.educational_stage

  if (stage) {
    return `${name} (${localizedName(stage)})`
  }

  return name
}
