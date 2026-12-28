import { localizedName } from '@/utils/format'

/**
 * Get the appropriate educational stage name based on the current locale
 * @param stage - The educational stage object with a resolved name
 * @returns The localized educational stage name
 */
export function getLocalizedEducationalStageName(stage: any): string {
  return localizedName(stage)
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
