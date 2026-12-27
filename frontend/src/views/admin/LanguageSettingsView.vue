<template>
  <div>
    <PageHeader :title="$t('admin.language_settings')" :subtitle="$t('admin.language_settings_description')">
      <template #actions>
        <button type="button" class="btn-primary" @click="startCreate">
          <PlusIcon class="h-5 w-5" aria-hidden="true" />{{ $t('admin.add_language') }}
        </button>
      </template>
    </PageHeader>

    <DataTable :columns="columns" :rows="languages" :loading="loading" :error="loadError ? $t('admin.failed_to_load_languages') : false" @retry="loadLanguages">
      <template #empty>
        <EmptyState :title="$t('admin.languages_empty')" :description="$t('admin.languages_empty_action')">
          <template #action>
            <button type="button" class="btn-secondary" @click="startCreate">{{ $t('admin.add_language') }}</button>
          </template>
        </EmptyState>
      </template>
      <template #cell-name="{ row }">
        <div class="flex min-w-0 items-center gap-3">
          <span class="text-lg" aria-hidden="true">{{ row.flag }}</span>
          <div class="min-w-0">
            <p class="font-medium text-slate-900" :lang="row.code">{{ row.native_name }}</p>
            <p v-if="row.name !== row.native_name" class="text-xs font-normal text-slate-600">{{ row.name }}</p>
          </div>
        </div>
      </template>
      <template #cell-code="{ row }"><bdi dir="ltr" class="font-mono">{{ row.code }}</bdi></template>
      <template #cell-direction="{ row }">{{ row.is_rtl ? $t('admin.rtl') : $t('admin.ltr') }}</template>
      <template #cell-status="{ row }">
        <div class="flex flex-wrap gap-1">
          <StatusChip :active="row.is_active" />
          <span v-if="row.is_default" class="chip chip-info">{{ $t('admin.default') }}</span>
        </div>
      </template>
      <template #cell-sort_order="{ row }">{{ formatNumber(row.sort_order) }}</template>
      <template #actions="{ row }"><RowActions :label="row.native_name" :disabled="busy" :actions="actionsFor(row)" /></template>
    </DataTable>

    <FormDialog
      v-model="open"
      :title="editing ? $t('admin.edit_language') : $t('admin.add_language')"
      :saving="saving"
      :errors="errors"
      @submit="save"
      @clear="clearError"
    >
      <div class="form-grid">
        <FormField v-if="!editing" v-slot="{ attrs }" name="code" :label="$t('admin.language_code')" required :error="errors.code">
          <input v-model="form.code" v-bind="attrs" dir="ltr" maxlength="5" class="input-field" :placeholder="$t('admin.language_code_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="name" :label="$t('admin.language_name')" required :error="errors.name">
          <input v-model="form.name" v-bind="attrs" class="input-field" :placeholder="$t('admin.language_name_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="native_name" :label="$t('admin.native_name')" required :error="errors.native_name">
          <input v-model="form.native_name" v-bind="attrs" class="input-field" :placeholder="$t('admin.native_name_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="flag" :label="$t('admin.flag')" :hint="$t('admin.flag_help')" :error="errors.flag">
          <input v-model="form.flag" v-bind="attrs" maxlength="10" class="input-field" :placeholder="$t('admin.flag_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="sort_order" :label="$t('admin.sort_order')" required :error="errors.sort_order">
          <input v-model.number="form.sort_order" v-bind="attrs" type="number" min="0" class="input-field" />
        </FormField>
      </div>
      <div class="flex flex-wrap gap-x-6">
        <CheckboxField v-model="form.is_rtl" name="is_rtl" :label="$t('admin.right_to_left')" />
        <CheckboxField v-model="form.is_active" name="is_active" :label="$t('admin.active')" :disabled="!!editing?.is_default" />
      </div>
    </FormDialog>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { PencilSquareIcon, PlusIcon, StarIcon, TrashIcon } from '@heroicons/vue/24/outline'
import EmptyState from '@/components/EmptyState.vue'
import CheckboxField from '@/components/base/CheckboxField.vue'
import DataTable, { type Column } from '@/components/base/DataTable.vue'
import FormDialog from '@/components/base/FormDialog.vue'
import FormField from '@/components/base/FormField.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import RowActions, { type RowAction } from '@/components/base/RowActions.vue'
import StatusChip from '@/components/base/StatusChip.vue'
import { apiErrorMessage, rules, useFormErrors } from '@/composables/useFormErrors'
import { confirmAction, confirmDelete } from '@/composables/useSwal'
import { useToast } from '@/composables/useToast'
import api from '@/services/api'
import { optimizedApiService } from '@/services/optimizedApi'
import { formatNumber } from '@/utils/format'

