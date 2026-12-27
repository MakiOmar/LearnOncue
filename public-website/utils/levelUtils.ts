/**
 * Get the appropriate level name based on the current locale
 * @param level - The level object with name, name_ar, and name_en properties
 * @returns The localized level name
 */
export function getLocalizedLevelName(level: any, locale = 'ar'): string {
  if (!level) return ''

  if (locale === 'en') {
    return level.name_en || level.name || level.name_ar || ''
  }

  return level.name_ar || level.name || level.name_en || ''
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

