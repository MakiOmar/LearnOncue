<template>
  <div>
    <PageHeader :title="$t('content.title')" :subtitle="$t('content.manage_educational_content')">
      <template #actions>
        <button type="button" class="btn-primary" @click="startCreate">
          <PlusIcon class="h-5 w-5" aria-hidden="true" />{{ $t('content.add_content') }}
        </button>
      </template>
    </PageHeader>

    <FilterBar
      v-model:search="search"
      :search-label="$t('content.search_content_placeholder')"
      :searching="loading"
      :chips="chips"
      :count="total"
      @clear="clear"
      @remove="removeFilter"
    >
      <FilterSelect v-model="filters.subject_id" :label="$t('content.subject')" :options="subjectOptions" :all-label="$t('content.all_subjects')" />
      <FilterSelect v-model="filters.educational_stage_id" :label="$t('content.educational_stage')" :options="stageOptions" />
      <FilterSelect v-model="filters.status" :label="$t('common.status')" :options="statusOptions" />
    </FilterBar>

    <DataTable v-model:sort="sort" :columns="columns" :rows="rows" :loading="loading" :error="error" @retry="load">
      <template #empty>
        <EmptyState :variant="filtered ? 'no-results' : 'empty'" :entity="$t('ui.entities.content')" @clear="clear">
          <template v-if="!filtered" #action>
            <button type="button" class="btn-secondary" @click="startCreate">{{ $t('content.add_content') }}</button>
          </template>
        </EmptyState>
      </template>
      <template #cell-title="{ row }"><BilingualName :record="row" field="title" /></template>
      <template #cell-subject="{ row }">{{ localizedName(row.subject) || '—' }}</template>
      <template #cell-stage="{ row }">{{ localizedName(row.educational_stage) || '—' }}</template>
      <template #cell-teacher="{ row }">{{ row.teacher?.name || '—' }}</template>
      <template #cell-status="{ row }"><PublishChip :status="row.status" /></template>
      <template #cell-created_at="{ row }">{{ formatDate(row.created_at) }}</template>
      <template #actions="{ row }"><RowActions :label="localizedName(row, 'title')" :actions="actionsFor(row)" /></template>
      <template #footer><Pagination v-model:page="page" v-model:per-page="perPage" :last-page="lastPage" /></template>
    </DataTable>

    <FormDialog
      v-model="open"
      :title="editing ? $t('content.edit_content_title') : $t('content.create_new_content')"
      :saving="submitting"
      :submit-label="editing ? $t('common.update') : $t('common.create')"
      :errors="errors"
      @submit="save"
      @clear="clearError"
    >
      <div class="form-grid">
        <FormField v-slot="{ attrs }" name="title_ar" :label="$t('content.content_title_ar')" required :error="errors.title_ar">
          <input v-model="form.title_ar" v-bind="attrs" class="input-field" dir="rtl" lang="ar" />
        </FormField>
        <FormField v-if="isMultilingualSite" v-slot="{ attrs }" name="title_en" :label="$t('content.content_title_en')" :error="errors.title_en">
          <input v-model="form.title_en" v-bind="attrs" class="input-field" dir="ltr" lang="en" />
        </FormField>
        <FormField v-slot="{ attrs }" name="description_ar" :label="$t('content.description_ar')" :error="errors.description_ar">
          <textarea v-model="form.description_ar" v-bind="attrs" rows="3" class="form-textarea" dir="rtl" lang="ar" />
        </FormField>
        <FormField v-if="isMultilingualSite" v-slot="{ attrs }" name="description_en" :label="$t('content.description_en')" :error="errors.description_en">
          <textarea v-model="form.description_en" v-bind="attrs" rows="3" class="form-textarea" dir="ltr" lang="en" />
        </FormField>
        <FormField v-slot="{ attrs }" name="subject_id" :label="$t('content.subject')" required :error="errors.subject_id">
          <select v-model="form.subject_id" v-bind="attrs" class="form-select">
            <option value="">{{ $t('content.select_subject') }}</option>
            <option v-for="item in subjects" :key="item.id" :value="item.id">{{ localizedName(item) }}</option>
          </select>
        </FormField>
        <FormField v-slot="{ attrs }" name="educational_stage_id" :label="$t('content.educational_stage')" required :error="errors.educational_stage_id">
          <select v-model="form.educational_stage_id" v-bind="attrs" class="form-select">
            <option value="">{{ $t('courses.select_stage') }}</option>
            <option v-for="item in stages" :key="item.id" :value="item.id">{{ localizedName(item) }}</option>
          </select>
        </FormField>
        <FormField v-if="!isTeacher" v-slot="{ attrs }" name="teacher_id" :label="$t('content.teacher')" :error="errors.teacher_id">
          <select v-model="form.teacher_id" v-bind="attrs" class="form-select">
            <option value="">{{ $t('content.current_user') }}</option>
            <option v-for="user in teacherOptions" :key="user.id" :value="user.id">{{ user.name }}</option>
          </select>
        </FormField>
        <FormField v-slot="{ attrs }" name="teaching_language" :label="$t('content.teaching_language')" required :error="errors.teaching_language">
          <select v-model="form.teaching_language" v-bind="attrs" class="form-select">
            <option v-for="option in languageOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
        </FormField>
        <FormField v-slot="{ attrs }" name="status" :label="$t('common.status')" required :error="errors.status">
          <select v-model="form.status" v-bind="attrs" class="form-select">
            <option v-for="option in statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
        </FormField>
        <FormField v-slot="{ attrs }" name="duration" :label="$t('content.duration_minutes')" :error="errors.duration">
          <input v-model="form.duration" v-bind="attrs" type="number" min="0" max="1440" class="input-field" />
        </FormField>
        <FormField v-slot="{ attrs }" class="form-grid-full" name="video_url" :label="$t('content.video_url')" :error="errors.video_url">
          <input v-model="form.video_url" v-bind="attrs" type="url" dir="ltr" class="input-field" :placeholder="$t('content.video_url_placeholder')" />
        </FormField>
        <fieldset class="form-grid-full">
          <legend class="form-label">{{ $t('content.thumbnail') }}</legend>
          <FileUpload v-model="form.thumbnail_url" accept=".jpg,.jpeg,.png,.webp" accepted-formats="JPG, PNG, WEBP" :max-size="10" show-url-input />
          <p v-if="errors.thumbnail_url" class="form-error">{{ errors.thumbnail_url }}</p>
        </fieldset>
      </div>
    </FormDialog>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { activeSiteLocaleCodes, isMultilingualSite, useSiteLanguages } from '@/composables/useSiteLanguages'
