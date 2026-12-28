import { rules, type Rule } from '@/composables/useFormErrors'
import { courseTranslationsPayload } from '@/utils/translationPayload'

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
  price: number | string
  status: string
  duration_hours: number | string | null
  is_featured: boolean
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
  price: 0,
  status: 'draft',
  duration_hours: null,
  is_featured: false,
})

export const courseFields = (course: any): CourseFields => ({
  title: course.title_ar || course.title || '',
  title_en: course.title_en || '',
  slug: course.slug || '',
  description: course.description_ar || course.description || '',
  description_en: course.description_en || '',
  instructor_id: course.instructor_id || '',
  school_type_id: course.school_type_id || '',
  educational_stage_id: course.educational_stage_id || '',
  level_id: course.level_id || '',
  subject_id: course.subject_id || '',
  language_code: course.language_code || '',
  educational_path_ids: (course.educational_paths || []).map((path: any) => path.id),
  pricing_type: course.pricing_type || 'free',
  price: course.price ?? 0,
  status: course.status || 'draft',
  duration_hours: course.duration_hours ?? null,
  is_featured: !!course.is_featured,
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
  ...(form.pricing_type === 'free' ? {} : { price: [rules.required, rules.min(0)] }),
  duration_hours: [rules.integer, rules.min(0)],
  status: [rules.required],
})

export const coursePayload = <T extends CourseFields>(
  form: T,
  activeLocales: string[] = ['ar', 'en'],
) => {
  const title = form.title.trim()
  const description = (form.description || '').replace(/ class="ql-[^"]*"/g, '')
  const title_en = form.title_en?.trim() || ''
  const description_en = (form.description_en || '').replace(/ class="ql-[^"]*"/g, '')
  const enActive = activeLocales.includes('en')
  const translations = courseTranslationsPayload(
    {
      title,
      description,
      title_en: enActive ? title_en : undefined,
      description_en: enActive ? description_en : undefined,
    },
    activeLocales,
  )

  return {
    ...form,
    title,
    title_ar: title,
    ...(enActive ? { title_en: title_en || null, description_en: description_en || null } : {}),
    slug: form.slug || null,
    price: form.pricing_type === 'free' ? 0 : Number(form.price),
    duration_hours: Number(form.duration_hours) || 0,
    description,
    description_ar: description,
    ...(translations ? { translations } : {}),
  }
}
