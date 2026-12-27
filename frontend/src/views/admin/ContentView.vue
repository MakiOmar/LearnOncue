<template>
  <div>
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-secondary-900">{{ $t('content.content_management') }}</h1>
      <p class="mt-2 text-secondary-600">{{ $t('content.manage_educational_content') }}</p>
    </div>

    <!-- Search and Filters -->
    <div class="card mb-6">
      <div class="flex flex-col md:flex-row gap-4">
        <div class="flex-1">
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="$t('content.search_content_placeholder')"
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
            @input="debounceSearch"
          />
        </div>
        <div class="flex gap-2">
          <select
            v-model="subjectFilter"
            class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
          >
            <option value="">{{ $t('content.all_subjects') }}</option>
            <option v-for="subject in subjects" :key="subject.id" :value="subject.id">
              {{ subject.name }}
            </option>
          </select>
          <select
            v-model="typeFilter"
            class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
          >
            <option value="">{{ $t('content.all_types') }}</option>
            <option value="lesson">{{ $t('content.lesson') }}</option>
            <option value="quiz">{{ $t('content.quiz') }}</option>
            <option value="assignment">{{ $t('content.assignment') }}</option>
            <option value="video">{{ $t('content.video') }}</option>
            <option value="document">{{ $t('content.document') }}</option>
          </select>
          <button
            @click="showCreateModal = true"
            class="btn btn-primary"
          >
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
            {{ $t('content.add_content') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Content Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div v-if="loading" class="col-span-full">
        <div class="card text-center py-8">
          <div class="flex items-center justify-center">
            <svg class="animate-spin h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ $t('content.loading_content') }}
          </div>
        </div>
      </div>
      
      <div v-else-if="filteredContent.length === 0" class="col-span-full">
        <div class="card">
          <EmptyState :title="$t('empty.content')" :description="$t('content.no_content_found')">
            <template #action>
              <button type="button" class="btn-primary" @click="showCreateModal = true">
                {{ $t('empty.create_content') }}
              </button>
            </template>
          </EmptyState>
        </div>
      </div>
      
      <div
        v-for="content in filteredContent"
        :key="content.id"
        class="card hover:shadow-lg transition-shadow"
      >
        <div class="flex justify-between items-start mb-4">
          <div class="flex-1">
            <h3 class="text-lg font-semibold text-gray-900 mb-1">{{ content.title }}</h3>
            <p class="text-sm text-gray-600">{{ content.subject?.name }}</p>
          </div>
          <div class="flex space-x-2">
            <button
              @click="editContent(content)"
              class="text-blue-600 hover:text-blue-800 p-1"
              :title="$t('content.edit_content_title_alt')"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
              </svg>
            </button>
            <button
              @click="deleteContent(content)"
              class="text-red-600 hover:text-red-800 p-1"
              :title="$t('content.delete_content_title')"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
              </svg>
            </button>
          </div>
        </div>
        
        <div class="space-y-2 mb-4">
          <div class="flex items-center justify-between">
            <span
              :class="{
                'bg-blue-100 text-blue-800': content.type === 'lesson',
                'bg-green-100 text-green-800': content.type === 'quiz',
                'bg-yellow-100 text-yellow-800': content.type === 'assignment',
                'bg-purple-100 text-purple-800': content.type === 'video',
                'bg-gray-100 text-gray-800': content.type === 'document'
              }"
              class="px-2 py-1 rounded-full text-xs font-medium capitalize"
            >
              {{ content.type }}
            </span>
            <span
              :class="content.is_published ? 'text-green-600' : 'text-yellow-600'"
              class="text-sm font-medium"
            >
              {{ content.is_published ? $t('content.published') : $t('content.draft') }}
            </span>
          </div>
          
          <p class="text-sm text-gray-600 line-clamp-2">{{ content.description || $t('content.no_description') }}</p>
        </div>
        
        <div class="border-t border-gray-200 pt-4">
          <div class="flex justify-between text-sm text-gray-600 mb-2">
            <span>{{ $t('content.duration') }}: {{ content.duration || 'N/A' }}</span>
            <span>{{ $t('content.difficulty') }}: {{ content.difficulty || 'N/A' }}</span>
          </div>
          <div class="flex justify-between text-sm text-gray-600">
            <span>{{ $t('content.views') }}: {{ content.views_count || 0 }}</span>
            <span>{{ $t('content.created') }}: {{ formatDate(content.created_at) }}</span>
          </div>
        </div>
      </div>
    </div>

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
import { useRoute } from 'vue-router'
import { formatDate } from '@/utils/format'
import { confirmDelete } from '@/composables/useSwal'
import { ref, computed, onMounted } from 'vue'
import { contentAPI, subjectsAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'
import EmptyState from '@/components/EmptyState.vue'

const { showToast } = useToast()

// Reactive data
const content = ref<any[]>([])
const subjects = ref<any[]>([])
const loading = ref(false)
const submitting = ref(false)
const searchQuery = ref('')
const subjectFilter = ref<string | number>(useRoute().query.subject_id ? Number(useRoute().query.subject_id) : '')
const typeFilter = ref('')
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

// Computed
const filteredContent = computed(() => {
  let filtered = content.value || []

  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(item => 
      item?.title?.toLowerCase().includes(query) ||
      item?.description?.toLowerCase().includes(query)
    )
  }

  if (subjectFilter.value) {
    filtered = filtered.filter(item => item?.subject_id == subjectFilter.value)
  }

  if (typeFilter.value) {
    filtered = filtered.filter(item => item?.type === typeFilter.value)
  }

  return filtered
})

// Methods
const loadContent = async () => {
  loading.value = true
  try {
    const response = await contentAPI.getAll()
    // Handle paginated response structure
    const contentData = response.data?.data?.data || response.data?.data || []
    content.value = Array.isArray(contentData) ? contentData : []
  } catch (error: any) {
    console.error('Error loading content:', error)
    showToast('Error loading content: ' + (error.response?.data?.message || error.message), 'error')
    content.value = []
  } finally {
    loading.value = false
  }
}

const loadSubjects = async () => {
  try {
    const response = await subjectsAPI.getAll()
    // Handle paginated response structure
    const subjectsData = response.data?.data?.data || response.data?.data || []
    subjects.value = Array.isArray(subjectsData) ? subjectsData : []
  } catch (error: any) {
    showToast('Error loading subjects', 'error')
  }
}

const debounceSearch = () => {
  setTimeout(() => {
    // Search is handled by computed property
  }, 300)
}


const createContent = async () => {
  submitting.value = true
  try {
    await contentAPI.create(contentForm.value)
    showToast('Content created successfully', 'success')
    closeModal()
    loadContent()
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
      loadContent()
    }
  } catch (error: any) {
    showToast(error.response?.data?.message || 'Error updating content', 'error')
  } finally {
    submitting.value = false
  }
}

const deleteContent = async (item: any) => {
  if (!(await confirmDelete(item.title_ar || item.title))) return
  
  try {
    await contentAPI.delete(item.id)
    showToast('Content deleted successfully', 'success')
    loadContent()
  } catch (error: any) {
    showToast(error.response?.data?.message || 'Error deleting content', 'error')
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

// Lifecycle
onMounted(() => {
  loadContent()
  loadSubjects()
})
</script>

<style scoped>
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style> 