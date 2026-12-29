import { describe, expect, it } from 'vitest'
import {
  buildNestedTranslations,
  contentTranslationsPayload,
  courseTranslationsPayload,
  namedTranslationsPayload,
  quizOptionTranslationsPayload,
  singleLocaleTranslationsPayload,
  translationField,
} from './translationPayload'

describe('translationPayload', () => {
  it('omits empty locales from nested payload', () => {
    const result = courseTranslationsPayload({
      title: 'Arabic title',
      description: 'Body',
      title_en: '',
      description_en: '',
    })

    expect(result).toEqual({
      ar: { title: 'Arabic title', description: 'Body' },
    })
  })

  it('includes both locales when english fields are set', () => {
    const result = contentTranslationsPayload({
      title_ar: 'عنوان',
      title_en: 'Title EN',
      description_en: 'Desc',
    })

    expect(result?.en?.title).toBe('Title EN')
    expect(result?.ar?.title).toBe('عنوان')
  })

  it('returns undefined when all fields empty', () => {
    expect(buildNestedTranslations({ ar: { title: '' }, en: { title: '  ' } })).toBeUndefined()
  })

  it('builds quiz option translations', () => {
    const result = quizOptionTranslationsPayload({ option_text: 'نعم', option_text_en: 'Yes' })
    expect(result?.en?.option_text).toBe('Yes')
    expect(result?.ar?.option_text).toBe('نعم')
  })

  it('sends explicit empties for single-locale settings saves', () => {
    const result = singleLocaleTranslationsPayload(
      'en',
      { site_name: '', site_tagline: 'Tag', hero_title: '', hero_subtitle: '', footer_text: '' },
      ['ar', 'en'],
    )
    expect(result).toEqual({
      en: { site_name: '', site_tagline: 'Tag', hero_title: '', hero_subtitle: '', footer_text: '' },
    })
    expect(singleLocaleTranslationsPayload('fr', { site_name: 'x' }, ['ar', 'en'])).toBeUndefined()
  })

  it('reads named fields from the translations map', () => {
    const record = { translations: { ar: { name: 'رياضيات' }, en: { name: 'Math' } } }
    expect(translationField(record, 'ar', 'name')).toBe('رياضيات')
    expect(namedTranslationsPayload({ name_ar: 'رياضيات', name_en: 'Math' })?.en?.name).toBe('Math')
  })
})
