<template>
  <div>
    <div class="flex justify-between items-center mb-2">
      <label class="block text-sm font-medium text-gray-700">
        {{ label }}
      </label>
      <div class="flex gap-2">
        <button
          type="button"
          @click="setMode('visual')"
          :class="[
            'px-3 py-1 text-xs font-medium rounded transition-colors',
            mode === 'visual'
              ? 'bg-primary-600 text-white'
              : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
          ]"
        >
          <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
          </svg>
          {{ $t('courses.visual_editor') }}
        </button>
        <button
          type="button"
          @click="setMode('code')"
          :class="[
            'px-3 py-1 text-xs font-medium rounded transition-colors',
            mode === 'code'
              ? 'bg-primary-600 text-white'
              : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
          ]"
        >
          <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path>
          </svg>
          {{ $t('courses.code_editor') }}
        </button>
      </div>
    </div>
    
    <!-- Visual Editor - Only render when in visual mode -->
    <div v-if="mode === 'visual'" class="border border-gray-300 rounded-lg overflow-hidden">
      <QuillEditor
        :content="internalContent"
        @update:content="onQuillUpdate"
        contentType="html"
        theme="snow"
        :toolbar="toolbar"
        class="min-h-[200px]"
        :key="editorKey"
      />
    </div>
    
    <!-- Code Editor -->
    <div v-if="mode === 'code'" class="border border-gray-300 rounded-lg overflow-hidden">
      <textarea
        :value="internalContent"
        @input="onTextareaInput"
        class="w-full min-h-[200px] p-4 font-mono text-sm bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500 resize-y"
        :placeholder="$t('courses.html_code_placeholder')"
        spellcheck="false"
      ></textarea>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { QuillEditor } from '@vueup/vue-quill'

interface Props {
  modelValue: string
  label?: string
  toolbar?: any[]
}

const props = withDefaults(defineProps<Props>(), {
  label: 'Description',
  toolbar: () => [
    ['bold', 'italic', 'underline', 'strike'],
    ['blockquote', 'code-block'],
    [{ 'header': 1 }, { 'header': 2 }],
    [{ 'list': 'ordered' }, { 'list': 'bullet' }],
    [{ 'script': 'sub' }, { 'script': 'super' }],
    [{ 'indent': '-1' }, { 'indent': '+1' }],
    [{ 'direction': 'rtl' }],
    [{ 'size': ['small', false, 'large', 'huge'] }],
    [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
    [{ 'color': [] }, { 'background': [] }],
    [{ 'font': [] }],
    [{ 'align': [] }],
    ['link', 'image', 'video'],
    ['clean']
  ]
})

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()

const mode = ref<'visual' | 'code'>('visual')
const internalContent = ref(props.modelValue)
const editorKey = ref(0)

// Watch for external changes
watch(() => props.modelValue, (newValue) => {
  if (newValue !== internalContent.value) {
    internalContent.value = newValue
  }
})

const onQuillUpdate = (content: string) => {
  internalContent.value = content
  emit('update:modelValue', content)
}

const onTextareaInput = (event: Event) => {
  const target = event.target as HTMLTextAreaElement
  internalContent.value = target.value
  emit('update:modelValue', target.value)
}

const setMode = (newMode: 'visual' | 'code') => {
  if (newMode === 'visual' && mode.value === 'code') {
    // Increment key to force QuillEditor to remount with fresh content
    editorKey.value++
  }
  mode.value = newMode
}
</script>

