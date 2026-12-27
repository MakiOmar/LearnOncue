<template>
  <div class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-6xl w-full max-h-[90vh] flex flex-col">
      <!-- Header -->
      <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white">
          {{ $t('media.select_media') }}
        </h2>
        <button
          @click="$emit('close')"
          class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300"
        >
          <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
          </svg>
        </button>
      </div>

      <!-- Search and Upload -->
      <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
        <div class="flex space-x-4">
          <input
            v-model="search"
            @input="debouncedSearch"
            type="text"
            :placeholder="$t('media.search_media')"
            class="flex-1 px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
          />
          <button
            @click="triggerFileUpload"
            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center whitespace-nowrap"
          >
            <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
            </svg>
            {{ $t('media.upload_new') }}
          </button>
          <input
            ref="fileInput"
            type="file"
            @change="handleFileUpload"
            accept=".jpg,.jpeg,.png,.gif,.webp,.svg"
            multiple
            class="hidden"
          />
        </div>
      </div>

      <!-- Upload Progress -->
      <div v-if="uploadQueue.length > 0" class="px-6 py-3 bg-blue-50 dark:bg-blue-900/20 border-b border-blue-200 dark:border-blue-800">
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
            </div>
            <div v-if="upload.status === 'success'" class="text-green-600">
              <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
            </div>
            <div v-else-if="upload.status === 'error'" class="text-red-600">
              <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
              </svg>
            </div>
          </div>
        </div>
      </div>

      <!-- Content -->
      <div class="flex-1 overflow-y-auto p-6">
        <!-- Loading -->
        <div v-if="loading" class="flex justify-center items-center py-12">
          <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
        </div>

        <!-- Empty State -->
        <div v-else-if="mediaItems.length === 0" class="text-center py-12">
          <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
          </svg>
          <p class="mt-2 text-sm text-gray-500">{{ $t('media.no_media_found') }}</p>
        </div>

        <!-- Media Grid -->
        <div v-else class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
          <div
            v-for="media in mediaItems"
            :key="media.id"
            @click="selectMedia(media)"
            class="group relative bg-white dark:bg-gray-700 rounded-lg shadow-sm hover:shadow-md transition-shadow cursor-pointer overflow-hidden border-2"
            :class="selectedMedia?.id === media.id ? 'border-blue-500' : 'border-transparent'"
          >
            <!-- Image Preview -->
            <div class="aspect-square bg-gray-100 dark:bg-gray-600 flex items-center justify-center overflow-hidden">
              <img
                v-if="media.type === 'image'"
                :src="media.thumbnail_url || media.url"
                :alt="media.title"
                class="w-full h-full object-cover"
              />
              <div v-else class="text-gray-400">
                <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                </svg>
              </div>
            </div>

            <!-- Selected Indicator -->
            <div v-if="selectedMedia?.id === media.id" class="absolute top-2 right-2 bg-blue-500 text-white rounded-full p-1">
              <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
            </div>

            <!-- Title -->
            <div class="p-2">
              <p class="text-xs text-gray-700 dark:text-gray-300 truncate">{{ media.title }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Footer -->
      <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
        <div class="text-sm text-gray-500">
          <span v-if="selectedMedia">{{ $t('media.selected') }}: {{ selectedMedia.title }}</span>
        </div>
        <div class="flex space-x-3">
          <button
            @click="$emit('close')"
            class="px-4 py-2 text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
          >
            {{ $t('common.cancel') }}
          </button>
          <button
            @click="confirmSelect"
            :disabled="!selectedMedia"
            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
          >
            {{ $t('media.select') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { reactive, ref, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { mediaAPI } from '@/services/api'
import Swal from 'sweetalert2'

const props = defineProps<{
  filterType?: string
}>()

const emit = defineEmits(['close', 'select'])

const { t } = useI18n()

const loading = ref(false)
const search = ref('')
const mediaItems = ref<any[]>([])
const selectedMedia = ref<any>(null)
const fileInput = ref<HTMLInputElement | null>(null)
const uploadQueue = ref<any[]>([])

const loadMedia = async () => {
  loading.value = true
  try {
    const params: any = {
      per_page: 50
    }
    
    if (props.filterType) {
      params.type = props.filterType
    }
    
    if (search.value) {
      params.search = search.value
    }

    const response = await mediaAPI.getMedia(params)
    mediaItems.value = response.data?.data?.data || response.data?.data || []
  } catch (error: any) {
    console.error('Failed to load media:', error)
  } finally {
    loading.value = false
  }
}

let debounceTimer: any = null
const debouncedSearch = () => {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    loadMedia()
  }, 500)
}

const selectMedia = (media: any) => {
  selectedMedia.value = media
}

const confirmSelect = () => {
  if (selectedMedia.value) {
    emit('select', selectedMedia.value)
  }
}

const triggerFileUpload = () => {
  fileInput.value?.click()
}

const handleFileUpload = async (event: Event) => {
  const target = event.target as HTMLInputElement
  const files = target.files
  if (!files || files.length === 0) return
  if (files.length > 10) {
    Swal.fire({ icon: 'error', title: t('common.error'), text: t('media.too_many_files', { max: 10 }), confirmButtonText: t('common.ok') })
    target.value = ''
    return
  }

  for (let i = 0; i < files.length; i++) {
    await uploadFile(files[i])
  }

  // Reset input
  target.value = ''
}

const uploadFile = async (file: File) => {
  const uploadId = Date.now() + Math.random()
  const upload = reactive({
    id: uploadId,
    file,
    progress: 0,
    status: 'uploading',
    error: null as string | null
  })

  uploadQueue.value.push(upload)

  try {
    const formData = new FormData()
    formData.append('file', file)

    const response = await mediaAPI.uploadMedia(formData, (percent) => (upload.progress = percent))
    
    upload.progress = 100
    upload.status = 'success'
    
    // Add to media items
    const newMedia = response.data?.data || response.data
    if (newMedia) {
      mediaItems.value.unshift(newMedia)
      // Auto-select newly uploaded image
      selectedMedia.value = newMedia
    }
    
    // Remove from queue after 2 seconds
    setTimeout(() => {
      uploadQueue.value = uploadQueue.value.filter(u => u.id !== uploadId)
    }, 2000)

    Swal.fire({
      icon: 'success',
      title: t('common.success'),
      text: t('media.upload_success'),
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 3000,
      timerProgressBar: true
    })
  } catch (error: any) {
    console.error('Upload failed:', error)
    upload.status = 'error'
    upload.progress = 0
    
    let errorMessage = t('media.upload_failed')
    if (error.response?.status === 413) {
      errorMessage = t('media.validation.file_too_large', {
        name: file.name,
        size: formatFileSize(file.size),
        maxSize: '100 MB'
      })
    } else if (error.response?.data?.message) {
      errorMessage = error.response.data.message
    }
    
    upload.error = errorMessage
    
    Swal.fire({
      icon: 'error',
      title: t('common.error'),
      text: errorMessage,
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 5000,
      timerProgressBar: true
    })
  }
}

const formatFileSize = (bytes: number) => {
  if (bytes === 0) return '0 Bytes'
  const k = 1024
  const sizes = ['Bytes', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i]
}

onMounted(() => {
  loadMedia()
})
</script>

