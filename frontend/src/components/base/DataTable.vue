<template>
  <div class="panel overflow-hidden" :aria-busy="loading">
    <div v-if="$slots.toolbar" class="border-b border-slate-200 px-4 py-3">
      <slot name="toolbar" />
    </div>

    <ErrorState v-if="error && !loading" :message="typeof error === 'string' ? error : undefined" @retry="$emit('retry')" />

    <div v-else-if="loading && !rows.length" role="status" :aria-label="$t('ui.loading')" class="divide-y divide-slate-200">
      <div v-for="row in 5" :key="row" class="flex h-14 items-center gap-4 px-4">
        <Skeleton v-for="column in columns" :key="column.key" class="flex-1" />
      </div>
    </div>

    <slot v-else-if="!rows.length" name="empty" />

    <template v-else>
      <p v-if="loading" role="status" class="border-b border-slate-200 bg-slate-50 px-4 py-1 text-xs text-slate-600">{{ $t('ui.updating') }}</p>
      <div class="hidden overflow-x-auto md:block">
        <table class="data-table">
          <thead>
            <tr>
              <th v-if="selectable" class="w-12 !px-2">
                <label class="check-hit">
                  <input
                    type="checkbox"
                    class="form-checkbox"
                    :checked="allSelected"
                    :indeterminate.prop="selected.length > 0 && !allSelected"
                    :aria-label="$t('ui.select_all')"
                    @change="toggleAll"
                  />
                </label>
              </th>
              <th
                v-for="column in columns"
                :key="column.key"
                scope="col"
                :class="column.align === 'end' ? '!text-end' : ''"
                :aria-sort="sortState(column)"
              >
                <button
                  v-if="column.sortable"
                  type="button"
                  class="inline-flex min-h-10 items-center gap-1 hover:text-slate-900"
                  @click="toggleSort(column.key)"
                >
                  {{ column.label }}
                  <component :is="sortIcon(column.key)" class="h-4 w-4" aria-hidden="true" />
                </button>
                <template v-else>{{ column.label }}</template>
              </th>
              <th v-if="$slots.actions" scope="col" class="w-16 !text-end">{{ $t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in rows" :key="row.id" :class="{ 'bg-primary-50': isSelected(row) }">
              <td v-if="selectable" class="!px-2">
                <label class="check-hit">
                  <input
                    type="checkbox"
                    class="form-checkbox"
                    :checked="isSelected(row)"
                    :aria-label="$t('ui.select_row', { name: rowLabel(row) })"
                    @change="toggle(row)"
                  />
                </label>
              </td>
              <td v-for="column in columns" :key="column.key" :class="column.align === 'end' ? 'text-end tabular-nums' : ''">
                <slot :name="`cell-${column.key}`" :row="row">{{ row[column.key] ?? '—' }}</slot>
              </td>
              <td v-if="$slots.actions" class="text-end">
                <slot name="actions" :row="row" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <ul class="divide-y divide-slate-200 md:hidden">
        <li v-for="row in rows" :key="row.id" class="p-4" :class="{ 'bg-primary-50': isSelected(row) }">
          <div class="flex items-start gap-2">
            <label v-if="selectable" class="check-hit -ms-2 shrink-0">
              <input
                type="checkbox"
                class="form-checkbox"
                :checked="isSelected(row)"
                :aria-label="$t('ui.select_row', { name: rowLabel(row) })"
                @change="toggle(row)"
              />
            </label>
            <div class="min-w-0 flex-1 font-medium">
              <slot :name="`cell-${columns[0].key}`" :row="row">{{ row[columns[0].key] ?? '—' }}</slot>
            </div>
            <div v-if="$slots.actions" class="shrink-0">
              <slot name="actions" :row="row" />
            </div>
          </div>
          <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2">
            <div v-for="column in columns.slice(1)" :key="column.key" class="min-w-0">
              <dt class="text-xs text-slate-600">{{ column.label }}</dt>
              <dd class="mt-0.5 break-words text-sm">
                <slot :name="`cell-${column.key}`" :row="row">{{ row[column.key] ?? '—' }}</slot>
              </dd>
            </div>
          </dl>
        </li>
      </ul>
    </template>

    <div v-if="$slots.footer && rows.length && !error" class="border-t border-slate-200 px-4 py-3">
      <slot name="footer" />
    </div>
  </div>
</template>

<script lang="ts">
export type Column = { key: string; label: string; sortable?: boolean; align?: 'start' | 'end' }
export type Sort = { key: string; dir: 'asc' | 'desc' }
</script>

<script setup lang="ts">
import { computed } from 'vue'
import { ChevronDownIcon, ChevronUpDownIcon, ChevronUpIcon } from '@heroicons/vue/24/outline'
import ErrorState from './ErrorState.vue'
import Skeleton from './Skeleton.vue'

const props = withDefaults(
  defineProps<{
    columns: Column[]
    rows: any[]
    loading?: boolean
    error?: boolean | string
    selectable?: boolean
    selected?: number[]
    sort?: Sort | null
    rowLabel?: (row: any) => string
  }>(),
  { selected: () => [], rowLabel: (row: any) => String(row.name || row.title || row.id) },
)

const emit = defineEmits<{ retry: []; 'update:selected': [ids: number[]]; 'update:sort': [sort: Sort] }>()

const isSelected = (row: any) => props.selected.includes(row.id)
const allSelected = computed(() => props.rows.length > 0 && props.rows.every(isSelected))
const toggle = (row: any) =>
  emit('update:selected', isSelected(row) ? props.selected.filter((id) => id !== row.id) : [...props.selected, row.id])
const toggleAll = () => emit('update:selected', allSelected.value ? [] : props.rows.map((row) => row.id))

const sortState = (column: Column) => {
  if (!column.sortable) return undefined
  if (props.sort?.key !== column.key) return 'none'
  return props.sort.dir === 'asc' ? 'ascending' : 'descending'
}
const sortIcon = (key: string) => (props.sort?.key !== key ? ChevronUpDownIcon : props.sort.dir === 'asc' ? ChevronUpIcon : ChevronDownIcon)
const toggleSort = (key: string) =>
  emit('update:sort', { key, dir: props.sort?.key === key && props.sort.dir === 'asc' ? 'desc' : 'asc' })
</script>
