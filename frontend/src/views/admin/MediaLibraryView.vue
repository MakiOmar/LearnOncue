<template>
  <div @dragover.prevent @drop.prevent="onDrop">
    <PageHeader :title="$t('media.media_library')" :subtitle="$t('dashboard.media_library_description')" />

    <FilterBar
      v-model:search="search"
      class="z-20 lg:sticky lg:top-20"
      :search-label="$t('media.search_media')"
      :searching="loading"
      :chips="chips"
      :count="total"
      @clear="clear"
      @remove="removeFilter"
    >
      <FilterSelect v-model="filters.type" :label="$t('media.file_type')" :options="typeOptions" :all-label="$t('media.all_media')" />
      <FilterSelect v-model="sortValue" :label="$t('media.sort_by')" :options="sortOptions" :all-label="false" />
      <template #actions>
        <div class="flex rounded-control border border-slate-300" role="group" :aria-label="$t('media.view_mode')">
          <button
            v-for="mode in modes"
            :key="mode.id"
            type="button"
            class="btn-icon"
            :class="{ '!bg-primary-50 !text-primary-700': viewMode === mode.id }"
            :aria-label="$t(`media.${mode.id}_view`)"
            :title="$t(`media.${mode.id}_view`)"
            :aria-pressed="viewMode === mode.id"
            @click="viewMode = mode.id"
          >
            <component :is="mode.icon" class="h-5 w-5" aria-hidden="true" />
          </button>
        </div>
        <button type="button" class="btn-primary" @click="uploadOpen = true">
          <ArrowUpTrayIcon class="h-5 w-5" aria-hidden="true" />{{ $t('media.upload_new') }}
        </button>
      </template>
    </FilterBar>

    <section v-if="queue.length" class="card mb-6" :aria-label="$t('media.upload_queue')">
      <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-base font-semibold text-slate-900">
          {{ $t('media.upload_queue') }}
          <span v-if="failedCount" class="chip chip-danger ms-2">{{ $t('media.failed_uploads', { count: failedCount }) }}</span>
        </h2>
        <button v-if="queue.some((item) => item.status === 'error' || item.status === 'done')" type="button" class="btn-ghost" @click="clearFinished">
          {{ $t('media.clear_finished') }}
        </button>
      </div>
      <ul class="space-y-3" aria-live="polite">
        <li v-for="item in queue" :key="item.id" class="flex flex-wrap items-center gap-3">
          <div class="min-w-0 flex-1 basis-48">
            <div class="mb-1 flex justify-between gap-2 text-sm">
              <bdi dir="ltr" class="truncate text-slate-800">{{ item.file.name }}</bdi>
              <span class="shrink-0 text-slate-600">
                <template v-if="item.status === 'uploading'"><bdi dir="ltr">{{ item.progress }}%</bdi></template>
                <template v-else>{{ $t(`media.queue_${item.status}`) }}</template>
              </span>
            </div>
            <div class="h-2 rounded-full bg-slate-200">
              <div
                class="h-2 rounded-full"
                :class="item.status === 'error' ? 'bg-red-600' : item.status === 'done' ? 'bg-emerald-600' : 'bg-primary-600'"
                :style="{ width: `${item.status === 'error' ? 100 : item.progress}%` }"
              />
            </div>
            <p v-if="item.error" class="form-error">{{ item.error }}</p>
          </div>
          <div v-if="item.status === 'error'" class="flex items-center gap-1">
            <button v-if="item.retryable" type="button" class="btn-secondary" @click="retry(item)">{{ $t('media.retry') }}</button>
            <button type="button" class="btn-icon" :aria-label="`${$t('common.close')}: ${item.file.name}`" @click="dismiss(item.id)">
              <XMarkIcon class="h-5 w-5" aria-hidden="true" />
            </button>
          </div>
        </li>
      </ul>
    </section>

    <DataTable
      v-if="viewMode === 'list'"
      v-model:selected="selected"
      v-model:sort="sort"
      :columns="columns"
      :rows="rows"
      :loading="loading"
      :error="error"
      selectable
      :row-label="title"
      @retry="load"
    >
      <template v-if="selectedRows.length" #toolbar>
        <BulkBar :names="selectedRows.map(title)" :total="rows.length" @clear="selected = []">
          <button type="button" class="btn-danger" :disabled="busy" @click="bulkDelete">{{ $t('media.delete_selected') }}</button>
        </BulkBar>
      </template>
      <template #empty>
        <EmptyState :variant="filtered ? 'no-results' : 'empty'" :entity="$t('ui.entities.media')" @clear="clear">
          <template v-if="!filtered" #action>
            <button type="button" class="btn-link min-h-10" @click="uploadOpen = true">{{ $t('media.upload_first_file') }}</button>
          </template>
        </EmptyState>
      </template>
      <template #cell-original_filename="{ row }">
        <div class="flex min-w-0 items-center gap-3">
          <img v-if="row.type === 'image'" :src="row.url" alt="" loading="lazy" class="h-10 w-10 shrink-0 rounded-control object-cover" />
          <span v-else class="flex h-10 w-10 shrink-0 items-center justify-center rounded-control bg-slate-100" aria-hidden="true">
            <component :is="iconFor(row)" class="h-5 w-5 text-slate-500" />
          </span>
          <div class="min-w-0">
            <p class="truncate font-medium text-slate-900">{{ title(row) }}</p>
            <p class="truncate text-xs text-slate-600"><bdi dir="ltr">{{ mediaFileName(row) }}</bdi></p>
          </div>
        </div>
      </template>
      <template #cell-type="{ row }">{{ mediaTypeLabel(row) }}</template>
      <template #cell-file_size="{ row }"><bdi dir="ltr">{{ formatBytes(row.file_size) }}</bdi></template>
      <template #cell-created_at="{ row }">{{ formatDate(row.created_at) }}</template>
      <template #actions="{ row }"><RowActions :label="title(row)" :actions="actionsFor(row)" /></template>
      <template #footer><Pagination v-model:page="page" v-model:per-page="perPage" :last-page="lastPage" /></template>
    </DataTable>

    <template v-else>
      <div v-if="loading" class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5" role="status" :aria-label="$t('ui.loading')">
        <Skeleton v-for="index in 10" :key="index" h="200px" rounded="rounded-container" />
      </div>
      <div v-else-if="error" class="panel"><ErrorState @retry="load" /></div>
      <div v-else-if="!rows.length" class="panel">
        <EmptyState :variant="filtered ? 'no-results' : 'empty'" :entity="$t('ui.entities.media')" @clear="clear">
          <template v-if="!filtered" #action>
            <button type="button" class="btn-link min-h-10" @click="uploadOpen = true">{{ $t('media.upload_first_file') }}</button>
          </template>
        </EmptyState>
      </div>
      <template v-else>
        <div v-if="selectedRows.length" class="card mb-4 !p-3">
          <BulkBar :names="selectedRows.map(title)" :total="rows.length" @clear="selected = []">
            <button type="button" class="btn-danger" :disabled="busy" @click="bulkDelete">{{ $t('media.delete_selected') }}</button>
          </BulkBar>
        </div>
        <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
          <li
            v-for="row in rows"
            :key="row.id"
            class="panel relative overflow-hidden"
            :class="{ 'ring-2 ring-primary-600': selected.includes(row.id) }"
          >
            <label class="check-hit absolute start-1 top-1 z-10 rounded-control bg-white/90">
              <input
                v-model="selected"
                type="checkbox"
                class="form-checkbox"
                :value="row.id"
                :aria-label="$t('ui.select_row', { name: title(row) })"
              />
            </label>
            <div class="absolute end-1 top-1 z-10 rounded-control bg-white/90">
              <RowActions :label="title(row)" :actions="actionsFor(row)" />
            </div>
            <button type="button" class="block w-full text-start" @click="detail = row">
              <span class="flex aspect-[4/3] items-center justify-center bg-slate-100">
                <img v-if="row.type === 'image'" :src="row.url" :alt="row.alt_text || ''" loading="lazy" class="h-full w-full object-cover" />
                <component :is="iconFor(row)" v-else class="h-10 w-10 text-slate-500" aria-hidden="true" />
              </span>
              <span class="block space-y-0.5 p-3">
                <span class="block truncate text-sm font-medium text-slate-900">{{ title(row) }}</span>
                <span class="block truncate text-xs text-slate-600"><bdi dir="ltr">{{ mediaFileName(row) }}</bdi></span>
                <span class="block truncate text-xs text-slate-600">{{ mediaTypeLabel(row) }} · <bdi dir="ltr">{{ formatBytes(row.file_size) }}</bdi></span>
              </span>
            </button>
          </li>
        </ul>
        <div class="mt-6"><Pagination v-model:page="page" v-model:per-page="perPage" :last-page="lastPage" /></div>
      </template>
    </template>

    <BaseDialog v-model="uploadOpen" :title="$t('media.upload_files')" size="sm">
      <div
        class="space-y-3 rounded-container border-2 border-dashed p-8 text-center"
        :class="dragging ? 'border-primary-500 bg-primary-50' : 'border-slate-300'"
        @dragover.prevent="dragging = true"
        @dragleave.prevent="dragging = false"
        @drop.prevent.stop="onDrop"
      >
        <ArrowUpTrayIcon class="mx-auto h-10 w-10 text-slate-500" aria-hidden="true" />
        <p class="text-sm text-slate-700">{{ $t('media.drag_drop_files') }}</p>
        <button type="button" class="btn-primary" @click="fileInput?.click()">{{ $t('media.select_files') }}</button>
        <input ref="fileInput" type="file" multiple class="hidden" :accept="MEDIA_ACCEPT" @change="onSelect" />
      </div>
      <ul class="form-help mt-4 list-disc space-y-1 ps-5">
        <li>{{ $t('media.validation.max_file_size') }}</li>
        <li>{{ $t('media.validation.max_files_per_upload') }}</li>
        <li>{{ $t('media.validation.allowed_file_types') }}</li>
      </ul>
    </BaseDialog>

    <MediaDetailModal v-if="detail" :media="detail" @close="detail = null" @updated="onUpdated" />
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import {
  ArchiveBoxIcon,
  ArrowTopRightOnSquareIcon,
  ArrowUpTrayIcon,
  Bars3Icon,
  DocumentIcon,
  FilmIcon,
  MusicalNoteIcon,
  PencilSquareIcon,
  Squares2X2Icon,
  TrashIcon,
  XMarkIcon,
} from '@heroicons/vue/24/outline'
import EmptyState from '@/components/EmptyState.vue'
import MediaDetailModal from '@/components/MediaDetailModal.vue'
import BaseDialog from '@/components/base/BaseDialog.vue'
import BulkBar from '@/components/base/BulkBar.vue'
import DataTable, { type Column, type Sort } from '@/components/base/DataTable.vue'
import ErrorState from '@/components/base/ErrorState.vue'
import FilterBar from '@/components/base/FilterBar.vue'
import FilterSelect from '@/components/base/FilterSelect.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import Pagination from '@/components/base/Pagination.vue'
import RowActions, { type RowAction } from '@/components/base/RowActions.vue'
import Skeleton from '@/components/base/Skeleton.vue'
import { apiErrorMessage } from '@/composables/useFormErrors'
import { filterChips, useListQuery } from '@/composables/useListQuery'
import { confirmAction, confirmDelete } from '@/composables/useSwal'
import { useToast } from '@/composables/useToast'
import { mediaAPI } from '@/services/api'
import { formatBytes, formatDate } from '@/utils/format'
import { fileExtension, MEDIA_ACCEPT, MEDIA_EXTENSIONS, MEDIA_MAX_MB, mediaFileName, mediaTypeLabel, uploadMediaFile } from '@/utils/media'

