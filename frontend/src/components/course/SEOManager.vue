<template>
  <div class="space-y-6">
    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ $t('courses.seo_settings') }}</h3>
    
    <div class="grid grid-cols-1 gap-6">
      <!-- Meta Title -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">
          {{ $t('courses.meta_title') }}
        </label>
        <input
          v-model="localSeo.meta_title"
          type="text"
          maxlength="60"
          class="w-full px-4 py-3 border border-gray-300 rounded-lg"
          :placeholder="$t('courses.meta_title_placeholder')"
        />
        <p class="mt-1 text-xs text-gray-500">
          {{ localSeo.meta_title?.length || 0 }}/60 {{ $t('courses.characters') }}
        </p>
      </div>

      <!-- Meta Description -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">
          {{ $t('courses.meta_description') }}
        </label>
        <textarea
          v-model="localSeo.meta_description"
          rows="3"
          maxlength="160"
          class="w-full px-4 py-3 border border-gray-300 rounded-lg"
          :placeholder="$t('courses.meta_description_placeholder')"
        ></textarea>
        <p class="mt-1 text-xs text-gray-500">
          {{ localSeo.meta_description?.length || 0 }}/160 {{ $t('courses.characters') }}
        </p>
      </div>

      <!-- Meta Keywords -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">
          {{ $t('courses.meta_keywords') }}
        </label>
        <input
          v-model="localSeo.meta_keywords"
          type="text"
          class="w-full px-4 py-3 border border-gray-300 rounded-lg"
          :placeholder="$t('courses.meta_keywords_placeholder')"
        />
        <p class="mt-1 text-xs text-gray-500">{{ $t('courses.meta_keywords_help') }}</p>
      </div>

      <!-- Open Graph -->
      <div class="border-t border-gray-200 pt-6">
        <h4 class="text-md font-medium text-gray-900 mb-4">{{ $t('courses.open_graph') }}</h4>
        
        <div class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              {{ $t('courses.og_title') }}
            </label>
            <input
              v-model="localSeo.og_title"
              type="text"
              class="w-full px-4 py-3 border border-gray-300 rounded-lg"
            />
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              {{ $t('courses.og_description') }}
            </label>
            <textarea
              v-model="localSeo.og_description"
              rows="2"
              class="w-full px-4 py-3 border border-gray-300 rounded-lg"
            ></textarea>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              {{ $t('courses.og_image') }}
            </label>
            <input
              v-model="localSeo.og_image"
              type="url"
              class="w-full px-4 py-3 border border-gray-300 rounded-lg"
            />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'

const props = defineProps<{
  modelValue: any
}>()

const emit = defineEmits(['update:modelValue'])

const { t } = useI18n()
const localSeo = ref({ ...props.modelValue })

watch(
  () => props.modelValue,
  (newVal) => {
    localSeo.value = { ...newVal }
  },
  { deep: true }
)

watch(localSeo, (newVal) => {
  emit('update:modelValue', { ...newVal })
}, { deep: true })
</script>

