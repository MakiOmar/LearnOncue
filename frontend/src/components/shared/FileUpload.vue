<template>
  <div class="w-full">
    <div
      @dragover.prevent="isDragging = true"
      @dragleave.prevent="isDragging = false"
      @drop.prevent="handleDrop"
      :class="[
        'border-2 border-dashed rounded-lg p-6 text-center transition-colors cursor-pointer',
        isDragging ? 'border-primary-500 bg-primary-50' : 'border-gray-300 hover:border-primary-400'
      ]"
      @click="$refs.fileInput?.click()"
    >
      <!-- Upload Icon -->
      <div v-if="!uploading && !fileUrl" class="space-y-4">
        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
        </svg>
        <div class="text-sm text-gray-600">
          <label class="relative cursor-pointer rounded-md font-medium text-primary-600 hover:text-primary-500">
            <span>{{ $t('upload.click_to_upload') }}</span>
          </label>
          <p class="pl-1">{{ $t('upload.or_drag_and_drop') }}</p>
        </div>
        <p class="text-xs text-gray-500">
          {{ acceptedFormats || $t('upload.all_files') }}
        </p>
      </div>

      <!-- Uploading State -->
      <div v-if="uploading" class="space-y-4">
        <div class="inline-block animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600"></div>
        <p class="text-sm text-gray-600">{{ $t('upload.uploading') }}</p>
        <div class="w-full bg-gray-200 rounded-full h-2">
          <div
            class="bg-primary-600 h-2 rounded-full transition-all duration-300"
            :style="{ width: `${uploadProgress}%` }"
          ></div>
        </div>
        <p class="text-xs text-gray-500">{{ uploadProgress }}%</p>
      </div>

      <!-- File Preview -->
      <div v-if="fileUrl && !uploading" class="space-y-4">
        <!-- Image Preview -->
        <div v-if="isImage" class="relative">
          <img :src="fileUrl" :alt="fileName" class="max-h-48 mx-auto rounded-lg shadow-md" />
        </div>

        <!-- File Info -->
        <div v-else class="flex items-center justify-center space-x-3 text-sm">
          <svg class="h-10 w-10 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
          </svg>
          <div class="text-left">
            <p class="font-medium text-gray-900">{{ fileName }}</p>
            <p class="text-xs text-gray-500">{{ fileSize }}</p>
          </div>
        </div>

        <!-- Change/Remove Buttons -->
        <div class="flex justify-center space-x-3">
          <button
            @click.stop="$refs.fileInput?.click()"
            type="button"
            class="text-sm text-primary-600 hover:text-primary-700 font-medium"
          >
            {{ $t('upload.change_file') }}
          </button>
          <button
            @click.stop="removeFile"
            type="button"
            class="text-sm text-red-600 hover:text-red-700 font-medium"
          >
            {{ $t('upload.remove_file') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Multiple Files Display -->
    <div v-if="props.multiple && uploadedFiles.length > 0" class="mt-4 space-y-2">
      <div
        v-for="(file, index) in uploadedFiles"
        :key="index"
        class="flex items-center justify-between p-3 bg-gray-50 border border-gray-200 rounded-lg"
      >
        <div class="flex items-center space-x-3 flex-1">
          <svg class="h-8 w-8 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
          </svg>
          <div class="flex-1">
            <p class="text-sm font-medium text-gray-900">{{ getFileNameFromUrl(file) }}</p>
            <p class="text-xs text-gray-500">{{ $t('upload.file') }} {{ index + 1 }}</p>
          </div>
        </div>
        <button
          @click="removeFileFromList(index)"
          type="button"
          class="text-red-600 hover:text-red-800 p-2"
        >
          <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
          </svg>
        </button>
      </div>
    </div>

    <!-- Hidden File Input -->
    <input
      ref="fileInput"
      type="file"
      :accept="accept"
      :multiple="props.multiple"
      @change="handleFileSelect"
      class="hidden"
    />

    <!-- File URL Input (fallback) -->
    <div v-if="showUrlInput" class="mt-4">
      <label class="block text-sm font-medium text-gray-700 mb-2">
        {{ $t('upload.or_enter_url') }}
      </label>
      <input
        :value="fileUrl"
        @input="$emit('update:modelValue', $event.target.value)"
        type="url"
        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500"
        :placeholder="$t('upload.file_url_placeholder')"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from '@/composables/useToast'

const props = defineProps<{
  modelValue: string | string[]
  accept?: string
  acceptedFormats?: string
  maxSize?: number // in MB
  showUrlInput?: boolean
  uploadEndpoint?: string
  multiple?: boolean
}>()

const emit = defineEmits(['update:modelValue'])

const { t } = useI18n()
const { showToast } = useToast()

const isDragging = ref(false)
const uploading = ref(false)
const uploadProgress = ref(0)
const fileInput = ref<HTMLInputElement | null>(null)

const uploadedFiles = computed(() => {
  if (props.multiple) {
    return Array.isArray(props.modelValue) ? props.modelValue : []
  }
  return []
})

const fileUrl = computed(() => {
  if (props.multiple) return ''
  return typeof props.modelValue === 'string' ? props.modelValue : ''
})

const fileName = computed(() => {
  if (!fileUrl.value) return ''
  return fileUrl.value.split('/').pop() || 'file'
})

const fileSize = computed(() => {
  // This would come from actual file upload metadata
  return ''
})

const isImage = computed(() => {
  if (!fileUrl.value) return false
  const imageExtensions = ['.jpg', '.jpeg', '.png', '.gif', '.webp', '.svg']
  return imageExtensions.some(ext => fileUrl.value.toLowerCase().endsWith(ext))
})

const getFileNameFromUrl = (url: string) => {
  return url.split('/').pop() || 'file'
}

const handleDrop = (e: DragEvent) => {
  isDragging.value = false
  const files = e.dataTransfer?.files
  if (files && files.length > 0) {
    if (props.multiple) {
      uploadMultipleFiles(Array.from(files))
    } else {
      uploadFile(files[0])
    }
  }
}

const handleFileSelect = (e: Event) => {
  const target = e.target as HTMLInputElement
  if (target.files && target.files.length > 0) {
    if (props.multiple) {
      uploadMultipleFiles(Array.from(target.files))
    } else {
      uploadFile(target.files[0])
    }
  }
}

const uploadFile = async (file: File) => {
  // Validate file size
  const maxSizeBytes = (props.maxSize || 10) * 1024 * 1024
  if (file.size > maxSizeBytes) {
    showToast(t('upload.file_too_large', { max: props.maxSize || 10 }), 'error')
    return
  }

  uploading.value = true
  uploadProgress.value = 0

  try {
    // If uploadEndpoint is provided, upload to server
    if (props.uploadEndpoint) {
      const formData = new FormData()
      formData.append('file', file)

      // Simulate upload with progress (replace with actual API call)
      const interval = setInterval(() => {
        uploadProgress.value = Math.min(uploadProgress.value + 10, 90)
      }, 200)

      // TODO: Replace with actual upload API call
      // const response = await api.post(props.uploadEndpoint, formData, {
      //   onUploadProgress: (progressEvent) => {
      //     uploadProgress.value = Math.round((progressEvent.loaded * 100) / progressEvent.total)
      //   }
      // })

      // Simulate upload delay
      await new Promise(resolve => setTimeout(resolve, 2000))
      clearInterval(interval)
      uploadProgress.value = 100

      // For now, create a local URL (in production, use server response)
      const url = URL.createObjectURL(file)
      emit('update:modelValue', url)
      
      showToast(t('upload.upload_success'), 'success')
    } else {
      // Just create a local preview URL
      const url = URL.createObjectURL(file)
      emit('update:modelValue', url)
      uploadProgress.value = 100
    }
  } catch (error: any) {
    showToast(error.response?.data?.message || t('upload.upload_error'), 'error')
  } finally {
    uploading.value = false
  }
}

const uploadMultipleFiles = async (files: File[]) => {
  // Validate each file size
  const maxSizeBytes = (props.maxSize || 10) * 1024 * 1024
  const validFiles = files.filter(file => {
    if (file.size > maxSizeBytes) {
      showToast(t('upload.file_too_large', { max: props.maxSize || 10, name: file.name }), 'error')
      return false
    }
    return true
  })

  if (validFiles.length === 0) return

  uploading.value = true
  uploadProgress.value = 0

  try {
    const urls: string[] = []
    
    for (let i = 0; i < validFiles.length; i++) {
      const file = validFiles[i]
      
      if (props.uploadEndpoint) {
        const formData = new FormData()
        formData.append('file', file)

        // TODO: Replace with actual upload API call
        await new Promise(resolve => setTimeout(resolve, 1000))
        
        const url = URL.createObjectURL(file)
        urls.push(url)
      } else {
        const url = URL.createObjectURL(file)
        urls.push(url)
      }
      
      uploadProgress.value = Math.round(((i + 1) / validFiles.length) * 100)
    }

    // Emit the array of URLs
    const currentFiles = Array.isArray(props.modelValue) ? props.modelValue : []
    emit('update:modelValue', [...currentFiles, ...urls])
    
    showToast(t('upload.files_uploaded', { count: urls.length }), 'success')
  } catch (error: any) {
    showToast(error.response?.data?.message || t('upload.upload_error'), 'error')
  } finally {
    uploading.value = false
  }
}

const removeFile = () => {
  emit('update:modelValue', '')
  if (fileInput.value) {
    fileInput.value.value = ''
  }
}

const removeFileFromList = (index: number) => {
  const currentFiles = Array.isArray(props.modelValue) ? props.modelValue : []
  const newFiles = currentFiles.filter((_, i) => i !== index)
  emit('update:modelValue', newFiles)
}
</script>

