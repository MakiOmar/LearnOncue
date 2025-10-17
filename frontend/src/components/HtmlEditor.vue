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
    
    <!-- Visual Editor Mode with Enhanced Toolbar -->
    <div v-if="mode === 'visual'" class="border border-gray-300 rounded-lg overflow-hidden">
      <!-- Enhanced Formatting Toolbar -->
      <div class="bg-gray-50 border-b border-gray-300 p-3">
        <!-- Text Formatting Row -->
        <div class="flex gap-2 flex-wrap mb-2 pb-2 border-b border-gray-200">
          <button
            type="button"
            @click="execCommand('bold')"
            class="toolbar-btn"
            title="Bold (Ctrl+B)"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M5 3v14h5.5c2.5 0 4.5-2 4.5-4.5 0-1.5-.8-2.8-2-3.5.8-.7 1.3-1.7 1.3-2.8C14.3 4.5 12.8 3 11 3H5zm2 2h3.5c1.4 0 2.5 1.1 2.5 2.5S11.9 10 10.5 10H7V5zm0 7h4c1.7 0 3 1.3 3 3s-1.3 3-3 3H7v-6z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('italic')"
            class="toolbar-btn"
            title="Italic (Ctrl+I)"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M9 3h8v2h-3l-4 10h3v2H5v-2h3l4-10H9V3z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('underline')"
            class="toolbar-btn"
            title="Underline (Ctrl+U)"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M5 2h2v7c0 2.2 1.8 4 4 4s4-1.8 4-4V2h2v7c0 3.3-2.7 6-6 6s-6-2.7-6-6V2zm-1 16h12v2H4v-2z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('strikeThrough')"
            class="toolbar-btn"
            title="Strikethrough"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M3 9h14v2H3V9zm4-4h6v2H7V5zm0 8h6v2H7v-2z"/>
            </svg>
          </button>
          
          <div class="w-px bg-gray-300 mx-1"></div>
          
          <button
            type="button"
            @click="execCommand('insertUnorderedList')"
            class="toolbar-btn"
            title="Bullet List"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M3 5h2v2H3V5zm0 4h2v2H3V9zm0 4h2v2H3v-2zm4-8h10v2H7V5zm0 4h10v2H7V9zm0 4h10v2H7v-2z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('insertOrderedList')"
            class="toolbar-btn"
            title="Numbered List"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M3 3h1v4H3V3zm0 6h1v4H3V9zm0 6h1v2H3v-2zm4-10h10v2H7V5zm0 4h10v2H7V9zm0 4h10v2H7v-2z"/>
            </svg>
          </button>
          
          <div class="w-px bg-gray-300 mx-1"></div>
          
          <button
            type="button"
            @click="execCommand('justifyLeft')"
            class="toolbar-btn"
            title="Align Left"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M3 5h14v2H3V5zm0 4h10v2H3V9zm0 4h14v2H3v-2zm0 4h10v2H3v-2z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('justifyCenter')"
            class="toolbar-btn"
            title="Align Center"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M3 5h14v2H3V5zm2 4h10v2H5V9zm-2 4h14v2H3v-2zm2 4h10v2H5v-2z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('justifyRight')"
            class="toolbar-btn"
            title="Align Right"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M3 5h14v2H3V5zm4 4h10v2H7V9zm-4 4h14v2H3v-2zm4 4h10v2H7v-2z"/>
            </svg>
          </button>
        </div>
        
        <!-- Headings and Blocks Row -->
        <div class="flex gap-2 flex-wrap mb-2 pb-2 border-b border-gray-200">
          <button
            type="button"
            @click="formatBlock('h1')"
            class="toolbar-btn"
            title="Heading 1"
          >
            H1
          </button>
          <button
            type="button"
            @click="formatBlock('h2')"
            class="toolbar-btn"
            title="Heading 2"
          >
            H2
          </button>
          <button
            type="button"
            @click="formatBlock('h3')"
            class="toolbar-btn"
            title="Heading 3"
          >
            H3
          </button>
          <button
            type="button"
            @click="formatBlock('h4')"
            class="toolbar-btn"
            title="Heading 4"
          >
            H4
          </button>
          <button
            type="button"
            @click="formatBlock('p')"
            class="toolbar-btn"
            title="Paragraph"
          >
            P
          </button>
          <button
            type="button"
            @click="execCommand('formatBlock', '<blockquote>')"
            class="toolbar-btn"
            title="Quote"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M6 11c0-1.1.9-2 2-2V6c-2.2 0-4 1.8-4 4v4h4v-3H6zm8 0c0-1.1.9-2 2-2V6c-2.2 0-4 1.8-4 4v4h4v-3h-2z"/>
            </svg>
          </button>
          
          <div class="w-px bg-gray-300 mx-1"></div>
          
          <button
            type="button"
            @click="insertRTLDiv"
            class="toolbar-btn"
            title="Insert RTL Container"
          >
            RTL
          </button>
        </div>
        
        <!-- Actions Row -->
        <div class="flex gap-2 flex-wrap">
          <button
            type="button"
            @click="insertLink"
            class="toolbar-btn"
            title="Insert Link"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M8.5 10.5a1.5 1.5 0 113 0 1.5 1.5 0 01-3 0z"/>
              <path d="M12.5 3a4.5 4.5 0 00-3.2 7.7l-1.3 1.3a4.5 4.5 0 106.4 0l-1.3-1.3A4.5 4.5 0 0012.5 3zm-6 9.5a2.5 2.5 0 115 0 2.5 2.5 0 01-5 0z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('removeFormat')"
            class="toolbar-btn"
            title="Clear Formatting"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M8 3h8v2h-2.8l-1.6 5h1.4v2h-2l-1 3h-2l1-3H7l-1 3H4l1-3H3v-2h2.4l1.6-5H5V3h3zm2 2l-1.6 5h2.2l1.6-5h-2.2z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('undo')"
            class="toolbar-btn"
            title="Undo"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M8 3v2H4.5C3.1 5 2 6.1 2 7.5S3.1 10 4.5 10H13v2H4.5C2 12 0 10 0 7.5S2 3 4.5 3H8z"/>
              <path d="M6 1l4 4-4 4V1z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('redo')"
            class="toolbar-btn"
            title="Redo"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M12 3v2h3.5C16.9 5 18 6.1 18 7.5S16.9 10 15.5 10H7v2h8.5c2.5 0 4.5-2 4.5-4.5S17.5 3 15.5 3H12z"/>
              <path d="M14 1v8l4-4-4-4z"/>
            </svg>
          </button>
        </div>
      </div>
      
      <!-- Content Editable Div -->
      <div
        ref="editableDiv"
        contenteditable="true"
        @input="onVisualInput"
        @paste="onPaste"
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