const MAX_FILES = 10
const { t } = useI18n()
const { showToast } = useToast()

const { search, filters, page, perPage, sort, rows, total, lastPage, loading, error, selected, selectedRows, filtered, load, clear, removeFilter } =
  useListQuery({
    filters: { type: '' },
    fetch: mediaAPI.getMedia,
    sortable: ['created_at', 'original_filename', 'file_size', 'type'],
    perPage: 30,
  })

const modes = [
  { id: 'grid', icon: Squares2X2Icon },
  { id: 'list', icon: Bars3Icon },
] as const
const viewMode = ref<'grid' | 'list'>('grid')
const detail = ref<any>(null)
const busy = ref(false)

const title = (row: any): string => row.title || mediaFileName(row)
const iconFor = (row: any) => ({ video: FilmIcon, audio: MusicalNoteIcon, archive: ArchiveBoxIcon })[row.type as string] || DocumentIcon

const typeOptions = computed(() =>
  ['image', 'video', 'audio', 'document', 'archive'].map((value) => ({ value, label: t(`media.type_${value}`) })),
)
const chips = computed(() => filterChips(filters, { type: [t('media.file_type'), typeOptions.value] }))

const sorts: Record<string, string> = {
  'created_at:desc': 'sort_newest',
  'created_at:asc': 'sort_oldest',
  'original_filename:asc': 'sort_name',
  'original_filename:desc': 'sort_name_desc',
  'file_size:desc': 'sort_size',
  'file_size:asc': 'sort_size_asc',
}
const sortOptions = computed(() => Object.entries(sorts).map(([value, key]) => ({ value, label: t(`media.${key}`) })))
const sortValue = computed({
  get: () => `${sort.value.key}:${sort.value.dir}`,
  set: (value: string) => {
    const [key, dir] = value.split(':')
    sort.value = { key, dir: dir as Sort['dir'] }
  },
})

