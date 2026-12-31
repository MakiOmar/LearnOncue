import { i18n } from '@/i18n'
import { rules, type Rule } from '@/composables/useFormErrors'
import { courseTranslationsPayload, omitKeys, translationField } from '@/utils/translationPayload'

const t = (key: string, params: Record<string, unknown> = {}) => i18n.global.t(key, params)

export type CourseFields = {
  title: string
  title_en: string
  description_en: string
  slug: string
  description: string
  instructor_id: number | ''
  school_type_id: number | ''
  educational_stage_id: number | ''
  level_id: number | ''
  subject_id: number | ''
  language_code: string
  educational_path_ids: number[]
  pricing_type: string
  checkout_methods: string
  price: number | string
  sale_price: number | string | null
  status: string
  duration_hours: number | string | null
  is_featured: boolean
  thumbnail: string
  cover_image: string
  thumbnail_alt: string
}

export const blankCourse = (language = 'ar'): CourseFields => ({
  title: '',
  title_en: '',
  description_en: '',
  slug: '',
  description: '',
  instructor_id: '',
  school_type_id: '',
  educational_stage_id: '',
  level_id: '',
  subject_id: '',
  language_code: language,
  educational_path_ids: [],
  pricing_type: 'free',
  checkout_methods: 'manual',
  price: 0,
  sale_price: '',
  status: 'draft',
  duration_hours: null,
  is_featured: false,
  thumbnail: '',
  cover_image: '',
  thumbnail_alt: '',
})

export const courseFields = (course: any): CourseFields => ({
  title: translationField(course, 'ar', 'title') || course.title || '',
  title_en: translationField(course, 'en', 'title'),
  slug: course.slug || '',
  description: translationField(course, 'ar', 'description') || course.description || '',
  description_en: translationField(course, 'en', 'description'),
  instructor_id: course.instructor_id || '',
  school_type_id: course.school_type_id || '',
  educational_stage_id: course.educational_stage_id || '',
  level_id: course.level_id || '',
  subject_id: course.subject_id || '',
  language_code: course.language_code || '',
  educational_path_ids: (course.educational_paths || []).map((path: any) => path.id),
  pricing_type: course.pricing_type || 'free',
  checkout_methods: course.checkout_methods || 'manual',
  price: course.price ?? 0,
  sale_price: course.sale_price ?? '',
  status: course.status || 'draft',
  duration_hours: course.duration_hours ?? null,
  is_featured: !!course.is_featured,
  thumbnail: course.thumbnail || '',
  cover_image: course.cover_image || '',
  thumbnail_alt: course.thumbnail_alt || '',
})

export const courseSchema = (form: CourseFields, isTeacher: boolean): Record<string, Rule[]> => ({
  title: [rules.required, rules.maxLength(255)],
  slug: [rules.maxLength(255)],
  ...(isTeacher ? {} : { instructor_id: [rules.required] }),
  language_code: [rules.required],
  school_type_id: [rules.required],
  educational_stage_id: [rules.required],
  level_id: [rules.required],
  subject_id: [rules.required],
  pricing_type: [rules.required],
  ...(form.pricing_type === 'free' ? {} : {
    price: [rules.required, (value) => (Number(value) > 0 ? undefined : t('courses.paid_price_required'))],
    sale_price: [(value, values) => {
      if (value === null || value === undefined || String(value).trim() === '') return undefined
      if (Number.isNaN(Number(value)) || Number(value) < 0) return t('validation.min_value', { min: 0 })
      if (Number(value) > 0 && Number(value) >= Number(values.price)) return t('courses.sale_price_below_price')
      return undefined
    }],
  }),
  duration_hours: [rules.integer, rules.min(0)],
  status: [rules.required],
})

export const coursePayload = <T extends CourseFields>(
  form: T,
  activeLocales: string[] = ['ar', 'en'],
) => {
  const translations = courseTranslationsPayload(
    {
      title: form.title.trim(),
      description: form.description || '',
      title_en: activeLocales.includes('en') ? form.title_en : undefined,
      description_en: activeLocales.includes('en') ? form.description_en : undefined,
    },
    activeLocales,
  )

  return {
    ...omitKeys(form as Record<string, unknown>, ['title', 'title_en', 'description', 'description_en']),
    slug: form.slug || null,
    price: form.pricing_type === 'free' ? 0 : Number(form.price),
    sale_price: form.pricing_type === 'free' || form.sale_price === '' || form.sale_price === null ? null : Number(form.sale_price),
    checkout_methods: form.pricing_type === 'free' ? 'manual' : (form.checkout_methods || 'manual'),
    duration_hours: Number(form.duration_hours) || 0,
    ...(translations ? { translations } : {}),
  }
}
