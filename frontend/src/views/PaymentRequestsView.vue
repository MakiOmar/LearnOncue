<template>
  <div>
    <PageHeader :title="$t('queues.payments_title')" :subtitle="$t('queues.payments_subtitle')" />

    <FilterBar
      v-model:search="search"
      :search-label="$t('queues.payments_search')"
      :searching="loading"
      :chips="chips"
      :count="total"
      @clear="clear"
      @remove="removeFilter"
    >
      <FilterSelect v-model="filters.status" :label="$t('common.status')" :options="statusOptions" />
      <div v-for="key in dateKeys" :key="key" class="min-w-[calc(50%-6px)] flex-1 md:min-w-40 md:flex-none">
        <label :for="`payment-${key}`" class="form-label">{{ $t(`queues.${key}`) }}</label>
        <input
          :id="`payment-${key}`"
          v-model="filters[key]"
          type="date"
          class="input-field"
          :min="key === 'date_to' ? filters.date_from || undefined : undefined"
          :max="key === 'date_from' ? filters.date_to || undefined : undefined"
        />
      </div>
    </FilterBar>

    <DataTable
      v-model:selected="selected"
      v-model:sort="sort"
      :columns="columns"
      :rows="rows"
      :loading="loading"
      :error="error"
      :selectable="rows.some(isPending)"
      :row-label="name"
      @retry="load"
    >
      <template v-if="selectedRows.length" #toolbar>
        <BulkBar :names="selectedRows.map(name)" :total="rows.length" @clear="selected = []">
          <button type="button" class="btn-secondary" :disabled="busy || !pendingSelection.length" @click="approve(pendingSelection)">{{ $t('queues.payment_approve') }}</button>
          <button type="button" class="btn-danger" :disabled="busy || !pendingSelection.length" @click="reject(pendingSelection)">{{ $t('queues.reject') }}</button>
        </BulkBar>
      </template>
      <template #empty>
        <EmptyState v-if="filtered" variant="no-results" :entity="$t('queues.payments_entity')" @clear="clear" />
        <EmptyState v-else variant="clear" :title="$t('queues.payments_clear')" :description="$t('queues.payments_clear_body')">
          <template #action>
            <button type="button" class="btn-secondary" @click="filters.status = ''">{{ $t('queues.show_all') }}</button>
          </template>
        </EmptyState>
      </template>
      <template #cell-student="{ row }">
        <p class="font-medium text-slate-900">{{ name(row) }}</p>
        <p class="truncate text-xs font-normal text-slate-600"><bdi dir="ltr">{{ row.user?.email }}</bdi></p>
      </template>
      <template #cell-course="{ row }">{{ localizedName(row.course, 'title') || '—' }}</template>
      <template #cell-amount="{ row }"><span class="whitespace-nowrap font-semibold tabular-nums text-slate-900">{{ formatCurrency(row.amount, row.currency_code) }}</span></template>
      <template #cell-method="{ row }">
        <p>{{ $t(`queues.method_${row.payment_method}`) }}</p>
        <p class="break-all font-mono text-xs text-slate-600"><bdi dir="ltr">{{ row.raw_reference }}</bdi></p>
        <p v-if="row.notes" class="mt-1 max-w-64 break-words text-xs text-slate-600">{{ row.notes }}</p>
      </template>
      <template #cell-created_at="{ row }"><span :title="formatAbsoluteDate(row.created_at)">{{ formatDate(row.created_at) }}</span></template>
      <template #cell-status="{ row }">
        <span class="chip" :class="REVIEW_CHIPS[row.status] || 'chip-neutral'">{{ $t(`queues.status_${row.status}`) }}</span>
        <p v-if="row.rejection_reason" class="mt-1 max-w-64 break-words text-xs text-slate-600">{{ row.rejection_reason }}</p>
      </template>
      <template #actions="{ row }">
        <RowActions v-if="actionsFor(row).some((action) => !action.hidden)" :label="name(row)" :disabled="busy" :actions="actionsFor(row)" />
        <span v-else class="text-xs text-slate-600">{{ $t('queues.done') }}</span>
      </template>
      <template #footer><Pagination v-model:page="page" v-model:per-page="perPage" :last-page="lastPage" /></template>
    </DataTable>

    <RejectDialog v-model="rejectOpen" :target="rejectTarget" :saving="busy" @submit="confirmReject" />
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { CheckCircleIcon, LockOpenIcon, XCircleIcon } from '@heroicons/vue/24/outline'
import EmptyState from '@/components/EmptyState.vue'
import RejectDialog from '@/components/admin/RejectDialog.vue'
import BulkBar from '@/components/base/BulkBar.vue'
import DataTable, { type Column } from '@/components/base/DataTable.vue'
import FilterBar from '@/components/base/FilterBar.vue'
import FilterSelect from '@/components/base/FilterSelect.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import Pagination from '@/components/base/Pagination.vue'
import RowActions, { type RowAction } from '@/components/base/RowActions.vue'
import { apiErrorMessage } from '@/composables/useFormErrors'
import { useListQuery } from '@/composables/useListQuery'
import { pendingFirst, queueChips, REVIEW_CHIPS, useQueueReview } from '@/composables/useQueueReview'
import { confirmAction } from '@/composables/useSwal'
import { useToast } from '@/composables/useToast'
import api from '@/services/api'
import { formatAbsoluteDate, formatCurrency, formatDate, localizedName } from '@/utils/format'

