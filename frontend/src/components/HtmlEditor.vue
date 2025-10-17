<template>
  <div>
    <div class="flex justify-between items-center mb-2">
      <label class="block text-sm font-medium text-gray-700">
        {{ label }}
      </label>
      <div class="flex gap-2">
        <button
          type="button"
          @click="mode = 'visual'"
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
          @click="mode = 'code'"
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
    
    <!-- Visual Editor Mode with Simple Toolbar -->
    <div v-if="mode === 'visual'" class="border border-gray-300 rounded-lg overflow-hidden">
      <!-- Simple Formatting Toolbar -->
      <div class="bg-gray-50 border-b border-gray-300 p-2 flex gap-2 flex-wrap">
        <button
          v-for="tool in simpleTools"
          :key="tool.name"
          type="button"
          @click="applyFormat(tool.tag, tool.attributes)"
          class="px-3 py-1 text-xs font-medium bg-white border border-gray-300 rounded hover:bg-gray-100"
          :title="tool.name"
        >
          {{ tool.label }}
        </button>
      </div>
      
      <!-- Content Editable Div -->
      <div
        ref="editableDiv"
        contenteditable="true"
        @input="onVisualInput"
        class="w-full min-h-[300px] p-4 focus:outline-none prose max-w-none"
        v-html="modelValue"
      ></div>
      
      <div class="px-4 py-2 bg-gray-100 border-t border-gray-300 text-xs text-gray-600">
        {{ $t('courses.visual_editor_hint') }}
      </div>
    </div>
    
    <!-- Code Editor Mode -->
    <div v-else-if="mode === 'code'" class="border border-gray-300 rounded-lg overflow-hidden">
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

const mode = ref<'visual' | 'code' | 'preview'>('visual')
const editableDiv = ref<HTMLDivElement | null>(null)

const simpleTools = [
  { name: 'Bold', label: 'B', tag: 'strong', attributes: {} },
  { name: 'Italic', label: 'I', tag: 'em', attributes: {} },
  { name: 'Underline', label: 'U', tag: 'u', attributes: {} },
  { name: 'Heading 1', label: 'H1', tag: 'h1', attributes: {} },
  { name: 'Heading 2', label: 'H2', tag: 'h2', attributes: {} },
  { name: 'Heading 3', label: 'H3', tag: 'h3', attributes: {} },
  { name: 'Paragraph', label: 'P', tag: 'p', attributes: {} },
  { name: 'List', label: 'UL', tag: 'ul', attributes: {} },
  { name: 'List Item', label: 'LI', tag: 'li', attributes: {} },
  { name: 'RTL', label: 'RTL', tag: 'div', attributes: { dir: 'rtl' } },
]

const applyFormat = (tag: string, attributes: Record<string, string>) => {
  const selection = window.getSelection()
  if (!selection || selection.rangeCount === 0) return
  
  const range = selection.getRangeAt(0)
  const selectedText = range.toString()
  
  if (selectedText) {
    const element = document.createElement(tag)
    Object.entries(attributes).forEach(([key, value]) => {
      element.setAttribute(key, value)
    })
    element.textContent = selectedText
    
    range.deleteContents()
    range.insertNode(element)
    
    // Update model
    if (editableDiv.value) {
      emit('update:modelValue', editableDiv.value.innerHTML)
    }
  }
}

const onVisualInput = () => {
  if (editableDiv.value) {
    emit('update:modelValue', editableDiv.value.innerHTML)
  }
}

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

textarea::-webkit-scrollbar,
[contenteditable]::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

textarea::-webkit-scrollbar-track,
[contenteditable]::-webkit-scrollbar-track {
  background: #f1f1f1;
}

textarea::-webkit-scrollbar-thumb,
[contenteditable]::-webkit-scrollbar-thumb {
  background: #888;
  border-radius: 4px;
}

textarea::-webkit-scrollbar-thumb:hover,
[contenteditable]::-webkit-scrollbar-thumb:hover {
  background: #555;
}

/* Visual editor styling */
[contenteditable] {
  outline: none;
}

[contenteditable]:focus {
  outline: none;
}
</style>

