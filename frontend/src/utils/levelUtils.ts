import { localizedName } from '@/utils/format'

/**
 * Get the appropriate level name based on the current locale
 * @param level - The level object with a resolved name
 * @returns The localized level name
 */
export function getLocalizedLevelName(level: any): string {
  return localizedName(level)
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