const columns = computed<Column[]>(() => [
  { key: 'original_filename', label: t('media.file_name'), sortable: true },
  { key: 'type', label: t('media.file_type') },
  { key: 'file_size', label: t('media.file_size'), sortable: true },
  { key: 'created_at', label: t('media.uploaded_on'), sortable: true, hideBelowLg: true },
])

const onUpdated = () => {
  detail.value = null
  load()
}

const remove = async (row: any) => {
  if (!(await confirmDelete(title(row), t('media.delete_confirm')))) return
  try {
    await mediaAPI.deleteMedia(row.id)
    showToast(t('media.media_deleted'), 'success')
    load()
  } catch (err) {
    showToast(apiErrorMessage(err), 'error')
  }
}

const bulkDelete = async () => {
  const result = await confirmAction({
    title: t('media.delete_multiple_confirm', { count: selected.value.length }),
    text: t('common.delete_irreversible'),
    confirmText: t('common.delete'),
    confirmColor: 'red',
  })
  if (!result.isConfirmed) return
  busy.value = true
  try {
    await mediaAPI.bulkDelete(selected.value)
    showToast(t('media.media_deleted'), 'success')
    load()
  } catch (err) {
    showToast(apiErrorMessage(err), 'error')
  } finally {
    busy.value = false
  }
}

