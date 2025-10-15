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
          <input
            :value="thumbnail"
            @input="$emit('update:thumbnail', $event.target.value)"
            type="url"
            class="w-full px-4 py-3 border border-gray-300 rounded-lg"
            :placeholder="$t('courses.thumbnail_placeholder')"
          />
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
          <input
            :value="cover"
            @input="$emit('update:cover', $event.target.value)"
            type="url"
            class="w-full px-4 py-3 border border-gray-300 rounded-lg"
            :placeholder="$t('courses.cover_image_placeholder')"
          />
          <p class="mt-1 text-xs text-gray-500">{{ $t('courses.recommended_size') }}: 1200x630px</p>
        </div>
        <div v-if="cover" class="border border-gray-200 rounded-lg p-4 bg-gray-50">
          <p class="text-sm font-medium text-gray-700 mb-2">{{ $t('courses.preview') }}</p>
          <img :src="cover" alt="Cover" class="w-full h-48 object-cover rounded-lg" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useI18n } from 'vue-i18n'

const props = defineProps<{
  thumbnail: string
  cover: string
}>()

const emit = defineEmits(['update:thumbnail', 'update:cover'])

const { t } = useI18n()
</script>

