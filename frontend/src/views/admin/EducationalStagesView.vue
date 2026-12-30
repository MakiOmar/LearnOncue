<template>
  <div>
    <PageHeader :title="$t('educational_stages.title')" :subtitle="$t('educational_stages.manage_stages_levels')">
      <template #actions>
        <button type="button" class="btn-primary" @click="createStage">
          <PlusIcon class="h-5 w-5" aria-hidden="true" />{{ $t('educational_stages.add_stage') }}
        </button>
      </template>
    </PageHeader>

    <FilterBar
      v-model:search="search"
      :search-label="$t('educational_stages.search_stages_placeholder')"
      :chips="chips"
      :count="count === null ? null : filtered.length"
      @clear="clearFilters"
      @remove="schoolTypeFilter = ''"
    >
      <FilterSelect v-model="schoolTypeFilter" :label="$t('school_types.title')" :options="schoolTypeOptions" :all-label="$t('educational_stages.all_school_types')" />
    </FilterBar>

    <DataTable :columns="columns" :rows="filtered" :loading="loading" :error="loadError" @retry="load">
      <template #empty>
        <EmptyState :variant="filtering ? 'no-results' : 'empty'" :entity="$t('ui.entities.stages')" @clear="clearFilters">
          <template v-if="!filtering" #action>
            <button type="button" class="btn-secondary" @click="createStage">{{ $t('educational_stages.add_stage') }}</button>
          </template>
        </EmptyState>
      </template>
      <template #cell-name="{ row }"><BilingualName :record="row" /></template>
      <template #cell-school_types="{ row }">
        <span class="text-slate-700">{{ (row.school_types || []).map((type: any) => localizedName(type)).join(', ') || '—' }}</span>
      </template>
      <template #cell-status="{ row }"><StatusChip :active="row.is_active" /></template>
      <template #actions="{ row }">
        <RowActions :label="localizedName(row)" :actions="actionsFor(row)" />
      </template>
    </DataTable>

    <FormDialog
      v-model="open"
      :title="editing ? $t('educational_stages.edit_educational_stage') : $t('educational_stages.create_new_stage')"
      :saving="saving"
      :errors="errors"
      @clear="clearError"
      @submit="save"
    >
      <div class="form-grid">
        <FormField v-slot="{ attrs }" name="name_ar" :label="$t('educational_stages.stage_name_ar')" required :error="errors.name_ar || errors.name">
          <input v-model="form.name_ar" v-bind="attrs" class="input-field" dir="rtl" lang="ar" />
        </FormField>
        <FormField v-slot="{ attrs }" name="name_en" :label="$t('educational_stages.stage_name_en')" :error="errors.name_en">
          <input v-model="form.name_en" v-bind="attrs" class="input-field" dir="ltr" lang="en" />
        </FormField>
        <FormField v-slot="{ attrs }" name="description_ar" :label="$t('ui.description_ar')" :error="errors.description_ar">
          <textarea v-model="form.description_ar" v-bind="attrs" class="form-textarea" rows="3" dir="rtl" lang="ar" />
        </FormField>
        <FormField v-slot="{ attrs }" name="description" :label="$t('ui.description_en')" :error="errors.description">
          <textarea v-model="form.description" v-bind="attrs" class="form-textarea" rows="3" dir="ltr" lang="en" />
        </FormField>
        <FormField v-slot="{ attrs }" name="order" :label="$t('educational_stages.order')" required :error="errors.order">
          <input v-model.number="form.order" v-bind="attrs" type="number" min="1" class="input-field" />
        </FormField>
        <div class="form-grid-full">
          <SettingsImageField
            v-model="form.image_url"
            :label="$t('educational_stages.card_image')"
            :help="$t('educational_stages.card_image_help')"
          />
        </div>
      </div>
      <RelationPicker
        v-model="form.school_type_ids"
        v-model:required="form.required_school_types"
        name="school_type_ids"
        :label="$t('educational_stages.available_school_types')"
        :hint="$t('educational_stages.school_types_help_text')"
        :options="schoolTypeOptions"
        :error="errors.school_type_ids"
      />
      <CheckboxField v-model="form.is_active" name="is_active" :label="$t('common.active')" />
    </FormDialog>

    <BaseDialog v-model="subjectsOpen" :title="`${$t('educational_stages.subjects')}: ${localizedName(subjectsStage)}`" size="lg">
      <input v-model="subjectSearch" type="search" class="input-field mb-4" :placeholder="$t('subjects.search_subjects_placeholder')" :aria-label="$t('subjects.search_subjects_placeholder')" />
      <DataTable
        v-model:selected="selectedSubjects"
        :columns="subjectColumns"
        :rows="visibleSubjects"
        :loading="subjectsLoading"
        :error="subjectsError"
        selectable
        :row-label="(row: any) => localizedName(row)"
        @retry="loadSubjects"
      >
        <template v-if="selectedSubjects.length" #toolbar>
          <BulkBar :names="selectedNames" :total="visibleSubjects.length" @clear="selectedSubjects = []">
            <button type="button" class="btn-danger" :disabled="deletingSubjects" @click="deleteSubjects">{{ $t('common.delete_selected') }}</button>
          </BulkBar>
        </template>
        <template #empty>
          <EmptyState :variant="subjectSearch ? 'no-results' : 'empty'" :entity="$t('ui.entities.subjects')" @clear="subjectSearch = ''" />
        </template>
        <template #cell-name="{ row }"><BilingualName :record="row" /></template>
      </DataTable>
    </BaseDialog>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { BookOpenIcon, PencilSquareIcon, PlusIcon, TrashIcon } from '@heroicons/vue/24/outline'
