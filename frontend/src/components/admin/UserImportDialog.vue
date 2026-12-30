<template>
  <BaseDialog v-if="result" :model-value="modelValue" :title="$t('users.import_users')" @update:model-value="$emit('update:modelValue', $event)">
    <div role="status">
    <dl class="grid grid-cols-3 gap-3 text-center">
      <div v-for="item in summary" :key="item.key" class="rounded-control border border-slate-200 p-3">
        <dt class="text-xs text-slate-600">{{ $t(`users.import_${item.key}`) }}</dt>
        <dd class="mt-1 text-xl font-semibold tabular-nums" :class="item.tone">{{ formatNumber(item.value) }}</dd>
      </div>
    </dl>
    </div>
    <div v-if="result.errors.length" class="mt-4">
      <ul class="max-h-64 divide-y divide-slate-200 overflow-y-auto rounded-control border border-slate-200 text-sm">
        <li v-for="(error, index) in result.errors" :key="index" class="flex flex-wrap gap-x-3 px-3 py-2">
          <span class="font-medium text-slate-900">{{ $t('users.import_row', { row: error.row }) }}</span>
          <code class="text-slate-600" dir="ltr">{{ error.field }}</code>
          <span class="text-red-700">{{ error.message }}</span>
        </li>
      </ul>
      <button type="button" class="btn-secondary mt-3" @click="downloadFailed">
        <ArrowDownTrayIcon class="h-5 w-5" aria-hidden="true" />{{ $t('users.download_failed') }}
      </button>
    </div>
    <template #footer>
      <button type="button" class="btn-secondary" @click="reset">{{ $t('users.import_another') }}</button>
      <button type="button" class="btn-primary" @click="$emit('update:modelValue', false)">{{ $t('common.close') }}</button>
    </template>
  </BaseDialog>

  <FormDialog
    v-else
    :model-value="modelValue"
    :title="$t('users.import_users')"
    :subtitle="$t('users.import_csv_description')"
    :saving="saving"
    :submit-label="$t('users.import_users')"
    :errors="errors"
    @update:model-value="$emit('update:modelValue', $event)"
    @clear="clearError"
    @submit="submit"
  >
    <FormField v-slot="{ attrs }" name="file" :label="$t('users.select_file')" required :hint="$t('users.import_hint')" :error="errors.file">
      <div class="flex min-w-0 items-center gap-3">
        <input v-bind="attrs" type="file" accept=".csv,text/csv" class="peer sr-only" @change="pick" />
        <label :for="attrs.id" class="btn-secondary shrink-0 cursor-pointer peer-focus-visible:ring-2 peer-focus-visible:ring-primary-600">
          <ArrowUpTrayIcon class="h-5 w-5" aria-hidden="true" />{{ $t('users.select_file') }}
        </label>
        <span class="truncate text-sm text-slate-600"><bdi>{{ file?.name || $t('users.no_file') }}</bdi></span>
      </div>
    </FormField>
    <p class="text-sm text-slate-600">{{ $t('users.import_password_hint') }}</p>
    <button type="button" class="btn-secondary" @click="downloadTemplate">
      <ArrowDownTrayIcon class="h-5 w-5" aria-hidden="true" />{{ $t('users.download_template') }}
    </button>
    <div>
      <CheckboxField v-model="updateExisting" name="update_existing" :label="$t('users.update_existing_users')" />
    </div>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ArrowDownTrayIcon, ArrowUpTrayIcon } from '@heroicons/vue/24/outline'
import BaseDialog from '@/components/base/BaseDialog.vue'
import CheckboxField from '@/components/base/CheckboxField.vue'
import FormDialog from '@/components/base/FormDialog.vue'
import FormField from '@/components/base/FormField.vue'
import { apiErrorMessage, rules, useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { usersAPI } from '@/services/api'
import { downloadCsv } from '@/utils/csv'
import { formatNumber } from '@/utils/format'

type ImportResult = {
  imported_count: number
  updated_count: number
  failed_count: number
  columns: string[]
  errors: { row: number; field: string; message: string; data: Record<string, string | null> }[]
}

const props = defineProps<{ modelValue: boolean }>()
const emit = defineEmits<{ 'update:modelValue': [value: boolean]; imported: [] }>()
const { t } = useI18n()
const { showToast } = useToast()
const { errors, validate, clearError, applyServerErrors } = useFormErrors()

const file = ref<File | null>(null)
const updateExisting = ref(false)
const saving = ref(false)
const result = ref<ImportResult | null>(null)

const reset = () => {
  file.value = null
  result.value = null
  updateExisting.value = false
  clearError()
}
watch(() => props.modelValue, (open) => open && reset())

const pick = (event: Event) => {
  file.value = (event.target as HTMLInputElement).files?.[0] || null
  clearError('file')
}

const submit = async () => {
  if (saving.value) return
  const valid = validate(
    { file: file.value },
    {
      file: [
        rules.required,
        (value: File) => (!/\.csv$/i.test(value.name) ? t('users.csv_only') : undefined),
        (value: File) => (value.size > 2 * 1024 * 1024 ? t('users.file_too_large') : undefined),
      ],
    },
  )
  if (!valid || !file.value) return
  const body = new FormData()
  body.append('file', file.value)
  body.append('update_existing', updateExisting.value ? '1' : '0')
  saving.value = true
  try {
    const response = await usersAPI.import(body)
    result.value = response.data.data
    if (result.value!.imported_count || result.value!.updated_count) emit('imported')
  } catch (error) {
    if (!applyServerErrors(error)) showToast(apiErrorMessage(error, t('users.error_importing')), 'error')
  } finally {
    saving.value = false
  }
}

const summary = computed(() => [
  { key: 'imported', value: result.value?.imported_count ?? 0, tone: 'text-emerald-700' },
  { key: 'updated', value: result.value?.updated_count ?? 0, tone: 'text-slate-900' },
  { key: 'failed', value: result.value?.failed_count ?? 0, tone: result.value?.failed_count ? 'text-red-700' : 'text-slate-900' },
])

const downloadTemplate = () =>
  downloadCsv(
    [
      ['name', 'email', 'phone', 'role', 'password', 'is_active', 'email_verified'],
      ['Example Student', 'student@example.com', '', 'student', '', '1', '0'],
    ],
    'users-import-template.csv',
  )

const downloadFailed = () => {
  if (!result.value) return
  const columns = result.value.columns
  const failed = new Map<number, { data: Record<string, string | null>; messages: string[] }>()
  for (const error of result.value.errors) {
    const entry = failed.get(error.row) || { data: error.data, messages: [] }
    entry.messages.push(`${error.field}: ${error.message}`)
    failed.set(error.row, entry)
  }
  downloadCsv(
    [[...columns, 'row', 'error'], ...[...failed].map(([row, entry]) => [...columns.map((column) => entry.data[column]), row, entry.messages.join(' | ')])],
    'users-import-failed.csv',
  )
}
</script>
