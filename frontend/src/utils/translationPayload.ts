export type TranslationLocalePayload = Record<string, string>

export type NestedTranslationsPayload = Record<string, TranslationLocalePayload>

const trimOptional = (value: unknown): string | undefined => {
  if (typeof value !== 'string') return undefined
  const trimmed = value.trim()
  return trimmed === '' ? undefined : trimmed
}

const stripEditorClasses = (value: unknown): string | undefined => {
  if (typeof value !== 'string') return undefined
  return value.replace(/ class="ql-[^"]*"/g, '')
}

export function translationMap(record: any): NestedTranslationsPayload {
  const map = record?.translations
  if (!map || typeof map !== 'object' || Array.isArray(map)) return {}
  return map as NestedTranslationsPayload
}

export function translationField(record: any, locale: string, field: string): string {
  const value = translationMap(record)[locale]?.[field]
  return typeof value === 'string' ? value : ''
}

export function alternateTranslationField(record: any, field: string, locale: string, locales = ['ar', 'en']): string {
  for (const code of locales) {
    if (code === locale) continue
    const value = translationField(record, code, field)
    if (value.trim() !== '') return value
  }
  return ''
}

/**
 * Build API `translations` object; omits empty locales and fields.
 */
export function buildNestedTranslations(
  byLocale: Partial<Record<string, TranslationLocalePayload | undefined>>,
  activeLocales: string[] = ['ar', 'en'],
): NestedTranslationsPayload | undefined {
  const out: NestedTranslationsPayload = {}

  for (const locale of activeLocales) {
    const fields = byLocale[locale]
    if (!fields) continue

    const cleaned: TranslationLocalePayload = {}
    for (const [key, value] of Object.entries(fields)) {
      const trimmed = trimOptional(value)
      if (trimmed !== undefined) cleaned[key] = trimmed
    }

    if (Object.keys(cleaned).length > 0) {
      out[locale] = cleaned
    }
  }

  return Object.keys(out).length > 0 ? out : undefined
}

export function namedTranslationsPayload(
  input: {
    name_ar?: string
    name_en?: string
    description_ar?: string
    description_en?: string
    description?: string
    symbol_ar?: string
    symbol?: string
  },
  fields: Array<'name' | 'description' | 'symbol'> = ['name'],
  activeLocales: string[] = ['ar', 'en'],
): NestedTranslationsPayload | undefined {
  const byLocale: Partial<Record<string, TranslationLocalePayload>> = {
    ar: {},
    en: {},
  }

  if (fields.includes('name')) {
    byLocale.ar!.name = input.name_ar || ''
    byLocale.en!.name = input.name_en || ''
  }
  if (fields.includes('description')) {
    byLocale.ar!.description = input.description_ar || ''
    byLocale.en!.description = input.description_en || ''
  }
  if (fields.includes('symbol')) {
    byLocale.ar!.symbol = input.symbol_ar || input.symbol || ''
    byLocale.en!.symbol = input.symbol || ''
  }

  return buildNestedTranslations(byLocale, activeLocales)
}

export function courseTranslationsPayload(
  input: {
    title: string
    description?: string
    title_en?: string
    description_en?: string
  },
  activeLocales: string[] = ['ar', 'en'],
): NestedTranslationsPayload | undefined {
  return buildNestedTranslations(
    {
      ar: {
        title: input.title,
        description: stripEditorClasses(input.description) || '',
      },
      en: {
        title: input.title_en || '',
        description: stripEditorClasses(input.description_en) || '',
      },
    },
    activeLocales,
  )
}

export function contentTranslationsPayload(
  input: {
    title_ar?: string
    title_en?: string
    description_ar?: string
    description_en?: string
  },
  activeLocales: string[] = ['ar', 'en'],
): NestedTranslationsPayload | undefined {
  return buildNestedTranslations(
    {
      ar: { title: input.title_ar || '', description: input.description_ar || '' },
      en: { title: input.title_en || '', description: input.description_en || '' },
    },
    activeLocales,
  )
}

