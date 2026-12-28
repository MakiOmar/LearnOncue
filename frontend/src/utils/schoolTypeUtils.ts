import { localizedName } from '@/utils/format'
import { alternateTranslationField } from '@/utils/translationPayload'
import { getCurrentLocale } from '@/i18n'

/**
 * Get the appropriate school type name based on the current locale
 * @param schoolType - The school type object with a resolved name
 * @returns The localized school type name
 */
export function getLocalizedSchoolTypeName(schoolType: any): string {
  return localizedName(schoolType)
}

/**
 * Get the alternate school type name (the one not currently displayed)
 * @param schoolType - The school type object
 * @returns The alternate school type name
 */
export function getAlternateSchoolTypeName(schoolType: any): string {
  return alternateTranslationField(schoolType, 'name', getCurrentLocale())
}

/**
 * Get the school type display name with category if available
 * @param schoolType - The school type object
 * @returns The localized school type name with optional category
 */
export function getSchoolTypeDisplayName(schoolType: any): string {
  const name = getLocalizedSchoolTypeName(schoolType)
  const category = schoolType?.category

  if (category) {
    return `${name} (${category})`
  }

  return name
}