const { t } = useI18n()
const { showToast } = useToast()
const dateKeys = ['date_from', 'date_to'] as const

const { search, filters, page, perPage, sort, rows, total, lastPage, loading, error, selected, selectedRows, filtered, load, clear, removeFilter } = useListQuery({
  filters: { status: 'pending', date_from: '', date_to: '' },
  fetch: (params) => api.get('/payment-requests', { params: pendingFirst(params, params.status) }),
  sortable: ['created_at', 'amount', 'status'],
})

const name = (row: any) => row.user?.name || '—'
const isPending = (row: any) => row.status === 'pending'
const pendingSelection = computed(() => selectedRows.value.filter(isPending))

const statusOptions = computed(() => ['pending', 'approved', 'rejected'].map((value) => ({ value, label: t(`queues.status_${value}`) })))
const chips = computed(() =>
  queueChips(filters, 'status', 'pending', {
    status: [t('common.status'), statusOptions.value],
    date_from: [t('queues.date_from'), []],
    date_to: [t('queues.date_to'), []],
  }),
)
const columns = computed<Column[]>(() => [
  { key: 'student', label: t('queues.student') },
  { key: 'course', label: t('courses.course'), hideBelowLg: true },
  { key: 'amount', label: t('queues.amount'), sortable: true, align: 'end' },
  { key: 'method', label: t('queues.method') },
  { key: 'created_at', label: t('queues.requested_at'), sortable: true, hideBelowLg: true },
  { key: 'status', label: t('common.status'), sortable: true },
])

const { busy, approve, reject, rejectOpen, rejectTarget, confirmReject } = useQueueReview({
  kind: 'payment',
  name,
  approve: (row) => api.post(`/payment-requests/${row.id}/approve`),
  reject: (row, rejection_reason) => api.post(`/payment-requests/${row.id}/reject`, { rejection_reason }),
  bulk: (action, ids, rejection_reason) => api.post('/payment-requests/bulk-review', { action, ids, rejection_reason }),
  reload: load,
})

const release = async (row: any) => {
  const result = await confirmAction({
    title: t('queues.release_reference'),
    text: t('queues.release_reference_text', { reference: row.raw_reference }),
    confirmText: t('queues.release_reference'),
    confirmColor: 'warning',
  })
  if (!result.isConfirmed) return
  busy.value = true
  try {
    await api.post(`/payment-requests/${row.id}/release-reference`)
    showToast(t('queues.reference_released'), 'success')
    await load()
  } catch (err) {
    showToast(apiErrorMessage(err), 'error')
  } finally {
    busy.value = false
  }
}

const actionsFor = (row: any): RowAction[] => [
  { key: 'approve', label: t('queues.payment_approve'), icon: CheckCircleIcon, hidden: !isPending(row), onSelect: () => approve([row]) },
  { key: 'release', label: t('queues.release_reference'), icon: LockOpenIcon, hidden: row.status !== 'rejected' || !row.normalized_reference, onSelect: () => release(row) },
  { key: 'reject', label: t('queues.reject'), icon: XCircleIcon, danger: true, hidden: !isPending(row), onSelect: () => reject([row]) },
]
</script>
