<template>
  <div>
    <PageHeader :title="$t('queues.teachers_title')" :subtitle="$t('queues.teachers_subtitle')" />

    <FilterBar
      v-model:search="search"
      :search-label="$t('queues.teachers_search')"
      :searching="loading"
      :chips="chips"
      :count="total"
      @clear="clear"
      @remove="removeFilter"
    >
      <FilterSelect v-model="filters.approval_status" :label="$t('common.status')" :options="statusOptions" />
    </FilterBar>

    <DataTable
      v-model:selected="selected"
      v-model:sort="sort"
      :columns="columns"
      :rows="rows"
      :loading="loading"
      :error="error"
      :selectable="rows.some(isPending)"
      @retry="load"
    >
      <template v-if="selectedRows.length" #toolbar>
        <BulkBar :names="selectedRows.map((row) => row.name)" :total="rows.length" @clear="selected = []">
          <button type="button" class="btn-secondary" :disabled="busy || !pendingSelection.length" @click="approve(pendingSelection)">{{ $t('queues.teacher_approve') }}</button>
          <button type="button" class="btn-danger" :disabled="busy || !pendingSelection.length" @click="reject(pendingSelection)">{{ $t('queues.reject') }}</button>
        </BulkBar>
      </template>
      <template #empty>
        <EmptyState v-if="filtered" variant="no-results" :entity="$t('queues.teachers_entity')" @clear="clear" />
        <EmptyState v-else variant="clear" :title="$t('queues.teachers_clear')" :description="$t('queues.teachers_clear_body')">
          <template #action>
            <button type="button" class="btn-secondary" @click="filters.approval_status = ''">{{ $t('queues.show_all') }}</button>
          </template>
        </EmptyState>
      </template>
      <template #cell-name="{ row }">
        <div class="flex min-w-0 items-center gap-3">
          <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary-50 text-sm font-semibold text-primary-700" aria-hidden="true">
            {{ (row.name || '?').charAt(0).toUpperCase() }}
          </span>
          <div class="min-w-0">
            <p class="truncate font-medium text-slate-900">{{ row.name }}</p>
            <p class="truncate text-xs font-normal text-slate-600"><bdi dir="ltr">{{ row.email }}</bdi></p>
          </div>
        </div>
      </template>
      <template #cell-subjects="{ row }">
        <div v-if="row.subjects?.length" class="flex flex-wrap gap-1">
          <span v-for="subject in row.subjects" :key="subject.id" class="chip chip-neutral">{{ localizedName(subject) }}</span>
        </div>
        <span v-else>—</span>
      </template>
      <template #cell-created_at="{ row }"><span :title="formatAbsoluteDate(row.created_at)">{{ formatDate(row.created_at) }}</span></template>
      <template #cell-approval_status="{ row }">
        <span class="chip" :class="REVIEW_CHIPS[row.approval_status] || 'chip-neutral'">{{ $t(`queues.status_${row.approval_status || 'approved'}`) }}</span>
        <p v-if="row.rejection_reason" class="mt-1 max-w-64 break-words text-xs text-slate-600">{{ row.rejection_reason }}</p>
      </template>
      <template #actions="{ row }">
        <RowActions v-if="row.approval_status !== 'approved'" :label="row.name" :disabled="busy" :actions="actionsFor(row)" />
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
import { CheckCircleIcon, XCircleIcon } from '@heroicons/vue/24/outline'
import EmptyState from '@/components/EmptyState.vue'
import RejectDialog from '@/components/admin/RejectDialog.vue'
import BulkBar from '@/components/base/BulkBar.vue'
import DataTable, { type Column } from '@/components/base/DataTable.vue'
import FilterBar from '@/components/base/FilterBar.vue'
import FilterSelect from '@/components/base/FilterSelect.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import Pagination from '@/components/base/Pagination.vue'
import RowActions, { type RowAction } from '@/components/base/RowActions.vue'
import { useListQuery } from '@/composables/useListQuery'
import { pendingFirst, queueChips, REVIEW_CHIPS, useQueueReview } from '@/composables/useQueueReview'
import api, { usersAPI } from '@/services/api'
import { formatAbsoluteDate, formatDate, localizedName } from '@/utils/format'

const { t } = useI18n()

const { search, filters, page, perPage, sort, rows, total, lastPage, loading, error, selected, selectedRows, filtered, load, clear, removeFilter } = useListQuery({
  filters: { approval_status: 'pending' },
  fetch: (params) => usersAPI.getAll({ ...pendingFirst(params, params.approval_status), role: 'teacher,school_teacher' }),
  sortable: ['name', 'created_at'],
})

const isPending = (row: any) => row.approval_status === 'pending'
const pendingSelection = computed(() => selectedRows.value.filter(isPending))

const statusOptions = computed(() => ['pending', 'approved', 'rejected'].map((value) => ({ value, label: t(`queues.status_${value}`) })))
const chips = computed(() => queueChips(filters, 'approval_status', 'pending', { approval_status: [t('common.status'), statusOptions.value] }))
const columns = computed<Column[]>(() => [
  { key: 'name', label: t('queues.teacher'), sortable: true },
  { key: 'subjects', label: t('queues.subjects'), hideBelowLg: true },
  { key: 'created_at', label: t('queues.applied_at'), sortable: true },
  { key: 'approval_status', label: t('common.status') },
])

const { busy, approve, reject, rejectOpen, rejectTarget, confirmReject } = useQueueReview({
  kind: 'teacher',
  name: (row) => row.name,
  approve: (row) => api.post(`/users/${row.id}/approve-teacher`),
  reject: (row, rejection_reason) => api.post(`/users/${row.id}/reject-teacher`, { rejection_reason }),
  bulk: (action, user_ids, rejection_reason) => api.post('/users/bulk-review-teachers', { action, user_ids, rejection_reason }),
  reload: load,
})

const actionsFor = (row: any): RowAction[] => [
  { key: 'approve', label: t('queues.teacher_approve'), icon: CheckCircleIcon, onSelect: () => approve([row]) },
  { key: 'reject', label: t('queues.reject'), icon: XCircleIcon, danger: true, hidden: !isPending(row), onSelect: () => reject([row]) },
]
</script>
