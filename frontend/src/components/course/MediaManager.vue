<template>
  <div class="space-y-8">
    <!-- Thumbnail -->
    <div>
      <h3 class="text-lg font-medium text-gray-900 mb-4">{{ $t('courses.thumbnail') }}</h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ $t('courses.thumbnail_url') }}
          </label>
          <div class="flex space-x-2">
            <input
              :value="thumbnail"
              @input="$emit('update:thumbnail', $event.target.value)"
              type="url"
              class="flex-1 px-4 py-3 border border-gray-300 rounded-lg"
              :placeholder="$t('courses.thumbnail_placeholder')"
            />
            <button
              @click="openMediaLibrary('thumbnail')"
              class="px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center whitespace-nowrap"
              type="button"
            >
              <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
              </svg>
              {{ $t('courses.select_from_library') }}
            </button>
          </div>
          <p class="mt-1 text-xs text-gray-500">{{ $t('courses.recommended_size') }}: 400x300px</p>
        </div>
        <div v-if="thumbnail" class="border border-gray-200 rounded-lg p-4 bg-gray-50">
          <p class="text-sm font-medium text-gray-700 mb-2">{{ $t('courses.preview') }}</p>
          <img :src="thumbnail" alt="Thumbnail" class="w-full h-48 object-cover rounded-lg" />
        </div>
      </div>
    </div>

    <!-- Cover Image -->
    <div>
      <h3 class="text-lg font-medium text-gray-900 mb-4">{{ $t('courses.cover_image') }}</h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ $t('courses.cover_image_url') }}
          </label>
          <div class="flex space-x-2">
            <input
              :value="cover"
              @input="$emit('update:cover', $event.target.value)"
              type="url"
              class="flex-1 px-4 py-3 border border-gray-300 rounded-lg"
              :placeholder="$t('courses.cover_image_placeholder')"
            />
            <button
              @click="openMediaLibrary('cover')"
              class="px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center whitespace-nowrap"
              type="button"
            >
              <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
              </svg>
              {{ $t('courses.select_from_library') }}
            </button>
          </div>
          <p class="mt-1 text-xs text-gray-500">{{ $t('courses.recommended_size') }}: 1200x630px</p>
        </div>
        <div v-if="cover" class="border border-gray-200 rounded-lg p-4 bg-gray-50">
          <p class="text-sm font-medium text-gray-700 mb-2">{{ $t('courses.preview') }}</p>
          <img :src="cover" alt="Cover" class="w-full h-48 object-cover rounded-lg" />
        </div>
      </div>
    </div>

    <!-- Media Library Picker Modal -->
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

const props = defineProps<{
  thumbnail: string
  cover: string
}>()

const emit = defineEmits(['update:thumbnail', 'update:cover'])

const { t } = useI18n()

const showMediaPicker = ref(false)
const currentField = ref<'thumbnail' | 'cover'>('thumbnail')

const openMediaLibrary = (field: 'thumbnail' | 'cover') => {
  currentField.value = field
  showMediaPicker.value = true
}

const handleMediaSelect = (media: any) => {
  if (currentField.value === 'thumbnail') {
    emit('update:thumbnail', media.url)
  } else {
    emit('update:cover', media.url)
  }
  showMediaPicker.value = false
}
</script>

