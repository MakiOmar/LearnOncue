<template>
  <div class="w-full space-y-3">
    <div
      class="rounded-container border-2 border-dashed p-6 text-center"
      :class="isDragging ? 'border-primary-500 bg-primary-50' : 'border-slate-300'"
      @dragover.prevent="isDragging = true"
      @dragleave.prevent="isDragging = false"
      @drop.prevent="handleDrop"
    >
      <div v-if="uploading" class="space-y-2" role="status">
        <p class="text-sm text-slate-700">{{ $t('upload.uploading') }} <bdi dir="ltr">{{ uploadProgress }}%</bdi></p>
        <div class="h-2 w-full rounded-full bg-slate-200">
          <div class="h-2 rounded-full bg-primary-600" :style="{ width: `${uploadProgress}%` }" />
        </div>
      </div>
      <div v-else class="space-y-2">
        <ArrowUpTrayIcon class="mx-auto h-8 w-8 text-slate-500" aria-hidden="true" />
        <div class="flex flex-wrap items-center justify-center gap-2 text-sm text-slate-600">
          <button type="button" class="btn-secondary" @click="fileInput?.click()">
            {{ fileUrl ? $t('upload.change_file') : $t('upload.click_to_upload') }}
          </button>
          <span>{{ $t('upload.or_drag_and_drop') }}</span>
        </div>
        <p class="form-help">{{ acceptedFormats || $t('upload.all_files') }}</p>
      </div>
      <input ref="fileInput" type="file" class="hidden" :accept="accept || MEDIA_ACCEPT" :multiple="multiple" @change="handleFileSelect" />
    </div>

    <ul v-if="files.length" class="space-y-2">
      <li v-for="(url, index) in files" :key="`${url}-${index}`" class="flex items-center gap-3 rounded-control border border-slate-200 bg-slate-50 p-2">
        <img v-if="isImage(url)" :src="url" alt="" class="h-10 w-10 rounded object-cover" />
        <DocumentIcon v-else class="h-8 w-8 shrink-0 text-primary-700" aria-hidden="true" />
        <a :href="url" target="_blank" rel="noopener noreferrer" class="btn-link min-w-0 flex-1 truncate text-sm">
          <bdi dir="ltr">{{ nameOf(url) }}</bdi>
        </a>
        <button type="button" class="btn-icon text-red-700" :aria-label="`${$t('upload.remove_file')}: ${nameOf(url)}`" @click="remove(index)">
          <XMarkIcon class="h-5 w-5" aria-hidden="true" />
        </button>
      </li>
    </ul>

    <div v-if="showUrlInput">
      <label :for="urlId" class="form-label">{{ $t('upload.or_enter_url') }}</label>
      <div class="flex gap-2">
        <input
          :id="urlId"
          v-model="urlDraft"
          type="url"
          dir="ltr"
          class="input-field flex-1"
          :placeholder="$t('upload.file_url_placeholder')"
          @keydown.enter.prevent="addUrl"
        />
        <button type="button" class="btn-secondary" :disabled="!validUrl" @click="addUrl">{{ $t('common.add') }}</button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'
import { ArrowUpTrayIcon, DocumentIcon, XMarkIcon } from '@heroicons/vue/24/outline'
import { apiErrorMessage } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { fileExtension, MEDIA_ACCEPT, MEDIA_EXTENSIONS, MEDIA_MAX_MB, uploadMediaFile } from '@/utils/media'

const props = defineProps<{
  modelValue: string | string[] | null
  accept?: string
  acceptedFormats?: string
  maxSize?: number
  showUrlInput?: boolean
  multiple?: boolean
}>()
const emit = defineEmits<{ 'update:modelValue': [value: string | string[]] }>()

const { t } = useI18n()
const { showToast } = useToast()
const urlId = useId()
const isDragging = ref(false)
const uploading = ref(false)
const uploadProgress = ref(0)
const fileInput = ref<HTMLInputElement | null>(null)
const urlDraft = ref('')

const files = computed(() => (Array.isArray(props.modelValue) ? props.modelValue : props.modelValue ? [props.modelValue] : []))
const fileUrl = computed(() => (props.multiple ? '' : files.value[0] || ''))
const validUrl = computed(() => /^https?:\/\/\S+$/i.test(urlDraft.value.trim()))

const nameOf = (url: string) => {
  const name = url.split(/[?#]/)[0].split('/').pop() || url
  try {
    return decodeURIComponent(name)
  } catch {
    return name
  }
}
const isImage = (url: string) => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'].includes(fileExtension(url))

const add = (urls: string[]) => {
  if (!urls.length) return
  emit('update:modelValue', props.multiple ? [...files.value, ...urls] : urls[0])
}
const remove = (index: number) => emit('update:modelValue', props.multiple ? files.value.filter((_, i) => i !== index) : '')
const addUrl = () => {
  if (!validUrl.value) return
  add([urlDraft.value.trim()])
  urlDraft.value = ''
}

const accepted = computed(() =>
  props.accept ? props.accept.split(',').map((item) => item.trim().replace(/^\./, '').toLowerCase()) : MEDIA_EXTENSIONS,
)

const upload = async (selected: File[]) => {
  if (uploading.value || !selected.length) return
  const max = props.maxSize || MEDIA_MAX_MB
  const valid = selected.filter((file) => {
    if (file.size > max * 1024 * 1024) {
      showToast(t('upload.file_too_large', { max, name: file.name }), 'error')
      return false
    }
    if (!accepted.value.includes(fileExtension(file.name))) {
      showToast(t('media.validation.invalid_file_type', { name: file.name, type: fileExtension(file.name) || file.type }), 'error')
      return false
    }
    return true
  })
  if (!valid.length) return

  uploading.value = true
  uploadProgress.value = 0
  const urls: string[] = []
  for (const [index, file] of valid.entries()) {
    try {
      const media = await uploadMediaFile(file, (percent) => {
        uploadProgress.value = Math.round((index * 100 + percent) / valid.length)
      })
      urls.push(media.url)
    } catch (error) {
      showToast(apiErrorMessage(error, t('upload.upload_error')), 'error')
    }
  }
  uploading.value = false
  add(urls)
  if (urls.length) showToast(urls.length === 1 ? t('upload.upload_success') : t('upload.files_uploaded', { count: urls.length }), 'success')
}

const handleDrop = (event: DragEvent) => {
  isDragging.value = false
  const dropped = Array.from(event.dataTransfer?.files || [])
  upload(props.multiple ? dropped : dropped.slice(0, 1))
}
const handleFileSelect = (event: Event) => {
  const target = event.target as HTMLInputElement
  upload(Array.from(target.files || []))
  target.value = ''
}
</script>
