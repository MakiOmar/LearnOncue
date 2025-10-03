import { getCurrentLocale } from '@/i18n'

/**
 * Get the appropriate subject name based on the current locale
 * @param subject - The subject object with name, name_ar, and name_en properties
 * @returns The localized subject name
 */
export function getLocalizedSubjectName(subject: any): string {
  if (!subject) return ''
  
  const locale = getCurrentLocale()
  
  // For Arabic locale, prefer name_ar, fallback to name_en, then name
  if (locale === 'ar') {
    return subject.name_ar || subject.name_en || subject.name || ''
  }
  
  // For English locale, prefer name_en, fallback to name_ar, then name
  return subject.name_en || subject.name_ar || subject.name || ''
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
