<template>
  <section class="space-y-3 pt-2">
    <div>
      <h3 class="text-base font-semibold text-slate-900">{{ $t('quizzes.allowances.title') }}</h3>
      <p v-if="unlimited" class="mt-1 rounded-lg bg-slate-50 p-3 text-sm text-slate-700">{{ $t('quizzes.allowances.unlimited_notice') }}</p>
      <p v-else class="mt-1 text-sm text-slate-600">{{ $t('quizzes.allowances.help') }}</p>
    </div>

    <DataTable :columns="columns" :rows="rows" :loading="loading" :error="loadError || false" @retry="load">
      <template #empty>
        <p class="px-4 py-8 text-center text-sm text-slate-600">{{ $t('quizzes.allowances.empty') }}</p>
      </template>
      <template #cell-name="{ row }">
        <span class="block font-medium text-slate-900">{{ row.name }}</span>
        <span class="block break-all text-xs font-normal text-slate-600">{{ row.email }}</span>
      </template>
      <template #cell-extra_attempts="{ row }">
        <form novalidate class="flex flex-wrap items-center gap-2" @submit.prevent="save(row)">
          <input
            v-model.number="drafts[row.id]"
            type="number"
            min="0"
            :max="maxExtra"
            step="1"
            class="form-number !w-20"
            :disabled="saving[row.id]"
            :aria-label="$t('quizzes.allowances.input_label', { name: row.name })"
            :aria-invalid="errors[row.id] ? 'true' : undefined"
            @input="delete errors[row.id]"
          />
          <button
            type="submit"
            class="btn-secondary"
            :disabled="saving[row.id] || drafts[row.id] === row.extra_attempts"
            :aria-label="$t('quizzes.allowances.save_label', { name: row.name })"
          >
            {{ saving[row.id] ? $t('common.saving') : $t('common.save') }}
          </button>
        </form>
        <p v-if="errors[row.id]" role="alert" class="form-error mt-1">{{ errors[row.id] }}</p>
      </template>
      <template #cell-effective_limit="{ row }">{{ limitText(row.effective_limit) }}</template>
      <template #cell-remaining_attempts="{ row }">{{ limitText(row.remaining_attempts) }}</template>
      <template #cell-updated_at="{ row }">
        <template v-if="row.updated_at">
          <span class="block">{{ row.granted_by?.name || '—' }}</span>
          <span class="block text-xs text-slate-600">{{ formatChangedAt(row.updated_at) }}</span>
        </template>
        <template v-else>—</template>
      </template>
      <template v-if="lastPage > 1" #footer>
        <Pagination :page="page" :last-page="lastPage" @update:page="goTo" />
      </template>
    </DataTable>
  </section>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import DataTable, { type Column } from '@/components/base/DataTable.vue'
import Pagination from '@/components/base/Pagination.vue'
import { apiErrorMessage } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { quizzesAPI } from '@/services/api'

type AllowanceRow = {
  id: number
  name: string
  email: string
  attempts_used: number
  extra_attempts: number
  effective_limit: number | null
  remaining_attempts: number | null
  granted_by: { id: number; name: string } | null
  updated_at: string | null
}

const props = defineProps<{ quizId: number }>()
const { t, locale } = useI18n()
const { showToast } = useToast()

const rows = ref<AllowanceRow[]>([])
const drafts = ref<Record<number, number | ''>>({})
const errors = ref<Record<number, string>>({})
const saving = ref<Record<number, boolean>>({})
const loading = ref(true)
const loadError = ref('')
const unlimited = ref(false)
const maxExtra = ref(0)
const page = ref(1)
const lastPage = ref(1)

const columns = computed<Column[]>(() =>
  ['name', 'attempts_used', 'extra_attempts', 'effective_limit', 'remaining_attempts', 'updated_at']
    .filter((key) => !(unlimited.value && key === 'extra_attempts'))
    .map((key) => ({ key, label: t(`quizzes.allowances.${key}`) })),
)

const limitText = (value: number | null) => value ?? t('quizzes.allowances.unlimited')
const formatChangedAt = (value: string) =>
  new Intl.DateTimeFormat(`${locale.value === 'ar' ? 'ar-EG' : 'en-GB'}-u-nu-latn`, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value))

const load = async () => {
  loading.value = true
  loadError.value = ''
  try {
    const { data } = (await quizzesAPI.getAttemptAllowances(props.quizId, page.value)).data
    unlimited.value = data.unlimited
    maxExtra.value = data.max_extra_attempts
    rows.value = data.students.data
    lastPage.value = data.students.last_page
    drafts.value = Object.fromEntries(rows.value.map((row) => [row.id, row.extra_attempts]))
    errors.value = {}
  } catch (error) {
    loadError.value = apiErrorMessage(error, t('ui.load_error'))
  } finally {
    loading.value = false
  }
}

const goTo = (next: number) => {
  page.value = next
  load()
}

const save = async (row: AllowanceRow) => {
  if (saving.value[row.id]) return
  const value = drafts.value[row.id]
  if (typeof value !== 'number' || !Number.isInteger(value) || value < 0 || value > maxExtra.value) {
    errors.value[row.id] = t('quizzes.allowances.invalid', { max: maxExtra.value })
    return
  }

  saving.value[row.id] = true
  delete errors.value[row.id]
  try {
    const { data } = (await quizzesAPI.setAttemptAllowance(props.quizId, row.id, value)).data
    rows.value = rows.value.map((item) => (item.id === row.id ? data : item))
    drafts.value[row.id] = data.extra_attempts
    showToast(t('quizzes.allowances.saved', { name: row.name }), 'success')
  } catch (error: any) {
    const message = apiErrorMessage(error)
    if (error?.response?.status === 422) errors.value[row.id] = message
    showToast(message, 'error')
  } finally {
    saving.value[row.id] = false
  }
}

onMounted(load)
</script>
