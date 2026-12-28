<template>
  <div>
    <PageHeader :title="$t('school_types.title')" :subtitle="$t('school_types.manage_school_types')">
      <template #actions>
        <button type="button" class="btn-primary" @click="startCreate">
          <PlusIcon class="h-5 w-5" aria-hidden="true" />{{ $t('school_types.add_school_type') }}
        </button>
      </template>
    </PageHeader>

    <FilterBar
      v-model:search="search"
      :search-label="$t('school_types.search_school_types_placeholder')"
      :count="count === null ? null : filtered.length"
      @clear="search = ''"
    />

    <DataTable :columns="columns" :rows="filtered" :loading="loading" :error="loadError" @retry="load">
      <template #empty>
        <EmptyState :variant="search ? 'no-results' : 'empty'" :entity="$t('ui.entities.school_types')" @clear="search = ''">
          <template v-if="!search" #action>
            <button type="button" class="btn-secondary" @click="startCreate">{{ $t('school_types.add_school_type') }}</button>
          </template>
        </EmptyState>
      </template>
      <template #cell-name="{ row }"><BilingualName :record="row" /></template>
      <template #cell-description="{ row }">
        <span class="line-clamp-2 text-slate-700">{{ localizedName(row, 'description') || '—' }}</span>
      </template>
      <template #cell-status="{ row }"><StatusChip :active="row.is_active" /></template>
      <template #actions="{ row }">
        <RowActions :label="localizedName(row)" :actions="actionsFor(row)" />
      </template>
    </DataTable>

    <FormDialog
      v-model="open"
      :title="editing ? $t('school_types.edit_school_type') : $t('school_types.create_new_school_type')"
      :saving="saving"
      :errors="errors"
      @clear="clearError"
      @submit="save"
    >
      <div class="form-grid">
        <FormField v-slot="{ attrs }" name="name_ar" :label="$t('school_types.school_type_name_ar')" required :error="errors.name_ar || errors.name">
          <input v-model="form.name_ar" v-bind="attrs" class="input-field" dir="rtl" lang="ar" />
        </FormField>
        <FormField v-slot="{ attrs }" name="name_en" :label="$t('school_types.school_type_name_en')" required :error="errors.name_en">
          <input v-model="form.name_en" v-bind="attrs" class="input-field" dir="ltr" lang="en" />
        </FormField>
        <FormField v-slot="{ attrs }" name="description_ar" :label="$t('school_types.description_ar')" :error="errors.description_ar">
          <textarea v-model="form.description_ar" v-bind="attrs" class="form-textarea" rows="3" dir="rtl" lang="ar" />
        </FormField>
        <FormField v-slot="{ attrs }" name="description_en" :label="$t('school_types.description_en')" :error="errors.description_en">
          <textarea v-model="form.description_en" v-bind="attrs" class="form-textarea" rows="3" dir="ltr" lang="en" />
        </FormField>
        <FormField v-slot="{ attrs }" name="sort_order" :label="$t('school_types.sort_order')" :error="errors.sort_order">
          <input v-model.number="form.sort_order" v-bind="attrs" type="number" min="0" class="input-field" />
        </FormField>
      </div>
      <CheckboxField v-model="form.is_active" name="is_active" :label="$t('common.active')" />
    </FormDialog>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { PencilSquareIcon, PlusIcon, TrashIcon } from '@heroicons/vue/24/outline'
import EmptyState from '@/components/EmptyState.vue'
import BilingualName from '@/components/base/BilingualName.vue'
import CheckboxField from '@/components/base/CheckboxField.vue'
import DataTable from '@/components/base/DataTable.vue'
import FilterBar from '@/components/base/FilterBar.vue'
import { useUrlFilters } from '@/composables/useListQuery'
import FormDialog from '@/components/base/FormDialog.vue'
import FormField from '@/components/base/FormField.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import RowActions, { type RowAction } from '@/components/base/RowActions.vue'
import StatusChip from '@/components/base/StatusChip.vue'
import { rules } from '@/composables/useFormErrors'
import { matchesSearch, useReferenceCrud } from '@/composables/useReferenceCrud'
import { schoolTypesAPI } from '@/services/api'
import { localizedName } from '@/utils/format'
import { namedTranslationsPayload, omitKeys, translationField } from '@/utils/translationPayload'
import { activeSiteLocaleCodes } from '@/composables/useSiteLanguages'

const { t } = useI18n()

const blank = () => ({ name_ar: '', name_en: '', description_ar: '', description_en: '', sort_order: 0 as number | '', is_active: true })

const { rows, loading, loadError, search, open, saving, editing, form, load, startCreate, startEdit, save, remove, count, errors, clearError } =
  useReferenceCrud({
    api: schoolTypesAPI,
    blank,
    toForm: (row) => ({
      name_ar: translationField(row, 'ar', 'name'),
      name_en: translationField(row, 'en', 'name'),
      description_ar: translationField(row, 'ar', 'description'),
      description_en: translationField(row, 'en', 'description'),
      sort_order: row.sort_order || 0,
      is_active: !!row.is_active,
    }),
    schema: {
      name_ar: [rules.required, rules.maxLength(255)],
      name_en: [rules.required, rules.maxLength(255)],
      sort_order: [rules.integer, rules.min(0)],
    },
    toPayload: (values) => ({
      ...omitKeys(values, ['name', 'name_ar', 'name_en', 'description', 'description_ar', 'description_en']),
      sort_order: values.sort_order || 0,
      translations: namedTranslationsPayload(values, ['name', 'description'], activeSiteLocaleCodes()),
    }),
    deleteError: t('school_types.in_use'),
  })

const filtered = computed(() => rows.value.filter((row) => matchesSearch(row, search.value)))

const columns = computed(() => [
  { key: 'name', label: t('common.name') },
  { key: 'description', label: t('common.description') },
  { key: 'sort_order', label: t('school_types.sort_order') },
  { key: 'status', label: t('common.status') },
])

const actionsFor = (row: any): RowAction[] => [
  { key: 'edit', label: t('common.edit'), icon: PencilSquareIcon, onSelect: () => startEdit(row) },
  { key: 'delete', label: t('common.delete'), icon: TrashIcon, danger: true, onSelect: () => remove(row) },
]

useUrlFilters({ search })
</script>