import EmptyState from '@/components/EmptyState.vue'
import BaseDialog from '@/components/base/BaseDialog.vue'
import BilingualName from '@/components/base/BilingualName.vue'
import BulkBar from '@/components/base/BulkBar.vue'
import CheckboxField from '@/components/base/CheckboxField.vue'
import DataTable from '@/components/base/DataTable.vue'
import FilterBar from '@/components/base/FilterBar.vue'
import { useUrlFilters } from '@/composables/useListQuery'
import FilterSelect from '@/components/base/FilterSelect.vue'
import FormDialog from '@/components/base/FormDialog.vue'
import FormField from '@/components/base/FormField.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import RelationPicker from '@/components/base/RelationPicker.vue'
import RowActions, { type RowAction } from '@/components/base/RowActions.vue'
import StatusChip from '@/components/base/StatusChip.vue'
import SettingsImageField from '@/components/settings/SettingsImageField.vue'
import { apiErrorMessage, rules } from '@/composables/useFormErrors'
import { listFrom, matchesSearch, relationIds, requiredIds, toOptions, useLookup, useReferenceCrud } from '@/composables/useReferenceCrud'
import { confirmAction } from '@/composables/useSwal'
import { useToast } from '@/composables/useToast'
import { educationalStagesAPI, schoolTypesAPI, subjectsAPI } from '@/services/api'
import { localizedName } from '@/utils/format'
import { namedTranslationsPayload, omitKeys, translationField } from '@/utils/translationPayload'
import { activeSiteLocaleCodes } from '@/composables/useSiteLanguages'

const { t } = useI18n()
const { showToast } = useToast()
const { items: schoolTypes } = useLookup(schoolTypesAPI.getAll)
const schoolTypeOptions = computed(() => toOptions(schoolTypes.value))
const schoolTypeFilter = ref('')

const blank = () => ({
  name_ar: '',
  name_en: '',
  description_ar: '',
  description: '',
  order: 1 as number | '',
  school_type_ids: relationIds(schoolTypes.value) as number[],
  required_school_types: [] as number[],
  is_active: true,
  image_url: '',
})

const { rows, loading, loadError, search, open, saving, editing, form, load, startCreate, startEdit, save, remove, count, errors, clearError } =
  useReferenceCrud({
    api: educationalStagesAPI,
    blank,
    toForm: (row) => ({
      name_ar: translationField(row, 'ar', 'name'),
      name_en: translationField(row, 'en', 'name'),
      description_ar: translationField(row, 'ar', 'description'),
      description: translationField(row, 'en', 'description'),
      order: row.sort_order || 1,
      school_type_ids: relationIds(row.school_types),
      required_school_types: requiredIds(row.school_types),
      is_active: !!row.is_active,
      image_url: row.image_url || '',
    }),
    schema: {
      name_ar: [rules.required, rules.maxLength(255)],
      name_en: [rules.maxLength(255)],
      order: [rules.required, rules.integer, rules.min(1)],
    },
    toPayload: (values) => ({
      ...omitKeys(values, ['name', 'name_ar', 'name_en', 'description', 'description_ar']),
      translations: namedTranslationsPayload({ ...values, description_en: values.description }, ['name', 'description'], activeSiteLocaleCodes()),
    }),
    deleteText: t('educational_stages.delete_warning'),
  })

