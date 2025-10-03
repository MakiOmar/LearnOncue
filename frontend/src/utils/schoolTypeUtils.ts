import { getCurrentLocale } from '@/i18n'

/**
 * Get the appropriate school type name based on the current locale
 * @param schoolType - The school type object with name, name_ar, and name_en properties
 * @returns The localized school type name
 */
export function getLocalizedSchoolTypeName(schoolType: any): string {
  if (!schoolType) return ''
  
  const locale = getCurrentLocale()
  
  // For Arabic locale, prefer name_ar, fallback to name_en, then name
  if (locale === 'ar') {
    return schoolType.name_ar || schoolType.name_en || schoolType.name || ''
  }
  
  // For English locale, prefer name_en, fallback to name_ar, then name
  return schoolType.name_en || schoolType.name_ar || schoolType.name || ''
}

/**
 * Get the alternate school type name (the one not currently displayed)
 * @param schoolType - The school type object
 * @returns The alternate school type name
 */
export function getAlternateSchoolTypeName(schoolType: any): string {
  if (!schoolType) return ''
  
  const locale = getCurrentLocale()
  
  // For Arabic locale, return English name as alternate
  if (locale === 'ar') {
    return schoolType.name_en || schoolType.name || ''
  }
  
  // For English locale, return Arabic name as alternate
  return schoolType.name_ar || schoolType.name || ''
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
