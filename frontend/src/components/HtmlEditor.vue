<template>
  <div>
    <div class="flex justify-between items-center mb-2">
      <label class="block text-sm font-medium text-gray-700">
        {{ label }}
      </label>
      <div class="flex gap-2">
        <button
          type="button"
          @click="mode = 'edit'"
          :class="[
            'px-3 py-1 text-xs font-medium rounded transition-colors',
            mode === 'edit'
              ? 'bg-primary-600 text-white'
              : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
          ]"
        >
          <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path>
          </svg>
          {{ $t('courses.edit_code') }}
        </button>
        <button
          type="button"
          @click="mode = 'preview'"
          :class="[
            'px-3 py-1 text-xs font-medium rounded transition-colors',
            mode === 'preview'
              ? 'bg-primary-600 text-white'
              : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
          ]"
        >
          <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
          </svg>
          {{ $t('courses.preview') }}
        </button>
      </div>
    </div>
    
    <!-- Edit Mode -->
    <div v-if="mode === 'edit'" class="border border-gray-300 rounded-lg overflow-hidden">
      <textarea
        :value="modelValue"
        @input="onInput"
        class="w-full min-h-[300px] p-4 font-mono text-sm bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500 resize-y"
        placeholder="<div dir='rtl'>&#10;  <h1>العنوان</h1>&#10;  <p>النص هنا...</p>&#10;</div>"
        spellcheck="false"
      ></textarea>
      <div class="px-4 py-2 bg-gray-100 border-t border-gray-300 text-xs text-gray-600">
        {{ $t('courses.html_editor_hint') }}
      </div>
    </div>
    
    <!-- Preview Mode -->
    <div v-else class="border border-gray-300 rounded-lg overflow-hidden bg-white">
      <div class="p-4 min-h-[300px] prose max-w-none" v-html="modelValue"></div>
      <div class="px-4 py-2 bg-gray-100 border-t border-gray-300 text-xs text-gray-600">
        {{ $t('courses.preview_mode_hint') }}
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'

interface Props {
  modelValue: string
  label?: string
}

withDefaults(defineProps<Props>(), {
  label: 'Description'
})

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()

const mode = ref<'edit' | 'preview'>('edit')

const onInput = (event: Event) => {
  const target = event.target as HTMLTextAreaElement
  emit('update:modelValue', target.value)
}
</script>

<style scoped>
/* Enhance code editor appearance */
textarea {
  font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
  line-height: 1.6;
  tab-size: 2;
}

textarea::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

textarea::-webkit-scrollbar-track {
  background: #f1f1f1;
}

textarea::-webkit-scrollbar-thumb {
  background: #888;
  border-radius: 4px;
}

textarea::-webkit-scrollbar-thumb:hover {
  background: #555;
}
</style>