import { useI18n } from 'vue-i18n'
import { useRoute } from 'vue-router'
import { PencilSquareIcon, PlusIcon, TrashIcon } from '@heroicons/vue/24/outline'
import EmptyState from '@/components/EmptyState.vue'
import BilingualName from '@/components/base/BilingualName.vue'
import DataTable, { type Column } from '@/components/base/DataTable.vue'
import FilterBar from '@/components/base/FilterBar.vue'
import FilterSelect from '@/components/base/FilterSelect.vue'
import FormDialog from '@/components/base/FormDialog.vue'
import FormField from '@/components/base/FormField.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import Pagination from '@/components/base/Pagination.vue'
import PublishChip from '@/components/base/PublishChip.vue'
import RowActions, { type RowAction } from '@/components/base/RowActions.vue'
import FileUpload from '@/components/shared/FileUpload.vue'
import { apiErrorMessage, rules, useFormErrors, type Rule } from '@/composables/useFormErrors'
import { filterChips, useListQuery } from '@/composables/useListQuery'
import { toOptions, useLookup } from '@/composables/useReferenceCrud'
import { confirmDelete } from '@/composables/useSwal'
import { useToast } from '@/composables/useToast'
import { contentAPI, educationalStagesAPI, subjectsAPI, usersAPI } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { formatDate, localizedName } from '@/utils/format'
import { contentTranslationsPayload, omitKeys, translationField } from '@/utils/translationPayload'

const { t } = useI18n()
const { showToast } = useToast()
const { loadLanguages } = useSiteLanguages()

onMounted(() => {
  void loadLanguages()
})
const { items: subjects } = useLookup(subjectsAPI.getAll)
const { items: stages } = useLookup(educationalStagesAPI.getAll)
const auth = useAuthStore()
const isTeacher = useRoute().path.startsWith('/teacher')
const { items: teachers } = useLookup(() =>
  isTeacher ? Promise.resolve({ data: [] }) : usersAPI.getAll({ role: 'teacher', per_page: 100, sort_by: 'name', sort_order: 'asc' }),
)

const { search, filters, page, perPage, sort, rows, total, lastPage, loading, error, filtered, load, clear, removeFilter } = useListQuery({
  filters: { subject_id: '', educational_stage_id: '', status: '' },
  fetch: contentAPI.getAll,
  sortable: ['status', 'created_at'],
})

const subjectOptions = computed(() => toOptions(subjects.value))
const stageOptions = computed(() => toOptions(stages.value))
const statusOptions = computed(() => ['draft', 'published', 'archived'].map((value) => ({ value, label: t(`common.${value}`) })))
const chips = computed(() =>
  filterChips(filters, {
    subject_id: [t('content.subject'), subjectOptions.value],
    educational_stage_id: [t('content.educational_stage'), stageOptions.value],
    status: [t('common.status'), statusOptions.value],
  }),
)