const createStage = () => {
  startCreate()
  form.value.order = rows.value.reduce((max, row) => Math.max(max, row.sort_order || 0), 0) + 1
}

const filtering = computed(() => !!search.value || !!schoolTypeFilter.value)
const chips = computed(() => {
  const option = schoolTypeOptions.value.find((item) => String(item.value) === schoolTypeFilter.value)
  return option ? [{ key: 'school_type', label: option.label }] : []
})
const clearFilters = () => {
  search.value = ''
  schoolTypeFilter.value = ''
}

const filtered = computed(() =>
  rows.value
    .filter((row) => matchesSearch(row, search.value))
    .filter((row) => !schoolTypeFilter.value || relationIds(row.school_types).includes(Number(schoolTypeFilter.value)))
    .sort((a, b) => (a.sort_order || 0) - (b.sort_order || 0)),
)

const columns = computed(() => [
  { key: 'name', label: t('common.name') },
  { key: 'sort_order', label: t('educational_stages.order') },
  { key: 'school_types', label: t('school_types.title') },
  { key: 'subjects_count', label: t('educational_stages.subjects') },
  { key: 'students_count', label: t('educational_stages.students') },
  { key: 'status', label: t('common.status') },
])

const subjectsOpen = ref(false)
const subjectsStage = ref<any>(null)
const subjects = ref<any[]>([])
const subjectsLoading = ref(false)
const subjectsError = ref(false)
const subjectSearch = ref('')
const selectedSubjects = ref<number[]>([])
const deletingSubjects = ref(false)

const subjectColumns = computed(() => [
  { key: 'name', label: t('common.name') },
  { key: 'code', label: t('subjects.subject_code') },
])
const visibleSubjects = computed(() => subjects.value.filter((row) => matchesSearch(row, subjectSearch.value)))
const selectedNames = computed(() => subjects.value.filter((row) => selectedSubjects.value.includes(row.id)).map((row) => localizedName(row)))
watch(subjectSearch, () => (selectedSubjects.value = []))

const loadSubjects = async () => {
  subjectsLoading.value = true
  subjectsError.value = false
  selectedSubjects.value = []
  try {
    subjects.value = listFrom(await subjectsAPI.getByStage(subjectsStage.value.id))
  } catch {
    subjectsError.value = true
  } finally {
    subjectsLoading.value = false
  }
}

const showSubjects = (stage: any) => {
  subjectsStage.value = stage
  subjects.value = []
  subjectSearch.value = ''
  subjectsOpen.value = true
  loadSubjects()
}

const deleteSubjects = async () => {
  const total = selectedSubjects.value.length
  const result = await confirmAction({
    title: t('subjects.delete_selected_confirm', { count: total }),
    text: t('subjects.delete_selected_warning'),
    confirmColor: 'red',
  })
  if (!result.isConfirmed) return
  deletingSubjects.value = true
  try {
    await subjectsAPI.deleteMultiple(selectedSubjects.value)
    showToast(t('subjects.bulk_delete_success', { count: total }), 'success')
    await Promise.all([loadSubjects(), load()])
  } catch (error: any) {
    showToast(error?.response?.status === 422 ? t('subjects.in_use') : apiErrorMessage(error), 'error')
  } finally {
    deletingSubjects.value = false
  }
}

const actionsFor = (row: any): RowAction[] => [
  { key: 'edit', label: t('common.edit'), icon: PencilSquareIcon, onSelect: () => startEdit(row) },
  { key: 'subjects', label: t('educational_stages.list_subjects'), icon: BookOpenIcon, onSelect: () => showSubjects(row) },
  { key: 'delete', label: t('common.delete'), icon: TrashIcon, danger: true, onSelect: () => remove(row) },
]

useUrlFilters({ search, school_type: schoolTypeFilter })
</script>
