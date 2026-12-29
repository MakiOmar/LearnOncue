<template>
  <div>
    <PageHeader :title="$t('subjects.title')" :subtitle="$t('subjects.manage_subjects_courses')">
      <template #actions>
        <button type="button" class="btn-primary" @click="startCreate">
          <PlusIcon class="h-5 w-5" aria-hidden="true" />{{ $t('subjects.add_subject') }}
        </button>
      </template>
    </PageHeader>

    <FilterBar
      v-model:search="search"
      :search-label="$t('subjects.search_subjects_placeholder')"
      :chips="chips"
      :count="count === null ? null : filtered.length"
      @clear="clearFilters"
      @remove="stageFilter = ''"
    >
      <FilterSelect v-model="stageFilter" :label="$t('subjects.educational_stage')" :options="stageOptions" :all-label="$t('subjects.all_stages')" />
    </FilterBar>

    <DataTable
      v-model:selected="selected"
      :columns="columns"
      :rows="filtered"
      :loading="loading"
      :error="loadError"
      selectable
      :row-label="(row: any) => localizedName(row)"
      @retry="load"
    >
      <template v-if="selected.length" #toolbar>
        <BulkBar :names="selectedNames" :total="filtered.length" @clear="selected = []">
          <button type="button" class="btn-secondary" :disabled="bulkBusy" @click="bulk('activate')">{{ $t('subjects.bulk_activate') }}</button>
          <button type="button" class="btn-secondary" :disabled="bulkBusy" @click="bulk('deactivate')">{{ $t('subjects.bulk_deactivate') }}</button>
          <button type="button" class="btn-danger" :disabled="bulkBusy" @click="bulk('delete')">{{ $t('subjects.bulk_delete') }}</button>
        </BulkBar>
      </template>
      <template #empty>
        <EmptyState :variant="filtering ? 'no-results' : 'empty'" :entity="$t('ui.entities.subjects')" @clear="clearFilters">
          <template v-if="!filtering" #action>
            <button type="button" class="btn-secondary" @click="startCreate">{{ $t('subjects.add_subject') }}</button>
          </template>
        </EmptyState>
      </template>
      <template #cell-thumbnail="{ row }">
        <img v-if="row.thumbnail" :src="row.thumbnail" alt="" class="h-10 w-10 shrink-0 rounded-control object-cover" />
        <span v-else class="text-slate-400">—</span>
      </template>
      <template #cell-name="{ row }"><BilingualName :record="row" /></template>
      <template #cell-code="{ row }">{{ row.code || '—' }}</template>
      <template #cell-stages="{ row }">{{ stageNames(row) || '—' }}</template>
      <template #cell-status="{ row }"><StatusChip :active="row.is_active" /></template>
      <template #actions="{ row }">
        <RowActions :label="localizedName(row)" :actions="actionsFor(row)" />
      </template>
    </DataTable>

    <FormDialog
      v-model="open"
      size="lg"
      :title="editing ? $t('subjects.edit_subject') : $t('subjects.create_new_subject')"
      :saving="saving"
      :errors="errors"
      @clear="clearError"
      @submit="save"
    >
      <div class="form-grid">
        <FormField v-slot="{ attrs }" name="name_ar" :label="$t('subjects.subject_name_ar')" required :error="errors.name_ar || errors.name">
          <input v-model="form.name_ar" v-bind="attrs" class="input-field" dir="rtl" lang="ar" :placeholder="$t('subjects.subject_name_ar_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="name_en" :label="$t('subjects.subject_name_en')" required :error="errors.name_en">
          <input v-model="form.name_en" v-bind="attrs" class="input-field" dir="ltr" lang="en" :placeholder="$t('subjects.subject_name_en_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="code" :label="$t('subjects.subject_code')" :error="errors.code">
          <input v-model="form.code" v-bind="attrs" class="input-field" :placeholder="$t('subjects.subject_code_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" class="form-grid-full" name="description" :label="$t('subjects.subject_description')" :error="errors.description">
          <textarea v-model="form.description" v-bind="attrs" class="form-textarea" rows="2" :placeholder="$t('subjects.subject_description_placeholder')" />
        </FormField>
        <RelationPicker
          v-model="form.school_type_ids"
          v-model:required="form.required_school_types"
          name="school_type_ids"
          :label="$t('subjects.available_school_types')"
          :options="schoolTypeOptions"
          :error="errors.school_type_ids"
        />
        <RelationPicker
          :model-value="form.educational_stage_ids"
          v-model:required="form.required_stages"
          name="educational_stage_ids"
          :label="$t('subjects.available_educational_stages')"
          :options="stageOptions"
          :error="errors.educational_stage_ids"
          @update:model-value="setStages"
        />
        <RelationPicker
          :model-value="form.level_ids"
          v-model:required="form.required_levels"
          name="level_ids"
          :label="$t('subjects.available_levels')"
          :options="levelOptions"
          :empty-text="form.educational_stage_ids.length ? undefined : $t('ui.select_stage_first')"
          :error="errors.level_ids"
          @update:model-value="setLevels"
        />
        <RelationPicker
          v-model="form.educational_path_ids"
          v-model:required="form.required_paths"
          name="educational_path_ids"
          :label="$t('subjects.available_educational_paths')"
          :options="pathOptions"
          :error="errors.educational_path_ids"
        />
        <div class="form-grid-full">
          <MediaManager
            v-model:thumbnail="form.thumbnail"
            v-model:thumbnail-alt="form.thumbnail_alt"
            :show-cover="false"
          />
        </div>
      </div>
      <CheckboxField v-model="form.is_active" name="is_active" :label="$t('common.active')" />
    </FormDialog>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import { DocumentTextIcon, PencilSquareIcon, PlusIcon, TrashIcon } from '@heroicons/vue/24/outline'