const columns = computed<Column[]>(() => [
  { key: 'title', label: t('content.content_title') },
  { key: 'subject', label: t('content.subject') },
  { key: 'stage', label: t('content.educational_stage'), hideBelowLg: true },
  { key: 'teacher', label: t('content.teacher'), hideBelowLg: true },
  { key: 'status', label: t('common.status'), sortable: true },
  { key: 'created_at', label: t('common.created_at'), sortable: true, hideBelowLg: true },
])

const blank = () => ({
  title_ar: '',
  title_en: '',
  description_ar: '',
  description_en: '',
  subject_id: '' as number | '',
  educational_stage_id: '' as number | '',
  teacher_id: '' as number | '',
  teaching_language: 'Arabic',
  status: 'draft',
  duration: '' as number | string,
  video_url: '',
  thumbnail_url: '',
})

const open = ref(false)
const submitting = ref(false)
const editing = ref<any>(null)
const form = ref(blank())
const { errors, validate, clearError, applyServerErrors } = useFormErrors()

const teacherOptions = computed(() => {
  const current = editing.value?.teacher
  return current && !teachers.value.some((user) => user.id === current.id) ? [current, ...teachers.value] : teachers.value
})
const languageOptions = computed(() => {
  const options = ['Arabic', 'English', 'French'].map((value) => ({ value, label: t(`content.language_${value.toLowerCase()}`) }))
  const current = form.value.teaching_language
  return options.some((option) => option.value === current) ? options : [...options, { value: current, label: current }]
})

const startCreate = () => {
  editing.value = null
  form.value = { ...blank(), subject_id: filters.subject_id ? Number(filters.subject_id) : '' }
  clearError()
  open.value = true
}

const startEdit = (item: any) => {
  editing.value = item
  form.value = {
    title_ar: translationField(item, 'ar', 'title') || item.title || '',
    title_en: translationField(item, 'en', 'title'),
    description_ar: translationField(item, 'ar', 'description') || item.description || '',
    description_en: translationField(item, 'en', 'description'),
    subject_id: item.subject_id || '',
    educational_stage_id: item.educational_stage_id || '',
    teacher_id: item.teacher_id || '',
    teaching_language: item.teaching_language || 'Arabic',
    status: item.status || 'draft',
    duration: item.duration ? Math.round(item.duration / 60) : '',
    video_url: item.video_url || '',
    thumbnail_url: item.thumbnail_url || '',
  }
  clearError()
  open.value = true
}

const urlRule: Rule = (value) => (value && !/^https?:\/\/\S+$/i.test(String(value).trim()) ? t('validation.url_format') : undefined)

const save = async () => {
  if (submitting.value) return
  const valid = validate(form.value, {
    title_ar: [rules.required, rules.maxLength(255)],
    title_en: [rules.maxLength(255)],
    description_ar: [rules.maxLength(5000)],
    description_en: [rules.maxLength(5000)],
    subject_id: [rules.required],
    educational_stage_id: [rules.required],
    duration: [rules.integer, rules.min(0), (value) => (Number(value) > 1440 ? t('validation.max_value', { max: 1440 }) : undefined)],
    video_url: [urlRule, rules.maxLength(255)],
  })
  if (!valid) return
  submitting.value = true
  const { teacher_id, duration, ...rest } = form.value
  const translations = contentTranslationsPayload(form.value, activeSiteLocaleCodes())
  const payload = {
    ...omitKeys(rest, ['title', 'title_ar', 'title_en', 'description', 'description_ar', 'description_en']),
    video_url: rest.video_url.trim() || null,
    thumbnail_url: rest.thumbnail_url || null,
    duration:
      duration === ''
        ? null
        : editing.value?.duration && Math.round(editing.value.duration / 60) === Number(duration)
          ? editing.value.duration
          : Number(duration) * 60,
    ...(isTeacher ? {} : { teacher_id: teacher_id || auth.user?.id }),
    ...(translations ? { translations } : {}),
  }
  try {
    if (editing.value) await contentAPI.update(editing.value.id, payload)
    else await contentAPI.create(payload)
    showToast(t(editing.value ? 'content.content_updated' : 'content.content_created'), 'success')
    open.value = false
    load()
  } catch (error) {
    if (!applyServerErrors(error)) showToast(apiErrorMessage(error), 'error')
  } finally {
    submitting.value = false
  }
}

const deleteContent = async (item: any) => {
  if (!(await confirmDelete(localizedName(item, 'title')))) return
  try {
    await contentAPI.delete(item.id)
    showToast(t('content.content_deleted'), 'success')
    load()
  } catch (error: any) {
    showToast(apiErrorMessage(error), 'error')
  }
}

const actionsFor = (row: any): RowAction[] => [
  { key: 'edit', label: t('common.edit'), icon: PencilSquareIcon, onSelect: () => startEdit(row) },
  { key: 'delete', label: t('common.delete'), icon: TrashIcon, danger: true, onSelect: () => deleteContent(row) },
]
</script>
