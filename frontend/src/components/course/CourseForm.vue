<template>
  <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
    <div class="min-w-0 space-y-6 lg:col-span-2">
      <section class="card space-y-4">
        <h2 class="text-base font-semibold text-slate-900">{{ $t('courses.basic_information') }}</h2>
        <FormField v-slot="{ attrs }" name="title" :label="$t('courses.title')" required :error="errors.title">
          <input v-model="form.title" v-bind="attrs" class="input-field" :placeholder="$t('courses.title_placeholder')" @input="onTitle" />
        </FormField>
        <FormField v-slot="{ attrs }" name="slug" :label="$t('courses.slug')" :hint="slugHint" :error="errors.slug">
          <div class="flex flex-wrap gap-2">
            <input
              ref="slugInput"
              v-model="form.slug"
              v-bind="attrs"
              class="input-field min-w-48 flex-1"
              dir="ltr"
              :readonly="!slugEditable"
              :placeholder="$t('courses.slug_placeholder')"
              @blur="form.slug = slugify(form.slug)"
            />
            <button type="button" class="btn-secondary" @click="toggleSlug">
              {{ slugEditable ? $t('courses.auto_generate') : $t('courses.edit_slug_button') }}
            </button>
          </div>
        </FormField>
        <HtmlEditor v-if="editing" v-model="form.description" :label="$t('courses.description')" />
        <RichTextEditor v-else v-model="form.description" :label="$t('courses.description')" />
        <div v-if="isMultilingualSite" class="grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 md:grid-cols-2">
          <FormField v-slot="{ attrs }" name="title_en" :label="$t('content.content_title_en')" :error="errors.title_en">
            <input v-model="form.title_en" v-bind="attrs" class="input-field" dir="ltr" lang="en" />
          </FormField>
          <FormField v-slot="{ attrs }" name="description_en" :label="$t('content.description_en')" :error="errors.description_en">
            <textarea v-model="form.description_en" v-bind="attrs" class="form-textarea min-h-24" dir="ltr" lang="en" />
          </FormField>
        </div>
      </section>

      <section class="card space-y-4">
        <h2 class="text-base font-semibold text-slate-900">{{ $t('courses.course_details') }}</h2>
        <div class="form-grid">
          <FormField v-if="!isTeacher" v-slot="{ attrs }" name="instructor_id" :label="$t('courses.instructor')" required :error="errors.instructor_id">
            <select v-model="form.instructor_id" v-bind="attrs" class="form-select">
              <option value="">{{ $t('courses.select_instructor') }}</option>
              <option v-for="user in instructorOptions" :key="user.id" :value="user.id">{{ user.name }}</option>
            </select>
          </FormField>
          <FormField v-slot="{ attrs }" name="language_code" :label="$t('courses.language')" required :error="errors.language_code">
            <select v-model="form.language_code" v-bind="attrs" class="form-select">
              <option value="">{{ $t('courses.select_language') }}</option>
              <option v-for="language in languages" :key="language.code" :value="language.code">{{ language.native_name || language.name }}</option>
            </select>
          </FormField>
          <FormField v-slot="{ attrs }" name="school_type_id" :label="$t('courses.school_type')" required :error="errors.school_type_id">
            <select v-model="form.school_type_id" v-bind="attrs" class="form-select" @change="resetFrom('school')">
              <option value="">{{ $t('courses.select_school_type') }}</option>
              <option v-for="item in schoolTypes" :key="item.id" :value="item.id">{{ localizedName(item) }}</option>
            </select>
          </FormField>
          <FormField
            v-slot="{ attrs }"
            name="educational_stage_id"
            :label="$t('courses.educational_stage')"
            required
            :hint="form.school_type_id ? undefined : $t('courses.select_school_type_first')"
            :error="errors.educational_stage_id"
          >
            <select v-model="form.educational_stage_id" v-bind="attrs" class="form-select" :disabled="!form.school_type_id" @change="resetFrom('stage')">
              <option value="">{{ $t('courses.select_stage') }}</option>
              <option v-for="item in stages" :key="item.id" :value="item.id">{{ localizedName(item) }}</option>
            </select>
          </FormField>
          <FormField
            v-slot="{ attrs }"
            name="level_id"
            :label="$t('courses.level')"
            required
            :hint="form.educational_stage_id ? undefined : $t('courses.select_stage_first')"
            :error="errors.level_id"
          >
            <select v-model="form.level_id" v-bind="attrs" class="form-select" :disabled="!form.educational_stage_id" @change="resetFrom('level')">
              <option value="">{{ $t('courses.select_level') }}</option>
              <option v-for="item in levels" :key="item.id" :value="item.id">{{ localizedName(item) }}</option>
            </select>
          </FormField>
          <FormField
            v-slot="{ attrs }"
            name="subject_id"
            :label="$t('courses.subject')"
            required
            :hint="form.level_id ? undefined : $t('courses.select_level_first')"
            :error="errors.subject_id"
          >
            <select v-model="form.subject_id" v-bind="attrs" class="form-select" :disabled="!form.level_id">
              <option value="">{{ $t('courses.select_subject') }}</option>
              <option v-for="item in subjects" :key="item.id" :value="item.id">{{ localizedName(item) }}</option>
            </select>
          </FormField>
          <fieldset v-if="paths.length" class="form-grid-full">
            <legend class="form-label">{{ $t('courses.educational_paths') }} <span class="text-xs font-normal text-slate-600">({{ $t('common.optional') }})</span></legend>
            <CheckboxField :model-value="!form.educational_path_ids.length" :label="$t('courses.all_paths')" @update:model-value="form.educational_path_ids = []" />
            <div class="flex flex-wrap gap-x-6">
              <label v-for="path in paths" :key="path.id" class="inline-flex min-h-10 cursor-pointer items-center gap-2 text-sm text-slate-800">
                <input v-model="form.educational_path_ids" type="checkbox" class="form-checkbox" :value="path.id" />
                {{ localizedName(path) }}
              </label>
            </div>
            <p class="form-help">{{ $t('courses.educational_paths_help') }}</p>
          </fieldset>
        </div>
      </section>
    </div>

    <aside class="card min-w-0 space-y-4 lg:sticky lg:top-20">
      <h2 class="text-base font-semibold text-slate-900">{{ $t('courses.pricing_status') }}</h2>
      <FormField v-slot="{ attrs }" name="status" :label="$t('common.status')" required :error="errors.status">
        <select v-model="form.status" v-bind="attrs" class="form-select">
          <option v-for="status in ['draft', 'published', 'archived']" :key="status" :value="status">{{ $t(`common.${status}`) }}</option>
        </select>
      </FormField>
      <FormField v-slot="{ attrs }" name="pricing_type" :label="$t('courses.pricing_type')" required :error="errors.pricing_type">
        <select v-model="form.pricing_type" v-bind="attrs" class="form-select">
          <option v-for="type in ['free', 'paid']" :key="type" :value="type">{{ $t(`courses.${type}`) }}</option>
        </select>
      </FormField>
      <FormField v-if="form.pricing_type !== 'free'" v-slot="{ attrs }" name="checkout_methods" :label="$t('courses.checkout_methods')" :error="errors.checkout_methods">
        <select v-model="form.checkout_methods" v-bind="attrs" class="form-select">
          <option value="manual">{{ $t('courses.checkout_manual') }}</option>
          <option value="fawry">{{ $t('courses.checkout_fawry') }}</option>
          <option value="both">{{ $t('courses.checkout_both') }}</option>
        </select>
      </FormField>
      <FormField v-if="form.pricing_type !== 'free'" v-slot="{ attrs }" name="price" :label="$t('courses.price')" required :error="errors.price">
        <input v-model="form.price" v-bind="attrs" type="number" min="0.01" step="0.01" class="input-field" :placeholder="$t('courses.price_placeholder')" />
      </FormField>
      <FormField v-if="form.pricing_type !== 'free'" v-slot="{ attrs }" name="sale_price" :label="$t('courses.sale_price')" :error="errors.sale_price">
        <input v-model="form.sale_price" v-bind="attrs" type="number" min="0" step="0.01" class="input-field" :placeholder="$t('courses.sale_price_placeholder')" />
      </FormField>
      <FormField v-slot="{ attrs }" name="duration_hours" :label="$t('courses.duration_hours')" :error="errors.duration_hours">
        <input v-model="form.duration_hours" v-bind="attrs" type="number" min="0" step="1" class="input-field" placeholder="10" />
      </FormField>
      <CheckboxField v-if="!isTeacher" v-model="form.is_featured" name="is_featured" :label="$t('courses.featured')" />
    </aside>
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue'
import { isMultilingualSite, useSiteLanguages } from '@/composables/useSiteLanguages'
import { useI18n } from 'vue-i18n'
import CheckboxField from '@/components/base/CheckboxField.vue'
import FormField from '@/components/base/FormField.vue'
import RichTextEditor from '@/components/base/RichTextEditor.vue'
import HtmlEditor from '@/components/HtmlEditor.vue'
import type { CourseFields } from '@/composables/useCourseForm'
import { useLookup } from '@/composables/useReferenceCrud'
import api, { educationalPathsAPI, educationalStagesAPI, levelsAPI, schoolTypesAPI, subjectsAPI, usersAPI } from '@/services/api'
import { localizedName } from '@/utils/format'
import { publicSiteUrl } from '@/utils/publicSite'
import { slugify } from '@/utils/slug'

