import { getCurrentLocale } from '@/i18n'

/**
 * Get the appropriate educational path name based on the current locale
 * @param path - The educational path object with name, name_ar, and name_en properties
 * @returns The localized educational path name
 */
export function getLocalizedEducationalPathName(path: any): string {
  if (!path) return ''
  
  const locale = getCurrentLocale()
  
  // For Arabic locale, prefer name_ar, fallback to name_en, then name
  if (locale === 'ar') {
    return path.name_ar || path.name_en || path.name || ''
  }
  
  // For English locale, prefer name_en, fallback to name_ar, then name
  return path.name_en || path.name_ar || path.name || ''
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
    return `${name} (${stage.name})`
  }
  
  return name
}
