/**
 * Get the appropriate level name from the API-resolved field
 * @param level - The level object with a resolved name
 * @returns The localized level name
 */
export function getLocalizedLevelName(level: any, _locale = 'ar'): string {
  if (!level) return ''
  return typeof level.name === 'string' ? level.name : ''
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
