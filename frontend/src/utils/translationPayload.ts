export type TranslationLocalePayload = Record<string, string>

export type NestedTranslationsPayload = Record<string, TranslationLocalePayload>

const trimOptional = (value: unknown): string | undefined => {
  if (typeof value !== 'string') return undefined
  const trimmed = value.trim()
  return trimmed === '' ? undefined : trimmed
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

export function courseTranslationsPayload(
  input: {
    title: string
    description?: string
    title_en?: string
    description_en?: string
  },
  activeLocales: string[] = ['ar', 'en'],
): NestedTranslationsPayload | undefined {
  const description = (input.description || '').replace(/ class="ql-[^"]*"/g, '')

  return buildNestedTranslations(
    {
      ar: {
        title: input.title,
        description,
      },
      en: {
        title: input.title_en,
        description: input.description_en,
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
      ar: { title: input.title_ar, description: input.description_ar },
      en: { title: input.title_en, description: input.description_en },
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
        description: input.description,
        content: input.content,
      },
      en: {
        title: input.title_en,
        description: input.description_en,
        content: input.content_en,
      },
    },
    activeLocales,
  )
}

export function quizTranslationsPayload(input: {
  title: string
  description?: string
  title_en?: string
  description_en?: string
}): NestedTranslationsPayload | undefined {
  return buildNestedTranslations({
    ar: { title: input.title, description: input.description },
    en: { title: input.title_en, description: input.description_en },
  })
}

export function quizQuestionTranslationsPayload(input: {
  question: string
  explanation?: string
  question_en?: string
  explanation_en?: string
}): NestedTranslationsPayload | undefined {
  return buildNestedTranslations({
    ar: { question: input.question, explanation: input.explanation },
    en: { question: input.question_en, explanation: input.explanation_en },
  })
}

export function quizOptionTranslationsPayload(input: {
  option_text?: string
  option_text_en?: string
}): NestedTranslationsPayload | undefined {
  return buildNestedTranslations({
    ar: { option_text: input.option_text },
    en: { option_text: input.option_text_en },
  })
}