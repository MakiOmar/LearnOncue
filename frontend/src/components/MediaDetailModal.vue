<template>
  <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4" @click.self="closeModal">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-4xl w-full max-h-[90vh] overflow-hidden">
      <!-- Header -->
      <div class="flex items-center justify-between p-6 border-b border-gray-200 dark:border-gray-700">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
          {{ $t('media.attachment_details') }}
        </h2>
        <button
          @click="closeModal"
          class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors"
        >
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Content -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-6 overflow-y-auto max-h-[calc(90vh-140px)]">
        <!-- Preview Section -->
        <div class="space-y-4">
          <!-- Image Preview -->
          <div
            v-if="localMedia.mime_type?.startsWith('image/')"
            class="bg-gray-100 dark:bg-gray-700 rounded-lg overflow-hidden"
          >
            <img
              :src="localMedia.url"
              :alt="localMedia.alt_text || localMedia.title"
              class="w-full h-auto"
            />
          </div>

          <!-- Video Preview -->
          <div
            v-else-if="localMedia.mime_type?.startsWith('video/')"
            class="bg-gray-100 dark:bg-gray-700 rounded-lg overflow-hidden"
          >
            <video
              :src="localMedia.url"
              controls
              class="w-full h-auto"
            >
              Your browser does not support the video tag.
            </video>
          </div>

          <!-- Audio Preview -->
          <div
            v-else-if="localMedia.mime_type?.startsWith('audio/')"
            class="bg-gray-100 dark:bg-gray-700 rounded-lg p-8"
          >
            <div class="flex justify-center mb-4">
              <svg class="w-24 h-24 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3" />
              </svg>
            </div>
            <audio
              :src="localMedia.url"
              controls
              class="w-full"
            >
              Your browser does not support the audio tag.
            </audio>
          </div>

          <!-- Document Preview -->
          <div v-else class="bg-gray-100 dark:bg-gray-700 rounded-lg p-12 text-center">
            <svg class="w-24 h-24 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
            </svg>
            <p class="text-gray-600 dark:text-gray-400">{{ localMedia.file_name }}</p>
          </div>

          <!-- File Info -->
          <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 space-y-2 text-sm">
            <div class="flex justify-between">
              <span class="text-gray-600 dark:text-gray-400">{{ $t('media.file_name') }}:</span>
              <span class="text-gray-900 dark:text-white font-medium">{{ localMedia.file_name }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-gray-600 dark:text-gray-400">{{ $t('media.file_type') }}:</span>
              <span class="text-gray-900 dark:text-white font-medium">{{ localMedia.mime_type }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-gray-600 dark:text-gray-400">{{ $t('media.file_size') }}:</span>
              <span class="text-gray-900 dark:text-white font-medium">{{ formatFileSize(localMedia.file_size) }}</span>
            </div>
            <div v-if="localMedia.width && localMedia.height" class="flex justify-between">
              <span class="text-gray-600 dark:text-gray-400">{{ $t('media.dimensions') }}:</span>
              <span class="text-gray-900 dark:text-white font-medium">{{ localMedia.width }} × {{ localMedia.height }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-gray-600 dark:text-gray-400">{{ $t('media.uploaded_on') }}:</span>
              <span class="text-gray-900 dark:text-white font-medium">{{ formatDate(localMedia.created_at) }}</span>
            </div>
          </div>

          <!-- File URL -->
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
              {{ $t('media.file_url') }}
            </label>
            <div class="flex gap-2">
              <input
                :value="localMedia.url"
                readonly
                class="flex-1 px-3 py-2 bg-gray-100 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg text-sm text-gray-900 dark:text-white"
              />
              <button
                @click="copyUrl"
                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors"
              >
                {{ $t('media.copy_url') }}
              </button>
            </div>
          </div>
        </div>

        <!-- Edit Form -->
        <div class="space-y-4">
          <form @submit.prevent="saveChanges">
            <!-- Title -->
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                {{ $t('media.title') }}
              </label>
              <input
                v-model="localMedia.title"
                type="text"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400 focus:border-transparent"
              />
            </div>

            <!-- Alt Text (for images) -->
            <div v-if="localMedia.mime_type?.startsWith('image/')">
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                {{ $t('media.alt_text') }}
              </label>
              <input
                v-model="localMedia.alt_text"
                type="text"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400 focus:border-transparent"
              />
            </div>

            <!-- Caption -->
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                {{ $t('media.caption') }}
              </label>
              <input
                v-model="localMedia.caption"
                type="text"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400 focus:border-transparent"
              />
            </div>

            <!-- Description -->
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                {{ $t('media.description') }}
              </label>
              <textarea
                v-model="localMedia.description"
                rows="4"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400 focus:border-transparent"
              ></textarea>
            </div>

            <!-- Actions -->
            <div class="flex gap-3 pt-4">
              <button
                type="submit"
                :disabled="saving"
                class="flex-1 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
              >
                {{ saving ? $t('common.saving') : $t('media.save_changes') }}
              </button>
              <button
                type="button"
                @click="closeModal"
                class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
              >
                {{ $t('media.cancel') }}
              </button>
            </div>
          </form>

          <!-- Delete Button -->
          <div class="pt-4 border-t border-gray-200 dark:border-gray-700">
            <button
              @click="deleteMedia"
              :disabled="deleting"
              class="w-full px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-medium rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
              {{ deleting ? $t('common.deleting') : $t('media.delete_media') }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { formatDate } from '@/utils/format'
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { mediaAPI } from '@/services/api'
import Swal from 'sweetalert2'

const { t } = useI18n()

// Props
const props = defineProps<{
  media: any
}>()

// Emits
const emit = defineEmits<{
  (e: 'close'): void
  (e: 'updated'): void
  (e: 'deleted'): void
}>()

// State
const localMedia = ref({ ...props.media })
const saving = ref(false)
const deleting = ref(false)

// Watch for media changes
watch(() => props.media, (newMedia) => {
  localMedia.value = { ...newMedia }
}, { deep: true })

// Methods
const closeModal = () => {
  emit('close')
}

const saveChanges = async () => {
  saving.value = true
  try {
    await mediaAPI.updateMedia(localMedia.value.id, {
      title: localMedia.value.title,
      alt_text: localMedia.value.alt_text,
      caption: localMedia.value.caption,
      description: localMedia.value.description
    })
    
    showToast(t('media.media_updated'), 'success')
    emit('updated')
  } catch (error: any) {
    console.error('Failed to update media:', error)
    showToast(t('common.error'), 'error')
  } finally {
    saving.value = false
  }
}

const deleteMedia = async () => {
  const result = await Swal.fire({
    title: t('common.delete_named', { name: props.media.title || props.media.original_filename }),
    text: t('media.delete_confirm'),
    focusCancel: true,
    icon: 'warning',
    showCancelButton: true,
    customClass: { confirmButton: 'swal-confirm-delete' },
    confirmButtonText: t('common.delete'),
    cancelButtonText: t('common.cancel')
  })

  if (!result.isConfirmed) return

  deleting.value = true
  try {
    await mediaAPI.deleteMedia(localMedia.value.id)
    showToast(t('media.media_deleted'), 'success')
    emit('deleted')
  } catch (error: any) {
    console.error('Failed to delete media:', error)
    showToast(t('common.error'), 'error')
  } finally {
    deleting.value = false
  }
}

const copyUrl = async () => {
  try {
    await navigator.clipboard.writeText(localMedia.value.url)
    showToast(t('media.url_copied'), 'success')
  } catch (error) {
    console.error('Failed to copy URL:', error)
  }
}

// Utilities
const formatFileSize = (bytes: number) => {
  if (bytes === 0) return '0 Bytes'
  const k = 1024
  const sizes = ['Bytes', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i]
}


const showToast = (message: string, type: 'success' | 'error' | 'warning' = 'success') => {
  const icon = type === 'error' ? 'error' : type === 'warning' ? 'warning' : 'success'
  
  Swal.fire({
    icon: icon,
    title: type === 'error' ? t('common.error') : type === 'warning' ? t('common.warning') : t('common.success'),
    text: message,
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
      toast.addEventListener('mouseenter', Swal.stopTimer)
      toast.addEventListener('mouseleave', Swal.resumeTimer)
    }
  })
}
</script>

<style scoped>
/* Additional modal styles if needed */
</style>