interface Language {
  id: number
  code: string
  name: string
  native_name: string
  flag: string | null
  is_rtl: boolean
  is_active: boolean
  is_default: boolean
  sort_order: number
  courses_count?: number
}

const { t } = useI18n()
const { showToast } = useToast()
const { errors, validate, clearError, applyServerErrors } = useFormErrors()

const languages = ref<Language[]>([])
const loading = ref(true)
const loadError = ref(false)
const open = ref(false)
const saving = ref(false)
const busy = ref(false)
const editing = ref<Language | null>(null)

const blank = () => ({ code: '', name: '', native_name: '', flag: '', is_rtl: false, is_active: true, sort_order: 0 as number | string })
const form = reactive(blank())

const columns = computed<Column[]>(() => [
  { key: 'name', label: t('admin.language') },
  { key: 'code', label: t('admin.code') },
  { key: 'direction', label: t('admin.direction'), hideBelowLg: true },
  { key: 'status', label: t('admin.status') },
  { key: 'sort_order', label: t('admin.sort_order'), align: 'end' },
])

const loadLanguages = async () => {
  loading.value = true
  loadError.value = false
  try {
    languages.value = (await api.get('/languages', { params: { all: 1 } })).data.data || []
  } catch {
    loadError.value = true
  } finally {
    loading.value = false
  }
}

const refresh = async () => {
  sessionStorage.removeItem('cached_languages_list')
  await loadLanguages()
}

const startCreate = () => {
  editing.value = null
  Object.assign(form, blank(), { sort_order: languages.value.length + 1 })
  clearError()
  open.value = true
}

const startEdit = (language: Language) => {
  editing.value = language
  const { code, name, native_name, flag, is_rtl, is_active, sort_order } = language
  Object.assign(form, { code, name, native_name, flag: flag || '', is_rtl, is_active, sort_order })
  clearError()
  open.value = true
}

const save = async () => {
  const valid = validate(form, {
    code: [rules.required, rules.maxLength(5)],
    name: [rules.required, rules.maxLength(255)],
    native_name: [rules.required, rules.maxLength(255)],
    flag: [rules.maxLength(10)],
    sort_order: [rules.required, rules.integer, rules.min(0)],
  })
  if (!valid) return
  saving.value = true
  const payload = { ...form, code: form.code.trim(), flag: form.flag.trim() || null }
  try {
    if (editing.value) await optimizedApiService.languages.update(editing.value.id, payload)
    else await optimizedApiService.languages.create(payload)
    showToast(t(editing.value ? 'admin.language_updated_successfully' : 'admin.language_added_successfully'), 'success')
    open.value = false
    await refresh()
  } catch (err) {
    if (!applyServerErrors(err)) showToast(apiErrorMessage(err, t(editing.value ? 'admin.failed_to_update_language' : 'admin.failed_to_add_language')), 'error')
  } finally {
    saving.value = false
  }
}

const setDefault = async (language: Language) => {
  const result = await confirmAction({
    title: t('admin.set_default_title', { name: language.native_name }),
    text: t('admin.set_default_text'),
    icon: 'question',
    confirmText: t('admin.set_default'),
  })
  if (!result.isConfirmed) return
  busy.value = true
  try {
    await optimizedApiService.languages.update(language.id, { is_default: true })
    showToast(t('admin.default_set', { name: language.native_name }), 'success')
    await refresh()
  } catch (err) {
    showToast(apiErrorMessage(err, t('admin.failed_to_update_language')), 'error')
  } finally {
    busy.value = false
  }
}

const remove = async (language: Language) => {
  if (!(await confirmDelete(language.native_name, t('admin.delete_language_confirmation', { name: language.native_name })))) return
  busy.value = true
  try {
    await optimizedApiService.languages.delete(language.id)
    showToast(t('admin.language_deleted_successfully'), 'success')
    await refresh()
  } catch (err) {
    showToast(apiErrorMessage(err, t('admin.failed_to_delete_language')), 'error')
  } finally {
    busy.value = false
  }
}

const actionsFor = (language: Language): RowAction[] => [
  { key: 'edit', label: t('common.edit'), icon: PencilSquareIcon, onSelect: () => startEdit(language) },
  { key: 'default', label: t('admin.set_default'), icon: StarIcon, hidden: language.is_default, onSelect: () => setDefault(language) },
  { key: 'delete', label: t('common.delete'), icon: TrashIcon, danger: true, hidden: language.is_default || (language.courses_count || 0) > 0, onSelect: () => remove(language) },
]

onMounted(loadLanguages)
</script>