export function lessonTranslationsPayload(
  input: {
    title: string
    description?: string
    content?: string
    title_en?: string
    description_en?: string
    content_en?: string
  },
  activeLocales: string[] = ['ar', 'en'],
): NestedTranslationsPayload | undefined {
  return buildNestedTranslations(
    {
      ar: {
        title: input.title,
        description: input.description || '',
        content: input.content || '',
      },
      en: {
        title: input.title_en || '',
        description: input.description_en || '',
        content: input.content_en || '',
      },
    },
    activeLocales,
  )
}

export function quizTranslationsPayload(
  input: {
    title: string
    description?: string
    title_en?: string
    description_en?: string
  },
  activeLocales: string[] = ['ar', 'en'],
): NestedTranslationsPayload | undefined {
  return buildNestedTranslations({
    ar: { title: input.title, description: input.description || '' },
    en: { title: input.title_en || '', description: input.description_en || '' },
  }, activeLocales)
}

export function quizQuestionTranslationsPayload(
  input: {
    question: string
    explanation?: string
    question_en?: string
    explanation_en?: string
  },
  activeLocales: string[] = ['ar', 'en'],
): NestedTranslationsPayload | undefined {
  return buildNestedTranslations({
    ar: { question: input.question, explanation: input.explanation || '' },
    en: { question: input.question_en || '', explanation: input.explanation_en || '' },
  }, activeLocales)
}

export function quizOptionTranslationsPayload(
  input: {
    option_text?: string
    option_text_en?: string
    explanation?: string | null
  },
  activeLocales: string[] = ['ar', 'en'],
): NestedTranslationsPayload | undefined {
  const explanation = input.explanation || ''
  return buildNestedTranslations({
    ar: { option_text: input.option_text || '', explanation },
    en: { option_text: input.option_text_en || '', explanation: input.option_text_en ? explanation : '' },
  }, activeLocales)
}

/**
 * Build API `translations` for a single locale edit. Sends explicit empty strings so clears persist.
 * Other locales are omitted so the backend merge leaves them untouched.
 */
export function singleLocaleTranslationsPayload(
  locale: string,
  fields: TranslationLocalePayload,
  activeLocales: string[],
): NestedTranslationsPayload | undefined {
  const code = locale.trim().toLowerCase()
  if (!code || !activeLocales.includes(code)) {
    return undefined
  }

  const cleaned: TranslationLocalePayload = {}
  for (const [key, value] of Object.entries(fields)) {
    cleaned[key] = typeof value === 'string' ? value.trim() : ''
  }

  return { [code]: cleaned }
}

export const SETTINGS_TRANSLATED_FIELD_KEYS = [
  'site_name',
  'site_tagline',
  'hero_title',
  'hero_subtitle',
  'footer_text',
] as const

export type SettingsTranslatedFieldKey = (typeof SETTINGS_TRANSLATED_FIELD_KEYS)[number]

export function settingsTranslationsPayload(
  input: {
    site_name_ar?: string
    site_name?: string
    site_tagline_ar?: string
    site_tagline?: string
    hero_title_ar?: string
    hero_title?: string
    hero_subtitle_ar?: string
    hero_subtitle?: string
    footer_text_ar?: string
    footer_text?: string
  },
  activeLocales: string[] = ['ar', 'en'],
): NestedTranslationsPayload | undefined {
  return buildNestedTranslations(
    {
      ar: {
        site_name: input.site_name_ar || '',
        site_tagline: input.site_tagline_ar || '',
        hero_title: input.hero_title_ar || '',
        hero_subtitle: input.hero_subtitle_ar || '',
        footer_text: input.footer_text_ar || '',
      },
      en: {
        site_name: input.site_name || '',
        site_tagline: input.site_tagline || '',
        hero_title: input.hero_title || '',
        hero_subtitle: input.hero_subtitle || '',
        footer_text: input.footer_text || '',
      },
    },
    activeLocales,
  )
}

export function omitKeys<T extends Record<string, unknown>>(record: T, keys: string[]): Omit<T, never> {
  const next = { ...record }
  for (const key of keys) {
    delete next[key]
  }
  return next
}