const execCommand = (command: string, value: string | null = null) => {
  document.execCommand(command, false, value || undefined)
  if (editableDiv.value) {
    emit('update:modelValue', editableDiv.value.innerHTML)
  }
}

const formatBlock = (tag: string) => {
  document.execCommand('formatBlock', false, tag)
  if (editableDiv.value) {
    emit('update:modelValue', editableDiv.value.innerHTML)
  }
}

const insertLink = () => {
  const url = prompt('Enter URL:')
  if (url) {
    execCommand('createLink', url)
  }
}

const insertRTLDiv = () => {
  const selection = window.getSelection()
  if (!selection || selection.rangeCount === 0) return
  
  const range = selection.getRangeAt(0)
  const selectedContent = range.extractContents()
  
  const rtlDiv = document.createElement('div')
  rtlDiv.setAttribute('dir', 'rtl')
  rtlDiv.appendChild(selectedContent)
  
  range.insertNode(rtlDiv)
  
  if (editableDiv.value) {
    emit('update:modelValue', editableDiv.value.innerHTML)
  }
}

const onVisualInput = () => {
  if (editableDiv.value) {
    emit('update:modelValue', editableDiv.value.innerHTML)
  }
}

const onPaste = (event: ClipboardEvent) => {
  // Allow pasting, browser will handle it
  setTimeout(() => {
    if (editableDiv.value) {
      emit('update:modelValue', editableDiv.value.innerHTML)
    }
  }, 10)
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

/* Toolbar button styling */
.toolbar-btn {
  @apply px-3 py-1.5 text-xs font-semibold bg-white border border-gray-300 rounded hover:bg-gray-100 hover:border-gray-400 transition-colors flex items-center justify-center min-w-[36px];
}

.toolbar-btn:active {
  @apply bg-gray-200;
}

.toolbar-btn svg {
  @apply text-gray-700;
}
</style>