const actionsFor = (row: any): RowAction[] => [
  { key: 'edit', label: t('common.edit'), icon: PencilSquareIcon, onSelect: () => (detail.value = row) },
  { key: 'view', label: t('common.view'), icon: ArrowTopRightOnSquareIcon, href: row.url },
  { key: 'delete', label: t('common.delete'), icon: TrashIcon, danger: true, onSelect: () => remove(row) },
]

type QueueItem = { id: number; file: File; progress: number; status: 'queued' | 'uploading' | 'done' | 'error'; error: string; retryable: boolean }
const queue = ref<QueueItem[]>([])
const uploadOpen = ref(false)
const dragging = ref(false)
const fileInput = ref<HTMLInputElement | null>(null)
const failedCount = computed(() => queue.value.filter((item) => item.status === 'error').length)
let nextId = 0
let running = false

const invalidReason = (file: File) => {
  const max = MEDIA_MAX_MB * 1024 * 1024
  if (file.size > max) return t('media.validation.file_too_large', { name: file.name, size: formatBytes(file.size), maxSize: formatBytes(max) })
  const extension = fileExtension(file.name)
  if (!MEDIA_EXTENSIONS.includes(extension)) return t('media.validation.invalid_file_type', { name: file.name, type: extension || file.type || '?' })
  if (file.name.length > 255) return t('media.validation.filename_too_long', { name: file.name })
  return ''
}

const enqueue = (files: File[]) => {
  if (!files.length) return
  if (files.length > MAX_FILES) {
    showToast(t('media.too_many_files', { max: MAX_FILES }), 'error')
    return
  }
  uploadOpen.value = false
  for (const file of files) {
    const reason = invalidReason(file)
    queue.value.push({ id: ++nextId, file, progress: 0, status: reason ? 'error' : 'queued', error: reason, retryable: !reason })
  }
  process()
}

const onSelect = (event: Event) => {
  const target = event.target as HTMLInputElement
  enqueue(Array.from(target.files || []))
  target.value = ''
}
const onDrop = (event: DragEvent) => {
  dragging.value = false
  enqueue(Array.from(event.dataTransfer?.files || []))
}

const failure = (err: any, file: File) =>
  err?.response?.status === 413
    ? t('media.validation.php_limit_error', { name: file.name, size: formatBytes(file.size) })
    : apiErrorMessage(err, t('media.upload_failed'))

const process = async () => {
  if (running) return
  running = true
  let uploaded = 0
  let item: QueueItem | undefined
  while ((item = queue.value.find((entry) => entry.status === 'queued'))) {
    const current = item
    current.status = 'uploading'
    try {
      await uploadMediaFile(current.file, (percent) => (current.progress = percent))
      current.progress = 100
      current.status = 'done'
      uploaded++
      setTimeout(() => dismiss(current.id), 3000)
    } catch (err) {
      current.status = 'error'
      current.error = failure(err, current.file)
    }
  }
  running = false
  if (uploaded) {
    showToast(t('upload.files_uploaded', { count: uploaded }), 'success')
    load()
  }
}

const retry = (item: QueueItem) => {
  Object.assign(item, { status: 'queued', progress: 0, error: '' })
  process()
}
const dismiss = (id: number) => (queue.value = queue.value.filter((item) => item.id !== id))
const clearFinished = () => (queue.value = queue.value.filter((item) => item.status === 'queued' || item.status === 'uploading'))
</script>
