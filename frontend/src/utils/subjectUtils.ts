import { localizedName } from '@/utils/format'

/**
 * Get the appropriate subject name based on the current locale
 * @param subject - The subject object with a resolved name
 * @returns The localized subject name
 */
export function getLocalizedSubjectName(subject: any): string {
  return localizedName(subject)
}

/**
 * Get the subject display name with code if available
 * @param subject - The subject object
 * @returns The localized subject name with optional code
 */
export function getSubjectDisplayName(subject: any): string {
  const name = getLocalizedSubjectName(subject)
  const code = subject?.code

  if (code) {
    return `${name} (${code})`
  }

  return name
}
