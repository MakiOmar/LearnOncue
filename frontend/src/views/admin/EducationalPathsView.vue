<template>
  <div>
    <PageHeader :title="$t('educational_paths.title')" :subtitle="$t('educational_paths.subtitle')">
      <template #actions>
        <button type="button" class="btn-primary" @click="startCreate">
          <PlusIcon class="h-5 w-5" aria-hidden="true" />{{ $t('educational_paths.add_path') }}
        </button>
      </template>
    </PageHeader>

    <FilterBar
      v-model:search="search"
      :search-label="$t('educational_paths.search_placeholder')"
      :chips="chips"
      :count="count === null ? null : filtered.length"
      @clear="clearFilters"
      @remove="stageFilter = ''"
    >
      <FilterSelect v-model="stageFilter" :label="$t('educational_paths.educational_stage')" :options="stageOptions" :all-label="$t('educational_paths.all_stages')" />
    </FilterBar>

    <DataTable :columns="columns" :rows="filtered" :loading="loading" :error="loadError" @retry="load">
      <template #empty>
        <EmptyState
          :variant="filtering ? 'no-results' : 'empty'"
          :entity="$t('ui.entities.paths')"
          :description="filtering ? undefined : $t('educational_paths.no_paths_description')"
          @clear="clearFilters"
        >
          <template v-if="!filtering" #action>
            <button type="button" class="btn-secondary" @click="startCreate">{{ $t('educational_paths.add_path') }}</button>
          </template>
        </EmptyState>
      </template>
      <template #cell-name="{ row }"><BilingualName :record="row" /></template>
      <template #cell-stage="{ row }">{{ localizedName(row.educational_stage) || '—' }}</template>
      <template #cell-path_type="{ row }">{{ row.path_type || '—' }}</template>
      <template #cell-school_types="{ row }">{{ (row.school_types || []).length }}</template>
      <template #cell-levels="{ row }">{{ (row.levels || []).length }}</template>
      <template #cell-status="{ row }"><StatusChip :active="row.is_active" /></template>
      <template #actions="{ row }">
        <RowActions :label="localizedName(row)" :actions="actionsFor(row)" />
      </template>
    </DataTable>

    <FormDialog
      v-model="open"
      :title="editing ? $t('educational_paths.edit_educational_path') : $t('educational_paths.create_new_path')"
      :submit-label="editing ? $t('educational_paths.update_path') : $t('educational_paths.create_path')"
      :saving="saving"
      :errors="errors"
      @clear="clearError"
      @submit="save"
    >
      <div class="form-grid">
        <FormField v-slot="{ attrs }" name="name_ar" :label="$t('educational_paths.path_name_ar')" required :error="errors.name_ar || errors.name">
          <input v-model="form.name_ar" v-bind="attrs" class="input-field" dir="rtl" lang="ar" :placeholder="$t('educational_paths.path_name_ar_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="name_en" :label="$t('educational_paths.path_name_en')" required :error="errors.name_en">
          <input v-model="form.name_en" v-bind="attrs" class="input-field" dir="ltr" lang="en" :placeholder="$t('educational_paths.path_name_en_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="educational_stage_id" :label="$t('educational_paths.educational_stage')" required :error="errors.educational_stage_id">
          <select v-model="form.educational_stage_id" v-bind="attrs" class="form-select" @change="onStageChange">
            <option value="">{{ $t('educational_paths.select_stage') }}</option>
            <option v-for="option in stageOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
        </FormField>
        <FormField v-slot="{ attrs }" name="path_type" :label="$t('educational_paths.path_type')" :error="errors.path_type">
          <input v-model="form.path_type" v-bind="attrs" class="input-field" :placeholder="$t('educational_paths.path_type_placeholder')" />
        </FormField>
      </div>
      <RelationPicker
        v-model="form.school_type_ids"
        v-model:required="form.required_school_types"
        name="school_type_ids"
        :label="$t('educational_paths.available_school_types')"
        :hint="$t('educational_paths.school_types_help_text')"
        :options="schoolTypeOptions"
        :error="errors.school_type_ids"
      />
      <RelationPicker
        v-model="form.level_ids"
        v-model:required="form.required_levels"
        name="level_ids"
        :label="$t('educational_paths.available_levels')"
        :hint="$t('educational_paths.levels_help_text')"
        :options="levelOptions"
        :empty-text="form.educational_stage_id ? undefined : $t('ui.select_stage_first')"
        :error="errors.level_ids"
      />
      <CheckboxField v-model="form.is_active" name="is_active" :label="$t('common.active')" />
    </FormDialog>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { PencilSquareIcon, PlusIcon, TrashIcon } from '@heroicons/vue/24/outline'