const form = defineModel<CourseFields>({ required: true })
const props = defineProps<{ errors: Record<string, string>; isTeacher: boolean; editing?: boolean; instructor?: any }>()
const { t } = useI18n()

const { items: instructors } = useLookup(() =>
  props.isTeacher ? Promise.resolve({ data: [] }) : usersAPI.getAll({ role: 'teacher', per_page: 100, sort_by: 'name', sort_order: 'asc' }),
)
const { items: schoolTypes } = useLookup(schoolTypesAPI.getAll)
const { items: allStages } = useLookup(educationalStagesAPI.getAll)
const { items: allLevels } = useLookup(levelsAPI.getAll)
const { items: allSubjects } = useLookup(subjectsAPI.getAll)
const { items: allPaths } = useLookup(educationalPathsAPI.getAll)
const { items: languages } = useLookup(() => api.get('/languages'))
const { loadLanguages } = useSiteLanguages()

onMounted(() => {
  void loadLanguages()
})

const withCurrent = (list: any[], all: any[], id: number | '') =>
  id && !list.some((item) => item.id === Number(id)) ? [...list, ...all.filter((item) => item.id === Number(id))] : list

const instructorOptions = computed(() =>
  props.instructor && !instructors.value.some((user) => user.id === props.instructor.id) ? [props.instructor, ...instructors.value] : instructors.value,
)
const stages = computed(() =>
  withCurrent(
    allStages.value.filter((stage) => stage.school_types?.some((type: any) => type.id === Number(form.value.school_type_id))),
    allStages.value,
    form.value.educational_stage_id,
  ),
)
const levels = computed(() =>
  withCurrent(allLevels.value.filter((level) => level.educational_stage_id === Number(form.value.educational_stage_id)), allLevels.value, form.value.level_id),
)
const inLevel = (item: any) => item.levels?.some((level: any) => level.id === Number(form.value.level_id))
const subjects = computed(() => withCurrent(allSubjects.value.filter(inLevel), allSubjects.value, form.value.subject_id))
const paths = computed(() => (form.value.level_id ? allPaths.value.filter(inLevel) : []))

const resetFrom = (level: 'school' | 'stage' | 'level') => {
  if (level === 'school') form.value.educational_stage_id = ''
  if (level !== 'level') form.value.level_id = ''
  form.value.subject_id = ''
  form.value.educational_path_ids = []
}

const slugEditable = ref(false)
const autoSlug = ref(!props.editing)
const slugInput = ref<HTMLInputElement | null>(null)
const onTitle = () => {
  if (autoSlug.value) form.value.slug = slugify(form.value.title)
}
const toggleSlug = async () => {
  slugEditable.value = !slugEditable.value
  autoSlug.value = !slugEditable.value
  if (slugEditable.value) {
    await nextTick()
    slugInput.value?.focus()
  } else {
    form.value.slug = slugify(form.value.title)
  }
}
const slugHint = computed(() => {
  if (!form.value.slug) return t('courses.slug_help')
  const url = new URL(publicSiteUrl('/courses/'), window.location.origin).href
  return `${t('courses.slug_preview')}: ${url}${form.value.slug}`
})
</script>
