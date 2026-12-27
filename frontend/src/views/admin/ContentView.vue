<template>
  <div>
    <PageHeader :title="$t('content.title')" :subtitle="$t('content.manage_educational_content')">
      <template #actions>
        <button type="button" class="btn-primary" @click="showCreateModal = true">
          <PlusIcon class="h-5 w-5" aria-hidden="true" />{{ $t('content.add_content') }}
        </button>
      </template>
    </PageHeader>

    <FilterBar
      v-model:search="search"
      :search-label="$t('content.search_content_placeholder')"
      :searching="loading"
      :chips="chips"
      :count="total"
      @clear="clear"
      @remove="removeFilter"
    >
      <FilterSelect v-model="filters.subject_id" :label="$t('content.subject')" :options="subjectOptions" :all-label="$t('content.all_subjects')" />
      <FilterSelect v-model="filters.educational_stage_id" :label="$t('content.educational_stage')" :options="stageOptions" />
      <FilterSelect v-model="filters.status" :label="$t('common.status')" :options="statusOptions" />
    </FilterBar>

    <DataTable v-model:sort="sort" :columns="columns" :rows="rows" :loading="loading" :error="error" @retry="load">
      <template #empty>
        <EmptyState :variant="filtered ? 'no-results' : 'empty'" :entity="$t('ui.entities.content')" @clear="clear">
          <template v-if="!filtered" #action>
            <button type="button" class="btn-secondary" @click="showCreateModal = true">{{ $t('content.add_content') }}</button>
          </template>
        </EmptyState>
      </template>
      <template #[`cell-${titleKey}`]="{ row }"><BilingualName :record="row" field="title" /></template>
      <template #cell-subject="{ row }">{{ localizedName(row.subject) || '—' }}</template>
      <template #cell-stage="{ row }">{{ localizedName(row.educational_stage) || '—' }}</template>
      <template #cell-teacher="{ row }">{{ row.teacher?.name || '—' }}</template>
      <template #cell-status="{ row }"><PublishChip :status="row.status" /></template>
      <template #cell-created_at="{ row }">{{ formatDate(row.created_at) }}</template>
      <template #actions="{ row }"><RowActions :label="localizedName(row, 'title')" :actions="actionsFor(row)" /></template>
      <template #footer><Pagination v-model:page="page" v-model:per-page="perPage" :last-page="lastPage" /></template>
    </DataTable>

    <!-- Create/Edit Content Modal -->
    <div v-if="showCreateModal || showEditModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
        <h3 class="text-lg font-semibold mb-4">
          {{ showEditModal ? $t('content.edit_content_title') : $t('content.create_new_content') }}
        </h3>
        
        <form @submit.prevent="showEditModal ? updateContent() : createContent()">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('content.content_title') }}</label>
              <input
                v-model="contentForm.title"
                type="text"
                required
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
              />
            </div>
            
            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('content.description') }}</label>
              <textarea
                v-model="contentForm.description"
                rows="3"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
              ></textarea>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('content.subject') }}</label>
              <select
                v-model="contentForm.subject_id"
                required
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
              >
                <option value="">{{ $t('content.select_subject') }}</option>
                <option v-for="subject in subjects" :key="subject.id" :value="subject.id">
                  {{ subject.name }}
                </option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('content.status') }}</label>
              <select
                v-model="contentForm.type"
                required
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
              >
                <option value="">{{ $t('content.select_type') }}</option>
                <option value="lesson">{{ $t('content.lesson') }}</option>
                <option value="quiz">{{ $t('content.quiz') }}</option>
                <option value="assignment">{{ $t('content.assignment') }}</option>
                <option value="video">{{ $t('content.video') }}</option>
                <option value="document">{{ $t('content.document') }}</option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Duration (minutes)</label>
              <input
                v-model="contentForm.duration"
                type="number"
                min="1"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
              />
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Difficulty</label>
              <select
                v-model="contentForm.difficulty"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
              >
                <option value="">Select Difficulty</option>
                <option value="beginner">Beginner</option>
                <option value="intermediate">Intermediate</option>
                <option value="advanced">Advanced</option>
              </select>
            </div>
            
            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Content URL</label>
              <input
                v-model="contentForm.content_url"
                type="url"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                :placeholder="$t('content.video_url_placeholder')"
              />
            </div>
            
            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Content Text</label>
              <textarea
                v-model="contentForm.content_text"
                rows="6"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                :placeholder="$t('content.content_text_placeholder')"
              ></textarea>
            </div>
            
            <div class="md:col-span-2 flex items-center space-x-4">
              <div class="flex items-center">
                <input
                  v-model="contentForm.is_published"
                  type="checkbox"
                  id="is_published"
                  class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                />
                <label for="is_published" class="ml-2 block text-sm text-gray-900">
                  Published
                </label>
              </div>
              
              <div class="flex items-center">
                <input
                  v-model="contentForm.is_featured"
                  type="checkbox"
                  id="is_featured"
                  class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                />
                <label for="is_featured" class="ml-2 block text-sm text-gray-900">
                  Featured
                </label>
              </div>
            </div>
          </div>
          
          <div class="flex justify-end space-x-3 mt-6">
            <button
              type="button"
              @click="closeModal"
              class="px-4 py-2 text-gray-600 border border-gray-300 rounded-md hover:bg-gray-50"
            >
              {{ $t('common.cancel') }}
            </button>
            <button
              type="submit"
              :disabled="submitting"
              class="btn btn-primary"
            >
              {{ submitting ? $t('common.loading') : (showEditModal ? $t('common.update') : $t('common.create')) }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { PencilSquareIcon, PlusIcon, TrashIcon } from '@heroicons/vue/24/outline'
import EmptyState from '@/components/EmptyState.vue'
import BilingualName from '@/components/base/BilingualName.vue'
import DataTable, { type Column } from '@/components/base/DataTable.vue'
import FilterBar from '@/components/base/FilterBar.vue'
import FilterSelect from '@/components/base/FilterSelect.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import Pagination from '@/components/base/Pagination.vue'
import PublishChip from '@/components/base/PublishChip.vue'
import RowActions, { type RowAction } from '@/components/base/RowActions.vue'
import { apiErrorMessage } from '@/composables/useFormErrors'
import { filterChips, useListQuery } from '@/composables/useListQuery'
import { toOptions, useLookup } from '@/composables/useReferenceCrud'
import { confirmDelete } from '@/composables/useSwal'
import { useToast } from '@/composables/useToast'
import { contentAPI, educationalStagesAPI, subjectsAPI } from '@/services/api'
import { formatDate, localizedName } from '@/utils/format'

const { t, locale } = useI18n()
const { showToast } = useToast()
const { items: subjects } = useLookup(subjectsAPI.getAll)
const { items: stages } = useLookup(educationalStagesAPI.getAll)

const { search, filters, page, perPage, sort, rows, total, lastPage, loading, error, filtered, load, clear, removeFilter } = useListQuery({
  filters: { subject_id: '', educational_stage_id: '', status: '' },
  fetch: contentAPI.getAll,
  sortable: ['title_ar', 'title_en', 'status', 'created_at'],
})

const titleKey = computed(() => (locale.value === 'ar' ? 'title_ar' : 'title_en'))
const subjectOptions = computed(() => toOptions(subjects.value))
const stageOptions = computed(() => toOptions(stages.value))
const statusOptions = computed(() => ['draft', 'published', 'archived'].map((value) => ({ value, label: t(`common.${value}`) })))
const chips = computed(() =>
  filterChips(filters, {
    subject_id: [t('content.subject'), subjectOptions.value],
    educational_stage_id: [t('content.educational_stage'), stageOptions.value],
    status: [t('common.status'), statusOptions.value],
  }),
)

const columns = computed<Column[]>(() => [
  { key: titleKey.value, label: t('content.content_title'), sortable: true },
  { key: 'subject', label: t('content.subject') },
  { key: 'stage', label: t('content.educational_stage'), hideBelowLg: true },
  { key: 'teacher', label: t('content.teacher'), hideBelowLg: true },
  { key: 'status', label: t('common.status'), sortable: true },
  { key: 'created_at', label: t('common.created_at'), sortable: true, hideBelowLg: true },
])

const submitting = ref(false)
const showCreateModal = ref(false)
const showEditModal = ref(false)
const editingContent = ref<any>(null)

// Form data
const contentForm = ref({
  title: '',
  description: '',
  subject_id: '',
  type: '',
  duration: '',
  difficulty: '',
  content_url: '',
  content_text: '',
  is_published: false,
  is_featured: false
})

const createContent = async () => {
  submitting.value = true
  try {
    await contentAPI.create(contentForm.value)
    showToast('Content created successfully', 'success')
    closeModal()
    load()
  } catch (error: any) {
    showToast(error.response?.data?.message || 'Error creating content', 'error')
  } finally {
    submitting.value = false
  }
}

const editContent = (item: any) => {
  editingContent.value = item
  contentForm.value = {
    title: item.title,
    description: item.description || '',
    subject_id: item.subject_id,
    type: item.type,
    duration: item.duration || '',
    difficulty: item.difficulty || '',
    content_url: item.content_url || '',
    content_text: item.content_text || '',
    is_published: item.is_published,
    is_featured: item.is_featured
  }
  showEditModal.value = true
}

const updateContent = async () => {
  submitting.value = true
  try {
    if (editingContent.value) {
      await contentAPI.update(editingContent.value.id, contentForm.value)
      showToast('Content updated successfully', 'success')
      closeModal()
      load()
    }
  } catch (error: any) {
    showToast(error.response?.data?.message || 'Error updating content', 'error')
  } finally {
    submitting.value = false
  }
}

const deleteContent = async (item: any) => {
  if (!(await confirmDelete(localizedName(item, 'title')))) return
  
  try {
    await contentAPI.delete(item.id)
    showToast(t('content.content_deleted'), 'success')
    load()
  } catch (error: any) {
    showToast(apiErrorMessage(error), 'error')
  }
}

const closeModal = () => {
  showCreateModal.value = false
  showEditModal.value = false
  editingContent.value = null
  contentForm.value = {
    title: '',
    description: '',
    subject_id: '',
    type: '',
    duration: '',
    difficulty: '',
    content_url: '',
    content_text: '',
    is_published: false,
    is_featured: false
  }
}

const actionsFor = (row: any): RowAction[] => [
  { key: 'edit', label: t('common.edit'), icon: PencilSquareIcon, onSelect: () => editContent(row) },
  { key: 'delete', label: t('common.delete'), icon: TrashIcon, danger: true, onSelect: () => deleteContent(row) },
]
</script>
