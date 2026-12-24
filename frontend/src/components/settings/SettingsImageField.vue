<template>
  <div>
    <p class="block text-sm font-medium text-slate-700 mb-2">{{ label }}</p>
    <div class="flex flex-col sm:flex-row gap-4">
      <div class="h-24 w-24 shrink-0 rounded-xl border border-slate-200 bg-slate-50 overflow-hidden flex items-center justify-center">
        <img v-if="modelValue" :src="modelValue" :alt="label" class="h-full w-full object-cover" />
        <span v-else class="px-2 text-center text-xs text-slate-400">{{ $t('site_settings.no_image') }}</span>
      </div>
      <div class="flex-1 space-y-3">
        <div class="flex flex-wrap gap-2">
          <button type="button" class="btn-outline min-h-10" @click="pickerOpen = true">
            {{ $t('site_settings.choose_image') }}
          </button>
          <button
            v-if="modelValue"
            type="button"
            class="btn-secondary min-h-10"
            @click="emit('update:modelValue', '')"
          >
            {{ $t('site_settings.remove_image') }}
          </button>
        </div>
        <label class="block">
          <span class="sr-only">{{ $t('site_settings.image_url') }}</span>
          <input
            :value="modelValue"
            type="url"
            class="input-field w-full"
            :placeholder="$t('site_settings.image_url_placeholder')"
            @input="onUrlInput"
          />
        </label>
        <p v-if="help" class="text-xs text-slate-500">{{ help }}</p>
      </div>
    </div>
    <MediaLibraryPicker
      v-if="pickerOpen"
      filter-type="image"
      @close="pickerOpen = false"
      @select="onSelect"
    />
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import MediaLibraryPicker from '@/components/MediaLibraryPicker.vue'

defineProps<{
  modelValue: string
  label: string
  help?: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()

const pickerOpen = ref(false)

const onUrlInput = (event: Event) => {
  emit('update:modelValue', (event.target as HTMLInputElement).value)
}

const onSelect = (media: { url?: string }) => {
  if (media?.url) {
    emit('update:modelValue', media.url)
  }
  pickerOpen.value = false
}
</script>