import EmptyState from '@/components/EmptyState.vue'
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
import MediaManager from '@/components/course/MediaManager.vue'
import { apiErrorMessage, rules } from '@/composables/useFormErrors'
import { matchesSearch, relationIds, requiredIds, toOptions, useLookup, useReferenceCrud } from '@/composables/useReferenceCrud'
import { confirmAction } from '@/composables/useSwal'
import { useToast } from '@/composables/useToast'
import { educationalPathsAPI, educationalStagesAPI, levelsAPI, schoolTypesAPI, subjectsAPI } from '@/services/api'
import { localizedName } from '@/utils/format'
import { namedTranslationsPayload, omitKeys, translationField } from '@/utils/translationPayload'
import { activeSiteLocaleCodes } from '@/composables/useSiteLanguages'

const { t } = useI18n()
const router = useRouter()
const { showToast } = useToast()
const { items: stages } = useLookup(educationalStagesAPI.getAll)
const { items: schoolTypes } = useLookup(schoolTypesAPI.getAll)
const { items: levels } = useLookup(levelsAPI.getAll)
const { items: paths } = useLookup(educationalPathsAPI.getAll)
const stageOptions = computed(() => toOptions(stages.value))
const schoolTypeOptions = computed(() => toOptions(schoolTypes.value))
const stageFilter = ref('')
const selected = ref<number[]>([])
const bulkBusy = ref(false)

const levelsFor = (stageIds: number[]) => levels.value.filter((level) => stageIds.includes(level.educational_stage_id))
const pathsFor = (levelIds: number[]) => paths.value.filter((path) => relationIds(path.levels).some((id) => levelIds.includes(id)))

const { rows, loading, loadError, search, open, saving, editing, form, load, startCreate, startEdit, save, remove, count, errors, clearError } =
  useReferenceCrud({
    api: subjectsAPI,
    blank: () => {
      const stageIds = relationIds(stages.value)
      const levelIds = relationIds(levelsFor(stageIds))
      return {
        name_ar: '',
        name_en: '',
        code: '',
        description: '',
        description_en: '',
        school_type_ids: relationIds(schoolTypes.value) as number[],
        required_school_types: [] as number[],
        educational_stage_ids: stageIds as number[],
        required_stages: [] as number[],
        level_ids: levelIds as number[],
        required_levels: [] as number[],
        educational_path_ids: relationIds(pathsFor(levelIds)) as number[],
        required_paths: [] as number[],
        thumbnail: '',
        thumbnail_alt: '',
        is_active: true,
      }
    },
    toForm: (row) => ({
      name_ar: translationField(row, 'ar', 'name'),
      name_en: translationField(row, 'en', 'name'),
      code: row.code || '',
      description: translationField(row, 'ar', 'description'),
      description_en: translationField(row, 'en', 'description'),
      school_type_ids: relationIds(row.school_types),
      required_school_types: requiredIds(row.school_types),
      educational_stage_ids: relationIds(row.educational_stages),
      required_stages: requiredIds(row.educational_stages),
      level_ids: relationIds(row.levels),
      required_levels: requiredIds(row.levels),
      educational_path_ids: relationIds(row.educational_paths),
      required_paths: requiredIds(row.educational_paths),
      thumbnail: row.thumbnail || '',
      thumbnail_alt: row.thumbnail_alt || '',
      is_active: !!row.is_active,
    }),
    schema: {
      name_ar: [rules.required, rules.maxLength(255)],
      name_en: [rules.required, rules.maxLength(255)],
      code: [rules.maxLength(20)],
    },
    beforeSave: async (values) => {
      const translations = namedTranslationsPayload(values, ['name'], activeSiteLocaleCodes())
      const response = await subjectsAPI.checkDuplicate({
        translations,
        exclude_id: editing.value?.id,
      })
      const duplicates = response.data?.data?.duplicates || {}
      const found: Record<string, string> = {}
      if (duplicates.ar) found.name_ar = t('subjects.name_ar_exists')
      if (duplicates.en) found.name_en = t('subjects.name_en_exists')
      return found
    },
    toPayload: (values) => ({
      ...omitKeys(values, ['name', 'name_ar', 'name_en', 'description', 'description_en']),
      code: values.code || null,
      translations: namedTranslationsPayload(values, ['name', 'description'], activeSiteLocaleCodes()),
    }),
    deleteError: t('subjects.in_use'),
  })

