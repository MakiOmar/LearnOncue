import { getCurrentLocale } from '@/i18n'

/**
 * Get the appropriate educational stage name based on the current locale
 * @param stage - The educational stage object with name, name_ar, and name_en properties
 * @returns The localized educational stage name
 */
export function getLocalizedEducationalStageName(stage: any): string {
  if (!stage) return ''
  
  const locale = getCurrentLocale()
  
  // For Arabic locale, prefer name_ar, fallback to name_en, then name
  if (locale === 'ar') {
    return stage.name_ar || stage.name_en || stage.name || ''
  }
  
  // For English locale, prefer name_en, fallback to name_ar, then name
  return stage.name_en || stage.name_ar || stage.name || ''
}

/**
 * Get the educational stage display name with age range if available
 * @param stage - The educational stage object
 * @returns The localized educational stage name with optional age range
 */
export function getEducationalStageDisplayName(stage: any): string {
  const name = getLocalizedEducationalStageName(stage)
  const ageMin = stage?.age_min
  const ageMax = stage?.age_max
  
  if (ageMin && ageMax) {
    return `${name} (${ageMin}-${ageMax})`
  } else if (ageMin) {
    return `${name} (${ageMin}+)`
  }
  
  return name
}
