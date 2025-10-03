import { getCurrentLocale } from '@/i18n'

/**
 * Get the appropriate level name based on the current locale
 * @param level - The level object with name, name_ar, and name_en properties
 * @returns The localized level name
 */
export function getLocalizedLevelName(level: any): string {
  if (!level) return ''
  
  const locale = getCurrentLocale()
  
  // For Arabic locale, prefer name_ar, fallback to name_en, then name
  if (locale === 'ar') {
    return level.name_ar || level.name_en || level.name || ''
  }
  
  // For English locale, prefer name_en, fallback to name_ar, then name
  return level.name_en || level.name_ar || level.name || ''
}

/**
 * Get the level display name with number
 * @param level - The level object
 * @returns The localized level name with number
 */
export function getLevelDisplayName(level: any): string {
  const name = getLocalizedLevelName(level)
  const number = level?.level_number
  
  if (number) {
    return `${name} (${number})`
  }
  
  return name
}