const levelOptions = computed(() =>
  levelsFor(form.value.educational_stage_ids).map((level) => ({
    value: level.id,
    label: `${localizedName(level)} · ${localizedName(level.educational_stage)}`,
  })),
)
const pathOptions = computed(() => {
  const available = pathsFor(form.value.level_ids)
  const kept = paths.value.filter((path) => form.value.educational_path_ids.includes(path.id) && !available.includes(path))
  return toOptions([...available, ...kept])
})

const keep = (ids: number[], allowed: number[]) => ids.filter((id) => allowed.includes(id))

const setLevels = (ids: number[]) => {
  const added = ids.filter((id) => !form.value.level_ids.includes(id))
  form.value.level_ids = ids
  form.value.required_levels = keep(form.value.required_levels, ids)
  const allowed = relationIds(pathsFor(ids))
  const next = [...new Set([...keep(form.value.educational_path_ids, allowed), ...relationIds(pathsFor(added))])]
  form.value.educational_path_ids = next
  form.value.required_paths = keep(form.value.required_paths, next)
}

const setStages = (ids: number[]) => {
  form.value.educational_stage_ids = ids
  setLevels(keep(form.value.level_ids, relationIds(levelsFor(ids))))
}

const chips = computed(() => {
  const option = stageOptions.value.find((item) => String(item.value) === stageFilter.value)
  return option ? [{ key: 'stage', label: option.label }] : []
})
const filtering = computed(() => !!search.value || !!stageFilter.value)
const clearFilters = () => {
  search.value = ''
  stageFilter.value = ''
}

const stagesOf = (row: any) => (row.educational_stages?.length ? row.educational_stages : row.educational_stage ? [row.educational_stage] : [])
const stageNames = (row: any) => stagesOf(row).map((stage: any) => localizedName(stage)).join(', ')

const filtered = computed(() =>
  rows.value.filter(
    (row) => matchesSearch(row, search.value) && (!stageFilter.value || relationIds(stagesOf(row)).includes(Number(stageFilter.value))),
  ),
)
watch([search, stageFilter, rows], () => (selected.value = []))
const selectedNames = computed(() => rows.value.filter((row) => selected.value.includes(row.id)).map((row) => localizedName(row)))

const bulk = async (action: 'activate' | 'deactivate' | 'delete') => {
  const ids = [...selected.value]
  if (action === 'delete') {
    const result = await confirmAction({
      title: t('subjects.delete_selected_confirm', { count: ids.length }),
      text: t('subjects.delete_selected_warning'),
      confirmColor: 'red',
    })
    if (!result.isConfirmed) return
  }
  bulkBusy.value = true
  try {
    await subjectsAPI.bulkOperations({ action, subject_ids: ids })
    rows.value =
      action === 'delete'
        ? rows.value.filter((row) => !ids.includes(row.id))
        : rows.value.map((row) => (ids.includes(row.id) ? { ...row, is_active: action === 'activate' } : row))
    showToast(t(`subjects.bulk_${action}_success`, { count: ids.length }), 'success')
  } catch (error: any) {
    showToast(error?.response?.status === 422 ? t('subjects.in_use') : apiErrorMessage(error, t('subjects.bulk_action_error')), 'error')
  } finally {
    bulkBusy.value = false
  }
}

const columns = computed(() => [
  { key: 'thumbnail', label: t('courses.thumbnail'), class: 'w-14' },
  { key: 'name', label: t('common.name') },
  { key: 'code', label: t('subjects.subject_code') },
  { key: 'stages', label: t('subjects.stage') },
  { key: 'status', label: t('common.status') },
])

const actionsFor = (row: any): RowAction[] => [
  { key: 'edit', label: t('common.edit'), icon: PencilSquareIcon, onSelect: () => startEdit(row) },
  {
    key: 'content',
    label: t('subjects.view_content'),
    icon: DocumentTextIcon,
    onSelect: () => router.push({ name: 'admin-content', query: { subject_id: row.id } }),
  },
  { key: 'delete', label: t('common.delete'), icon: TrashIcon, danger: true, onSelect: () => remove(row) },
]

useUrlFilters({ search, stage: stageFilter })
</script>
