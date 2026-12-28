<template>
  <div>
    <PageHeader :title="$t('levels.title')" :subtitle="$t('levels.description')">
      <template #actions>
        <button type="button" class="btn-primary" @click="startCreate">
          <PlusIcon class="h-5 w-5" aria-hidden="true" />{{ $t('levels.add_level') }}
        </button>
      </template>
    </PageHeader>

    <FilterBar
      v-model:search="search"
      :search-label="$t('levels.search_levels_placeholder')"
      :chips="chips"
      :count="count === null ? null : filtered.length"
      @clear="clearFilters"
      @remove="(key) => (filters[key as keyof typeof filters] = '')"
    >
      <FilterSelect v-model="filters.stage" :label="$t('levels.filter_by_stage')" :options="stageOptions" :all-label="$t('levels.all_stages')" />
      <FilterSelect v-model="filters.status" :label="$t('levels.filter_by_status')" :options="statusOptions" />
    </FilterBar>

    <DataTable :columns="columns" :rows="filtered" :loading="loading" :error="loadError" @retry="load">
      <template #empty>
        <EmptyState :variant="filtering ? 'no-results' : 'empty'" :entity="$t('ui.entities.levels')" @clear="clearFilters">
          <template v-if="!filtering" #action>
            <button type="button" class="btn-secondary" @click="startCreate">{{ $t('levels.add_level') }}</button>
          </template>
        </EmptyState>
      </template>
      <template #cell-name="{ row }"><BilingualName :record="row" /></template>
      <template #cell-stage="{ row }">{{ localizedName(row.educational_stage) || '—' }}</template>
      <template #cell-status="{ row }"><StatusChip :active="row.is_active" /></template>
      <template #actions="{ row }">
        <RowActions :label="localizedName(row)" :actions="actionsFor(row)" />
      </template>
    </DataTable>

    <FormDialog
      v-model="open"
      :title="editing ? $t('levels.edit_level') : $t('levels.add_level')"
      :saving="saving"
      :errors="errors"
      @clear="clearError"
      @submit="save"
    >
      <div class="form-grid">
        <FormField v-slot="{ attrs }" name="name_ar" :label="$t('levels.name_ar')" required :error="errors.name_ar || errors.name">
          <input v-model="form.name_ar" v-bind="attrs" class="input-field" dir="rtl" lang="ar" :placeholder="$t('levels.name_ar_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="name_en" :label="$t('levels.name_en')" :error="errors.name_en">
          <input v-model="form.name_en" v-bind="attrs" class="input-field" dir="ltr" lang="en" :placeholder="$t('levels.name_en_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="educational_stage_id" :label="$t('levels.educational_stage')" required :error="errors.educational_stage_id">
          <select v-model="form.educational_stage_id" v-bind="attrs" class="form-select">
            <option value="">{{ $t('levels.select_stage') }}</option>
            <option v-for="option in stageOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
        </FormField>
        <FormField v-slot="{ attrs }" name="level_number" :label="$t('levels.level_number')" required :error="errors.level_number">
          <input v-model.number="form.level_number" v-bind="attrs" type="number" min="1" class="input-field" />
        </FormField>
        <FormField v-slot="{ attrs }" name="sort_order" :label="$t('levels.sort_order')" :error="errors.sort_order">
          <input v-model.number="form.sort_order" v-bind="attrs" type="number" min="0" class="input-field" />
        </FormField>
      </div>
      <CheckboxField v-model="form.is_active" name="is_active" :label="$t('common.active')" />
    </FormDialog>
  </div>
</template>

<script setup lang="ts">
import { computed, reactive, toRef } from 'vue'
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
import RowActions, { type RowAction } from '@/components/base/RowActions.vue'
import StatusChip from '@/components/base/StatusChip.vue'
import { rules } from '@/composables/useFormErrors'
import { matchesSearch, toOptions, useLookup, useReferenceCrud } from '@/composables/useReferenceCrud'
import { educationalStagesAPI, levelsAPI } from '@/services/api'
import { localizedName } from '@/utils/format'
import { namedTranslationsPayload, omitKeys, translationField } from '@/utils/translationPayload'
import { activeSiteLocaleCodes } from '@/composables/useSiteLanguages'

const { t } = useI18n()
const { items: stages } = useLookup(educationalStagesAPI.getAll)
const stageOptions = computed(() => toOptions(stages.value))
const statusOptions = computed(() => [
  { value: 'active', label: t('levels.active_only') },
  { value: 'inactive', label: t('levels.inactive_only') },
])
const filters = reactive({ stage: '', status: '' })

const { rows, loading, loadError, search, open, saving, editing, form, load, startCreate, startEdit, save, remove, count, errors, clearError } =
  useReferenceCrud({
    api: levelsAPI,
    blank: () => ({
      name_ar: '',
      name_en: '',
      educational_stage_id: (filters.stage ? Number(filters.stage) : '') as number | '',
      level_number: 1 as number | '',
      sort_order: 0 as number | '',
      is_active: true,
    }),
    toForm: (row) => ({
      name_ar: translationField(row, 'ar', 'name'),
      name_en: translationField(row, 'en', 'name'),
      educational_stage_id: row.educational_stage_id,
      level_number: row.level_number,
      sort_order: row.sort_order || 0,
      is_active: !!row.is_active,
    }),
    schema: {
      name_ar: [rules.required, rules.maxLength(255)],
      name_en: [rules.maxLength(255)],
      educational_stage_id: [rules.required],
      level_number: [rules.required, rules.integer, rules.min(1)],
      sort_order: [rules.integer, rules.min(0)],
    },
    toPayload: (values) => ({
      ...omitKeys(values, ['name', 'name_ar', 'name_en']),
      sort_order: values.sort_order || 0,
      translations: namedTranslationsPayload(values, ['name'], activeSiteLocaleCodes()),
    }),
    deleteError: t('levels.in_use'),
  })

const chips = computed(() => {
  const list: { key: string; label: string }[] = []
  const stage = stageOptions.value.find((item) => String(item.value) === filters.stage)
  if (stage) list.push({ key: 'stage', label: stage.label })
  const status = statusOptions.value.find((item) => item.value === filters.status)
  if (status) list.push({ key: 'status', label: status.label })
  return list
})
const filtering = computed(() => !!search.value || chips.value.length > 0)
const clearFilters = () => {
  search.value = ''
  filters.stage = ''
  filters.status = ''
}

const filtered = computed(() =>
  rows.value.filter(
    (row) =>
      (matchesSearch(row, search.value) || matchesSearch(row.educational_stage || {}, search.value)) &&
      (!filters.stage || row.educational_stage_id === Number(filters.stage)) &&
      (!filters.status || !!row.is_active === (filters.status === 'active')),
  ),
)

const columns = computed(() => [
  { key: 'name', label: t('common.name') },
  { key: 'stage', label: t('levels.educational_stage') },
  { key: 'level_number', label: t('levels.level_number') },
  { key: 'sort_order', label: t('levels.sort_order') },
  { key: 'status', label: t('common.status') },
])

const actionsFor = (row: any): RowAction[] => [
  { key: 'edit', label: t('common.edit'), icon: PencilSquareIcon, onSelect: () => startEdit(row) },
  { key: 'delete', label: t('common.delete'), icon: TrashIcon, danger: true, onSelect: () => remove(row) },
]

useUrlFilters({ search, stage: toRef(filters, 'stage'), status: toRef(filters, 'status') })
</script>
