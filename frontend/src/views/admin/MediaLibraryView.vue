<template>
  <div class="media-library-container">
    <!-- Header -->
    <div class="mb-6">
      <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
        {{ $t('media.media_library') }}
      </h1>
      <p class="text-gray-600 dark:text-gray-400">
        {{ $t('dashboard.media_library_description') }}
      </p>
    </div>

    <!-- Actions Bar -->
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-4 mb-6">
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <!-- Upload Button -->
        <div>
          <label
            for="file-upload"
            class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg cursor-pointer transition-colors"
          >
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
            </svg>
            {{ $t('media.upload_new') }}
          </label>
          <input
            id="file-upload"
            type="file"
            multiple
            @change="handleFileSelect"
            class="hidden"
            accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt"
          />
          
          <!-- Upload Info -->
          <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">
            <div>{{ $t('media.validation.max_file_size') }}</div>
            <div>{{ $t('media.validation.max_files_per_upload') }}</div>
          </div>
        </div>

        <!-- View Toggle & Bulk Actions -->
        <div class="flex items-center gap-3">
          <!-- Bulk Actions (show when items selected) -->
          <div v-if="selectedMedia.length > 0" class="flex items-center gap-2">
            <span class="text-sm text-gray-600 dark:text-gray-400">
              {{ $t('media.selected_items', { count: selectedMedia.length }) }}
            </span>
            <button
              @click="handleBulkDelete"
              class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg transition-colors"
            >
              {{ $t('media.delete_selected') }}
            </button>
          </div>

          <!-- View Toggle -->
          <div class="flex bg-gray-100 dark:bg-gray-700 rounded-lg p-1">
            <button
              @click="viewMode = 'grid'"
              :class="[
                'px-3 py-1.5 rounded-md text-sm font-medium transition-colors',
                viewMode === 'grid'
                  ? 'bg-white dark:bg-gray-600 text-gray-900 dark:text-white shadow-sm'
                  : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'
              ]"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
              </svg>
            </button>
            <button
              @click="viewMode = 'list'"
              :class="[
                'px-3 py-1.5 rounded-md text-sm font-medium transition-colors',
                viewMode === 'list'
                  ? 'bg-white dark:bg-gray-600 text-gray-900 dark:text-white shadow-sm'
                  : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'
              ]"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
              </svg>
            </button>
          </div>
        </div>
      </div>

      <!-- Filters -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
        <!-- Search -->
        <div class="col-span-1 sm:col-span-2">
          <input
            v-model="filters.search"
            type="text"
            :placeholder="$t('media.search_media')"
            class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400 focus:border-transparent"
            @input="debouncedSearch"
          />
        </div>

        <!-- Type Filter -->
        <div>
          <select
            v-model="filters.type"
            @change="loadMedia"
            class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400 focus:border-transparent"
          >
            <option value="">{{ $t('media.all_media') }}</option>
            <option value="image">{{ $t('media.images') }}</option>
            <option value="video">{{ $t('media.videos') }}</option>
            <option value="audio">{{ $t('media.audio') }}</option>
            <option value="document">{{ $t('media.documents') }}</option>
          </select>
        </div>

        <!-- Sort -->
        <div>
          <select
            v-model="filters.sort"
            @change="loadMedia"
            class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400 focus:border-transparent"
          >
            <option value="newest">{{ $t('media.sort_newest') }}</option>
            <option value="oldest">{{ $t('media.sort_oldest') }}</option>
            <option value="name">{{ $t('media.sort_name') }}</option>
            <option value="name_desc">{{ $t('media.sort_name_desc') }}</option>
            <option value="size">{{ $t('media.sort_size') }}</option>
            <option value="size_asc">{{ $t('media.sort_size_asc') }}</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Upload Progress -->
    <div v-if="uploadQueue.length > 0" class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-4 mb-6">
      <h3 class="text-lg font-semibold mb-3">{{ $t('media.uploading') }}</h3>
      <div class="space-y-2">
        <div v-for="upload in uploadQueue" :key="upload.id" class="flex items-center gap-3">
          <div class="flex-1">
            <div class="flex justify-between text-sm mb-1">
              <span class="text-gray-700 dark:text-gray-300">{{ upload.file.name }}</span>
              <span class="text-gray-500">{{ upload.progress }}%</span>
            </div>
            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
              <div
                :class="[
                  'h-2 rounded-full transition-all duration-300',
                  upload.status === 'error' ? 'bg-red-500' :
                  upload.status === 'success' ? 'bg-green-500' :
                  'bg-blue-600'
                ]"
                :style="{ width: upload.progress + '%' }"
              ></div>
            </div>
            <!-- Error message -->
            <div v-if="upload.status === 'error' && upload.error" class="text-xs text-red-600 dark:text-red-400 mt-1">
              {{ upload.error }}
            </div>
          </div>
          <div class="flex items-center gap-2">
            <!-- Status icon -->
            <div v-if="upload.status === 'success'" class="text-green-600">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
              </svg>
            </div>
            <div v-else-if="upload.status === 'error'" class="text-red-600">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </div>
            <div v-else class="text-blue-600">
              <svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
              </svg>
            </div>
            
            <!-- Retry button -->
            <button
              v-if="upload.status === 'error'"
              @click="retryUpload(upload)"
              class="text-blue-600 hover:text-blue-700 text-sm"
            >
              {{ $t('media.retry') }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex justify-center items-center py-12">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
    </div>

    <!-- Empty State -->
    <div
      v-else-if="!loading && mediaItems.length === 0"
      class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-12 text-center"
    >
      <svg
        class="w-16 h-16 mx-auto text-gray-400 mb-4"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
      >
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
      </svg>
      <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">
        {{ $t('media.no_media_uploaded') }}
      </h3>
      <p class="text-gray-600 dark:text-gray-400 mb-6">
        {{ $t('media.upload_first_file') }}
      </p>
      <label
        for="file-upload-empty"
        class="inline-flex items-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg cursor-pointer transition-colors"
      >
        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
        </svg>
        {{ $t('media.upload_files') }}
      </label>
      <input
        id="file-upload-empty"
        type="file"
        multiple
        @change="handleFileSelect"
        class="hidden"
        accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt"
      />
    </div>

    <!-- Grid View -->
    <div
      v-else-if="viewMode === 'grid'"
      class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-4"
    >
      <div
        v-for="media in mediaItems"
        :key="media.id"
        @click="toggleSelection(media)"
        class="group relative bg-white dark:bg-gray-800 rounded-lg shadow-sm hover:shadow-md transition-shadow cursor-pointer overflow-hidden"
        :class="{ 'ring-2 ring-blue-500': isSelected(media) }"
      >
        <!-- Selection Checkbox -->
        <div class="absolute top-2 left-2 z-10">
          <input
            type="checkbox"
            :checked="isSelected(media)"
            @click.stop="toggleSelection(media)"
            class="w-5 h-5 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500"
          />
        </div>

        <!-- Thumbnail -->
        <div class="aspect-square bg-gray-100 dark:bg-gray-700 flex items-center justify-center overflow-hidden">
          <img
            v-if="media.mime_type?.startsWith('image/')"
            :src="media.url"
            :alt="media.alt_text || media.title"
            class="w-full h-full object-cover"
          />
          <div v-else class="text-gray-400">
            <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
            </svg>
          </div>
        </div>

        <!-- Info -->
        <div class="p-3">
          <p class="text-sm font-medium text-gray-900 dark:text-white truncate">
            {{ media.title || media.file_name }}
          </p>
          <p class="text-xs text-gray-500 dark:text-gray-400">
            {{ formatFileSize(media.file_size) }}
          </p>
        </div>

        <!-- Actions on Hover -->
        <div
          class="absolute inset-0 bg-black bg-opacity-50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2"
        >
          <button
            @click.stop="viewMediaDetails(media)"
            class="p-2 bg-white rounded-full hover:bg-gray-100 transition-colors"
            :title="$t('media.edit_media')"
          >
            <svg class="w-5 h-5 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
            </svg>
          </button>
          <button
            @click.stop="deleteMedia(media)"
            class="p-2 bg-white rounded-full hover:bg-gray-100 transition-colors"
            :title="$t('media.delete_media')"
          >
            <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- List View -->
    <div v-else-if="viewMode === 'list'" class="bg-white dark:bg-gray-800 rounded-lg shadow-sm overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
        <thead class="bg-gray-50 dark:bg-gray-700">
          <tr>
            <th scope="col" class="w-12 px-6 py-3">
              <input
                type="checkbox"
                @change="toggleSelectAll"
                :checked="selectedMedia.length === mediaItems.length && mediaItems.length > 0"
                class="w-5 h-5 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500"
              />
            </th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
              {{ $t('media.file_name') }}
            </th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
              {{ $t('media.file_type') }}
            </th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
              {{ $t('media.file_size') }}
            </th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
              {{ $t('media.uploaded_on') }}
            </th>
            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
              {{ $t('common.actions') }}
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
          <tr
            v-for="media in mediaItems"
            :key="media.id"
            class="hover:bg-gray-50 dark:hover:bg-gray-700"
            :class="{ 'bg-blue-50 dark:bg-blue-900': isSelected(media) }"
          >
            <td class="px-6 py-4">
              <input
                type="checkbox"
                :checked="isSelected(media)"
                @change="toggleSelection(media)"
                class="w-5 h-5 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500"
              />
            </td>
            <td class="px-6 py-4">
              <div class="flex items-center">
                <div class="h-10 w-10 flex-shrink-0 mr-3">
                  <img
                    v-if="media.mime_type?.startsWith('image/')"
                    :src="media.url"
                    :alt="media.alt_text || media.title"
                    class="h-10 w-10 rounded object-cover"
                  />
                  <div v-else class="h-10 w-10 rounded bg-gray-200 dark:bg-gray-600 flex items-center justify-center">
                    <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                  </div>
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900 dark:text-white">
                    {{ media.title || media.file_name }}
                  </div>
                  <div class="text-sm text-gray-500 dark:text-gray-400">
                    {{ media.file_name }}
                  </div>
                </div>
              </div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
              {{ media.mime_type }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
              {{ formatFileSize(media.file_size) }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
              {{ formatDate(media.created_at) }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
              <button
                @click="viewMediaDetails(media)"
                class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-300 mr-3"
              >
                {{ $t('common.edit') }}
              </button>
              <button
                @click="deleteMedia(media)"
                class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300"
              >
                {{ $t('common.delete') }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div
      v-if="pagination.total > pagination.per_page"
      class="mt-6 flex justify-between items-center"
    >
      <div class="text-sm text-gray-700 dark:text-gray-300">
        Showing {{ pagination.from }} to {{ pagination.to }} of {{ pagination.total }} results
      </div>
      <div class="flex gap-2">
        <button
          @click="changePage(pagination.current_page - 1)"
          :disabled="pagination.current_page === 1"
          class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed"
        >
          {{ $t('common.previous') }}
        </button>
        <button
          @click="changePage(pagination.current_page + 1)"
          :disabled="pagination.current_page === pagination.last_page"
          class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed"
        >
          {{ $t('common.next') }}
        </button>
      </div>
    </div>

    <!-- Media Detail Modal -->
    <MediaDetailModal
      v-if="showDetailModal"
      :media="selectedMediaForDetail"
      @close="showDetailModal = false"
      @updated="handleMediaUpdated"
      @deleted="handleMediaDeleted"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { mediaAPI } from '@/services/api'
import MediaDetailModal from '@/components/MediaDetailModal.vue'

const { t } = useI18n()

// State
const loading = ref(false)
const mediaItems = ref<any[]>([])
const selectedMedia = ref<any[]>([])
const viewMode = ref<'grid' | 'list'>('grid')
const showDetailModal = ref(false)
const selectedMediaForDetail = ref<any>(null)
const uploadQueue = ref<any[]>([])

// Filters
const filters = ref({
  search: '',
  type: '',
  sort: 'newest',
  page: 1
})

// Pagination
const pagination = ref({
  current_page: 1,
  last_page: 1,
  per_page: 30,
  total: 0,
  from: 0,
  to: 0
})

// Methods
const loadMedia = async () => {
  loading.value = true
  try {
    const response = await mediaAPI.getMedia({
      search: filters.value.search,
      type: filters.value.type,
      sort: filters.value.sort,
      page: filters.value.page,
      per_page: 30
    })
    
    const data = response.data.data || response.data
    mediaItems.value = data.data || []
    
    if (data.pagination) {
      pagination.value = data.pagination
    } else {
      pagination.value = {
        current_page: data.current_page || 1,
        last_page: data.last_page || 1,
        per_page: data.per_page || 30,
        total: data.total || 0,
        from: data.from || 0,
        to: data.to || 0
      }
    }
  } catch (error: any) {
    console.error('Failed to load media:', error)
    showToast(t('common.error'), 'error')
  } finally {
    loading.value = false
  }
}

// Debounced search
let searchTimeout: any = null
const debouncedSearch = () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => {
    filters.value.page = 1
    loadMedia()
  }, 500)
}

// File upload
const handleFileSelect = async (event: Event) => {
  const target = event.target as HTMLInputElement
  const files = target.files
  if (!files || files.length === 0) return

  // Validate files before uploading
  const validationResults = validateFiles(Array.from(files))
  
  if (validationResults.invalid.length > 0) {
    showValidationErrors(validationResults.invalid)
    target.value = ''
    return
  }

  // Upload valid files
  for (let i = 0; i < validationResults.valid.length; i++) {
    await uploadFile(validationResults.valid[i])
  }

  // Reset input
  target.value = ''
}

const uploadFile = async (file: File) => {
  const uploadId = Date.now() + Math.random()
  const upload = {
    id: uploadId,
    file,
    progress: 0,
    status: 'uploading',
    error: null as string | null
  }

  uploadQueue.value.push(upload)

  try {
    const formData = new FormData()
    formData.append('file', file)

    const response = await mediaAPI.uploadMedia(formData)
    
    upload.progress = 100
    upload.status = 'success'
    
    // Remove from queue after 2 seconds
    setTimeout(() => {
      uploadQueue.value = uploadQueue.value.filter(u => u.id !== uploadId)
    }, 2000)

    // Reload media
    await loadMedia()
    showToast(t('media.upload_success'), 'success')
  } catch (error: any) {
    console.error('Upload failed:', error)
    upload.status = 'error'
    
    // Set specific error message based on error type
    if (error.response?.status === 413) {
      // Check if it's a PHP limit issue (file is under 100MB but still rejected)
      if (file.size < 100 * 1024 * 1024) {
        upload.error = t('media.validation.php_limit_error', {
          name: file.name,
          size: formatFileSize(file.size)
        })
      } else {
        upload.error = t('media.validation.file_too_large', {
          name: file.name,
          size: formatFileSize(file.size),
          maxSize: formatFileSize(100 * 1024 * 1024)
        })
      }
    } else if (error.response?.status === 422) {
      upload.error = error.response.data?.message || t('media.validation.invalid_file_type', {
        name: file.name,
        type: file.type
      })
    } else if (error.code === 'ERR_NETWORK') {
      upload.error = t('media.validation.network_error')
    } else {
      upload.error = error.response?.data?.message || t('media.upload_failed')
    }
    
    showToast(upload.error, 'error')
  }
}

const retryUpload = (upload: any) => {
  upload.status = 'uploading'
  upload.progress = 0
  uploadFile(upload.file)
}

// Selection
const toggleSelection = (media: any) => {
  const index = selectedMedia.value.findIndex(m => m.id === media.id)
  if (index > -1) {
    selectedMedia.value.splice(index, 1)
  } else {
    selectedMedia.value.push(media)
  }
}

const isSelected = (media: any) => {
  return selectedMedia.value.some(m => m.id === media.id)
}

const toggleSelectAll = () => {
  if (selectedMedia.value.length === mediaItems.value.length) {
    selectedMedia.value = []
  } else {
    selectedMedia.value = [...mediaItems.value]
  }
}

// View details
const viewMediaDetails = (media: any) => {
  selectedMediaForDetail.value = media
  showDetailModal.value = true
}

// Delete
const deleteMedia = async (media: any) => {
  if (!confirm(t('media.delete_confirm'))) return

  try {
    await mediaAPI.deleteMedia(media.id)
    await loadMedia()
    showToast(t('media.media_deleted'), 'success')
  } catch (error: any) {
    console.error('Failed to delete media:', error)
    showToast(t('common.error'), 'error')
  }
}

const handleBulkDelete = async () => {
  if (!confirm(t('media.delete_multiple_confirm', { count: selectedMedia.value.length }))) return

  try {
    const ids = selectedMedia.value.map(m => m.id)
    await mediaAPI.bulkDelete(ids)
    selectedMedia.value = []
    await loadMedia()
    showToast(t('media.media_deleted'), 'success')
  } catch (error: any) {
    console.error('Failed to delete media:', error)
    showToast(t('common.error'), 'error')
  }
}

// Event handlers
const handleMediaUpdated = async () => {
  showDetailModal.value = false
  await loadMedia()
}

const handleMediaDeleted = async () => {
  showDetailModal.value = false
  await loadMedia()
}

// Pagination
const changePage = (page: number) => {
  if (page < 1 || page > pagination.value.last_page) return
  filters.value.page = page
  loadMedia()
}

// File validation
const validateFiles = (files: File[]) => {
  const valid: File[] = []
  const invalid: { file: File; error: string }[] = []
  
  const maxSize = 100 * 1024 * 1024 // 100MB
  const allowedTypes = [
    // Images
    'image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml',
    // Videos
    'video/mp4', 'video/webm', 'video/ogg', 'video/avi', 'video/mov', 'video/wmv',
    // Audio
    'audio/mp3', 'audio/wav', 'audio/ogg', 'audio/m4a', 'audio/aac',
    // Documents
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'text/plain'
  ]

  files.forEach(file => {
    // Check file size
    if (file.size > maxSize) {
      invalid.push({
        file,
        error: t('media.validation.file_too_large', { 
          name: file.name, 
          size: formatFileSize(file.size),
          maxSize: formatFileSize(maxSize)
        })
      })
      return
    }

    // Check file type
    if (!allowedTypes.includes(file.type)) {
      invalid.push({
        file,
        error: t('media.validation.invalid_file_type', { 
          name: file.name, 
          type: file.type 
        })
      })
      return
    }

    // Check file name
    if (file.name.length > 255) {
      invalid.push({
        file,
        error: t('media.validation.filename_too_long', { 
          name: file.name 
        })
      })
      return
    }

    // File is valid
    valid.push(file)
  })

  return { valid, invalid }
}

const showValidationErrors = (errors: { file: File; error: string }[]) => {
  const errorMessages = errors.map(e => e.error).join('\n')
  showToast(errorMessages, 'error')
}

// Utilities
const formatFileSize = (bytes: number) => {
  if (bytes === 0) return '0 Bytes'
  const k = 1024
  const sizes = ['Bytes', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i]
}

const formatDate = (date: string) => {
  return new Date(date).toLocaleDateString()
}

const showToast = (message: string, type: 'success' | 'error' | 'warning' = 'success') => {
  // Using browser notification for now - integrate with your toast system
  console.log(`[${type.toUpperCase()}] ${message}`)
  
  // Create a more visible notification
  const notification = document.createElement('div')
  notification.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg max-w-md ${
    type === 'error' ? 'bg-red-500 text-white' :
    type === 'warning' ? 'bg-yellow-500 text-black' :
    'bg-green-500 text-white'
  }`
  
  notification.innerHTML = `
    <div class="flex items-center justify-between">
      <div class="flex-1">
        <p class="text-sm font-medium">${message}</p>
      </div>
      <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-current opacity-70 hover:opacity-100">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
        </svg>
      </button>
    </div>
  `
  
  document.body.appendChild(notification)
  
  // Auto remove after 5 seconds
  setTimeout(() => {
    if (notification.parentElement) {
      notification.remove()
    }
  }, 5000)
}

// Lifecycle
onMounted(() => {
  loadMedia()
})
</script>

<style scoped>
.media-library-container {
  @apply px-6 py-8;
}
</style>

