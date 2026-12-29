<template>
  <div class="space-y-8">
    <!-- Thumbnail -->
    <div>
      <h3 class="text-lg font-medium text-gray-900 mb-4">{{ $t('courses.thumbnail') }}</h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
          <label for="course-thumbnail" class="form-label">
            {{ $t('courses.thumbnail_url') }}
          </label>
          <div class="flex flex-wrap gap-2">
            <input
              id="course-thumbnail"
              :value="thumbnail"
              @input="$emit('update:thumbnail', ($event.target as HTMLInputElement).value)"
              type="url"
              class="input-field min-w-48 flex-1" dir="ltr"
              :placeholder="$t('courses.thumbnail_placeholder')"
            />
            <button
              @click="openMediaLibrary('thumbnail')"
              class="btn-secondary whitespace-nowrap"
              type="button"
            >
              <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
              </svg>
              {{ $t('courses.select_from_library') }}
            </button>
            <button v-if="thumbnail" type="button" class="btn-ghost whitespace-nowrap" @click="clearThumbnail">
              {{ $t('common.remove') }}
            </button>
          </div>
          <p class="mt-1 text-xs text-slate-600">{{ $t('courses.recommended_size') }}: 400x300px</p>
          <label v-if="showThumbnailAlt" for="course-thumbnail-alt" class="form-label mt-4">
            {{ $t('media.alt_text') }}
          </label>
          <input
            v-if="showThumbnailAlt"
            id="course-thumbnail-alt"
            :value="thumbnailAlt"
            @input="$emit('update:thumbnailAlt', ($event.target as HTMLInputElement).value)"
            type="text"
            class="input-field"
            :placeholder="$t('media.alt_text')"
          />
        </div>
        <div v-if="thumbnail" class="border border-gray-200 rounded-lg p-4 bg-gray-50">
          <p class="text-sm font-medium text-gray-700 mb-2">{{ $t('courses.preview') }}</p>
          <img :src="thumbnail" :alt="thumbnailAlt || $t('courses.thumbnail')" class="w-full h-48 object-cover rounded-lg" />
        </div>
      </div>
    </div>

    <!-- Cover Image -->
    <div v-if="showCover">
      <h3 class="text-lg font-medium text-gray-900 mb-4">{{ $t('courses.cover_image') }}</h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
          <label for="course-cover" class="form-label">
            {{ $t('courses.cover_image_url') }}
          </label>
          <div class="flex flex-wrap gap-2">
            <input
              id="course-cover"
              :value="cover"
              @input="$emit('update:cover', ($event.target as HTMLInputElement).value)"
              type="url"
              class="input-field min-w-48 flex-1" dir="ltr"
              :placeholder="$t('courses.cover_image_placeholder')"
            />
            <button
              @click="openMediaLibrary('cover')"
              class="btn-secondary whitespace-nowrap"
              type="button"
            >
              <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
              </svg>
              {{ $t('courses.select_from_library') }}
            </button>
            <button v-if="cover" type="button" class="btn-ghost whitespace-nowrap" @click="emit('update:cover', '')">
              {{ $t('common.remove') }}
            </button>
          </div>
          <p class="mt-1 text-xs text-slate-600">{{ $t('courses.recommended_size') }}: 1200x630px</p>
        </div>
        <div v-if="cover" class="border border-gray-200 rounded-lg p-4 bg-gray-50">
          <p class="text-sm font-medium text-gray-700 mb-2">{{ $t('courses.preview') }}</p>
          <img :src="cover" alt="Cover" class="w-full h-48 object-cover rounded-lg" />
        </div>
      </div>
    </div>

    <MediaLibraryPicker
      v-if="showMediaPicker"
      @close="showMediaPicker = false"
      @select="handleMediaSelect"
      :filter-type="'image'"
    />
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import MediaLibraryPicker from '@/components/MediaLibraryPicker.vue'

withDefaults(
  defineProps<{
    thumbnail: string
    cover?: string
    thumbnailAlt?: string
    showCover?: boolean
    showThumbnailAlt?: boolean
  }>(),
  {
    cover: '',
    thumbnailAlt: '',
    showCover: true,
    showThumbnailAlt: true,
  },
)

const emit = defineEmits(['update:thumbnail', 'update:cover', 'update:thumbnailAlt'])

const { t } = useI18n()

const showMediaPicker = ref(false)
const currentField = ref<'thumbnail' | 'cover'>('thumbnail')

const openMediaLibrary = (field: 'thumbnail' | 'cover') => {
  currentField.value = field
  showMediaPicker.value = true
}

const clearThumbnail = () => {
  emit('update:thumbnail', '')
  emit('update:thumbnailAlt', '')
}

const handleMediaSelect = (media: { url: string; alt_text?: string | null }) => {
  if (currentField.value === 'thumbnail') {
    emit('update:thumbnail', media.url)
    emit('update:thumbnailAlt', media.alt_text?.trim() || '')
  } else {
    emit('update:cover', media.url)
  }
  showMediaPicker.value = false
}
</script>