import EmptyState from '@/components/EmptyState.vue'
import BilingualName from '@/components/base/BilingualName.vue'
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
import { rules } from '@/composables/useFormErrors'
import { matchesSearch, relationIds, requiredIds, toOptions, useLookup, useReferenceCrud } from '@/composables/useReferenceCrud'
import { educationalPathsAPI, educationalStagesAPI, levelsAPI, schoolTypesAPI } from '@/services/api'
import { localizedName } from '@/utils/format'
import { namedTranslationsPayload, omitKeys, translationField } from '@/utils/translationPayload'
import { activeSiteLocaleCodes } from '@/composables/useSiteLanguages'

const { t } = useI18n()
const { items: stages } = useLookup(educationalStagesAPI.getAll)
const { items: schoolTypes } = useLookup(schoolTypesAPI.getAll)
const { items: levels } = useLookup(levelsAPI.getAll)
const stageOptions = computed(() => toOptions(stages.value))
const schoolTypeOptions = computed(() => toOptions(schoolTypes.value))
const stageFilter = ref('')

const { rows, loading, loadError, search, open, saving, editing, form, load, startCreate, startEdit, save, remove, count, errors, clearError } =
  useReferenceCrud({
    api: educationalPathsAPI,
    blank: () => ({
      name_ar: '',
      name_en: '',
      educational_stage_id: '' as number | '',
      path_type: '',
      school_type_ids: relationIds(schoolTypes.value) as number[],
      required_school_types: [] as number[],
      level_ids: [] as number[],
      required_levels: [] as number[],
      is_active: true,
    }),
    toForm: (row) => ({
      name_ar: translationField(row, 'ar', 'name'),
      name_en: translationField(row, 'en', 'name'),
      educational_stage_id: row.educational_stage_id,
      path_type: row.path_type || '',
      school_type_ids: relationIds(row.school_types),
      required_school_types: requiredIds(row.school_types),
      level_ids: relationIds(row.levels),
      required_levels: requiredIds(row.levels),
      is_active: !!row.is_active,
    }),
    schema: {
      name_ar: [rules.required, rules.maxLength(255)],
      name_en: [rules.required, rules.maxLength(255)],
      educational_stage_id: [rules.required],
      path_type: [rules.maxLength(50)],
    },
    toPayload: (values) => ({
      ...omitKeys(values, ['name', 'name_ar', 'name_en']),
      translations: namedTranslationsPayload(values, ['name'], activeSiteLocaleCodes()),
    }),
    deleteError: t('educational_paths.in_use'),
  })

const levelOptions = computed(() => toOptions(levels.value.filter((level) => level.educational_stage_id === Number(form.value.educational_stage_id))))

const onStageChange = () => {
  form.value.level_ids = editing.value ? [] : levelOptions.value.map((option) => option.value)
  form.value.required_levels = []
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

const filtered = computed(() =>
  rows.value.filter((row) => matchesSearch(row, search.value) && (!stageFilter.value || row.educational_stage_id === Number(stageFilter.value))),
)

const columns = computed(() => [
  { key: 'name', label: t('common.name') },
  { key: 'stage', label: t('educational_paths.educational_stage') },
  { key: 'path_type', label: t('educational_paths.path_type') },
  { key: 'school_types', label: t('educational_paths.school_types') },
  { key: 'levels', label: t('ui.entities.levels') },
  { key: 'status', label: t('common.status') },
])

const actionsFor = (row: any): RowAction[] => [
  { key: 'edit', label: t('common.edit'), icon: PencilSquareIcon, onSelect: () => startEdit(row) },
  { key: 'delete', label: t('common.delete'), icon: TrashIcon, danger: true, onSelect: () => remove(row) },
]

useUrlFilters({ search, stage: stageFilter })
</script>
