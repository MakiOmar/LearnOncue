<template>
  <div>
    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
      <span :id="labelId" class="form-label !mb-0">{{ label }}</span>
      <div class="flex gap-2">
        <button
          type="button"
          @click="mode = 'visual'"
          :class="[
            'min-h-10 px-3 py-1 text-xs font-medium rounded-control transition-colors',
            mode === 'visual'
              ? 'bg-primary-600 text-white'
              : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
          ]"
        >
          <svg class="w-4 h-4 inline me-1" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
          </svg>
          {{ $t('courses.visual_editor') }}
        </button>
        <button
          type="button"
          @click="mode = 'code'"
          :class="[
            'min-h-10 px-3 py-1 text-xs font-medium rounded-control transition-colors',
            mode === 'code'
              ? 'bg-primary-600 text-white'
              : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
          ]"
        >
          <svg class="w-4 h-4 inline me-1" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path>
          </svg>
          {{ $t('courses.code_editor') }}
        </button>
        <button
          type="button"
          @click="mode = 'preview'"
          :class="[
            'min-h-10 px-3 py-1 text-xs font-medium rounded-control transition-colors',
            mode === 'preview'
              ? 'bg-primary-600 text-white'
              : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
          ]"
        >
          <svg class="w-4 h-4 inline me-1" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
      <div class="flex flex-wrap gap-y-1 border-b border-slate-200 bg-slate-50 px-2 py-1" role="toolbar" :aria-label="$t('editor.toolbar')">
        <!-- Text Formatting Row -->
        <div class="me-2 flex flex-wrap items-center border-e border-slate-200 pe-2">
          <button
            type="button"
            @click="execCommand('bold')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.bold')"
            :aria-label="$t('editor.bold')"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M5 3v14h5.5c2.5 0 4.5-2 4.5-4.5 0-1.5-.8-2.8-2-3.5.8-.7 1.3-1.7 1.3-2.8C14.3 4.5 12.8 3 11 3H5zm2 2h3.5c1.4 0 2.5 1.1 2.5 2.5S11.9 10 10.5 10H7V5zm0 7h4c1.7 0 3 1.3 3 3s-1.3 3-3 3H7v-6z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('italic')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.italic')"
            :aria-label="$t('editor.italic')"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M9 3h8v2h-3l-4 10h3v2H5v-2h3l4-10H9V3z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('underline')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.underline')"
            :aria-label="$t('editor.underline')"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M5 2h2v7c0 2.2 1.8 4 4 4s4-1.8 4-4V2h2v7c0 3.3-2.7 6-6 6s-6-2.7-6-6V2zm-1 16h12v2H4v-2z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('strikeThrough')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.strike')"
            :aria-label="$t('editor.strike')"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M3 9h14v2H3V9zm4-4h6v2H7V5zm0 8h6v2H7v-2z"/>
            </svg>
          </button>
          
          <div class="mx-1 h-6 w-px bg-slate-200"></div>
          
          <button
            type="button"
            @click="execCommand('insertUnorderedList')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.bullets')"
            :aria-label="$t('editor.bullets')"
          >
            <svg class="w-4 h-4 rtl:-scale-x-100" fill="currentColor" viewBox="0 0 20 20">
              <path d="M3 5h2v2H3V5zm0 4h2v2H3V9zm0 4h2v2H3v-2zm4-8h10v2H7V5zm0 4h10v2H7V9zm0 4h10v2H7v-2z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('insertOrderedList')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.numbered')"
            :aria-label="$t('editor.numbered')"
          >
            <svg class="w-4 h-4 rtl:-scale-x-100" fill="currentColor" viewBox="0 0 20 20">
              <path d="M3 3h1v4H3V3zm0 6h1v4H3V9zm0 6h1v2H3v-2zm4-10h10v2H7V5zm0 4h10v2H7V9zm0 4h10v2H7v-2z"/>
            </svg>
          </button>
          
          <div class="mx-1 h-6 w-px bg-slate-200"></div>
          
          <button
            type="button"
            @click="execCommand('justifyLeft')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.align_left')"
            :aria-label="$t('editor.align_left')"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M3 5h14v2H3V5zm0 4h10v2H3V9zm0 4h14v2H3v-2zm0 4h10v2H3v-2z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('justifyCenter')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.align_center')"
            :aria-label="$t('editor.align_center')"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M3 5h14v2H3V5zm2 4h10v2H5V9zm-2 4h14v2H3v-2zm2 4h10v2H5v-2z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('justifyRight')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.align_right')"
            :aria-label="$t('editor.align_right')"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M3 5h14v2H3V5zm4 4h10v2H7V9zm-4 4h14v2H3v-2zm4 4h10v2H7v-2z"/>
            </svg>
          </button>
        </div>
        
        <!-- Headings and Blocks Row -->
        <div class="me-2 flex flex-wrap items-center border-e border-slate-200 pe-2">
          <button
            type="button"
            @click="formatBlock('h1')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.h1')"
            :aria-label="$t('editor.h1')"
          >
            H1
          </button>
          <button
            type="button"
            @click="formatBlock('h2')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.h2')"
            :aria-label="$t('editor.h2')"
          >
            H2
          </button>
          <button
            type="button"
            @click="formatBlock('h3')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.h3')"
            :aria-label="$t('editor.h3')"
          >
            H3
          </button>
          <button
            type="button"
            @click="formatBlock('h4')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.h4')"
            :aria-label="$t('editor.h4')"
          >
            H4
          </button>
          <button
            type="button"
            @click="formatBlock('p')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.paragraph')"
            :aria-label="$t('editor.paragraph')"
          >
            P
          </button>
          <button
            type="button"
            @click="execCommand('formatBlock', '<blockquote>')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.quote')"
            :aria-label="$t('editor.quote')"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M6 11c0-1.1.9-2 2-2V6c-2.2 0-4 1.8-4 4v4h4v-3H6zm8 0c0-1.1.9-2 2-2V6c-2.2 0-4 1.8-4 4v4h4v-3h-2z"/>
            </svg>
          </button>
          
          <div class="mx-1 h-6 w-px bg-slate-200"></div>
          
          <button
            type="button"
            @click="insertRTLDiv"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.direction')"
            :aria-label="$t('editor.direction')"
          >
            RTL
          </button>
        </div>
        
        <!-- Media Row -->
        <div class="me-2 flex flex-wrap items-center border-e border-slate-200 pe-2">
          <button
            type="button"
            @click="insertImage"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.image')"
            :aria-label="$t('editor.image')"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M4 3c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2H4zm0 12V5h12v10H4zm2-7l2.5 3.01L11 7.5l3 4.5H4l2-4z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="insertVideo"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.video')"
            :aria-label="$t('editor.video')"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M2 4c0-1.1.9-2 2-2h12c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V4zm2 0v12h12V4H4zm4 4l6 4-6 4V8z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="insertEmbed"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.embed')"
            :aria-label="$t('editor.embed')"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M12.316 3.051a1 1 0 01.633 1.265l-4 12a1 1 0 11-1.898-.632l4-12a1 1 0 011.265-.633zM5.707 6.293a1 1 0 010 1.414L3.414 10l2.293 2.293a1 1 0 11-1.414 1.414l-3-3a1 1 0 010-1.414l3-3a1 1 0 011.414 0zm8.586 0a1 1 0 011.414 0l3 3a1 1 0 010 1.414l-3 3a1 1 0 11-1.414-1.414L16.586 10l-2.293-2.293a1 1 0 010-1.414z" clip-rule="evenodd"/>
            </svg>
          </button>
          
          <div class="mx-1 h-6 w-px bg-slate-200"></div>
          
          <button
            type="button"
            @click="insertLink"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.link')"
            :aria-label="$t('editor.link')"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M12.586 4.586a2 2 0 112.828 2.828l-3 3a2 2 0 01-2.828 0 1 1 0 00-1.414 1.414 4 4 0 005.656 0l3-3a4 4 0 00-5.656-5.656l-1.5 1.5a1 1 0 101.414 1.414l1.5-1.5zm-5 5a2 2 0 012.828 0 1 1 0 101.414-1.414 4 4 0 00-5.656 0l-3 3a4 4 0 105.656 5.656l1.5-1.5a1 1 0 10-1.414-1.414l-1.5 1.5a2 2 0 11-2.828-2.828l3-3z" clip-rule="evenodd"/>
            </svg>
          </button>
          <button
            type="button"
            @click="insertTable"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.table')"
            :aria-label="$t('editor.table')"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M3 3h14c.6 0 1 .4 1 1v12c0 .6-.4 1-1 1H3c-.6 0-1-.4-1-1V4c0-.6.4-1 1-1zm1 2v3h5V5H4zm7 0v3h5V5h-5zM4 10v3h5v-3H4zm7 0v3h5v-3h-5zM4 15v1h5v-1H4zm7 0v1h5v-1h-5z"/>
            </svg>
          </button>
        </div>
        
        <!-- Actions Row -->
        <div class="flex flex-wrap items-center">
          <button
            type="button"
            @click="insertHR"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.rule')"
            :aria-label="$t('editor.rule')"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M2 10h16v2H2v-2z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('removeFormat')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.clear')"
            :aria-label="$t('editor.clear')"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M8 3h8v2h-2.8l-1.6 5h1.4v2h-2l-1 3h-2l1-3H7l-1 3H4l1-3H3v-2h2.4l1.6-5H5V3h3zm2 2l-1.6 5h2.2l1.6-5h-2.2z"/>
            </svg>
          </button>
          <button
            type="button"
            @click="execCommand('undo')"
            class="toolbar-btn"
            @mousedown.prevent
            :title="$t('editor.undo')"
            :aria-label="$t('editor.undo')"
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
            @mousedown.prevent
            :title="$t('editor.redo')"
            :aria-label="$t('editor.redo')"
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
        role="textbox"
        aria-multiline="true"
        :aria-labelledby="labelId"
        @input="onVisualInput"
        @paste="onPaste"
        class="w-full min-h-[240px] p-4 focus:outline-none prose max-w-none"
      ></div>
      
      <div class="px-4 py-2 bg-gray-100 border-t border-gray-300 text-xs text-gray-600">
        {{ $t('courses.visual_editor_hint') }}
      </div>
    </div>
    
    <!-- Code Editor Mode -->
    <div v-else-if="mode === 'code'" class="border border-gray-300 rounded-lg overflow-hidden">
      <textarea
        :value="modelValue"
        :aria-labelledby="labelId"
        dir="ltr"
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
import { ref, useId, watch } from 'vue'
import { useI18n } from 'vue-i18n'

interface Props {
  modelValue: string
  label?: string
}

const props = withDefaults(defineProps<Props>(), {
  label: ''
})

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()

const { t } = useI18n()
const labelId = useId()
const mode = ref<'visual' | 'code' | 'preview'>('visual')
const editableDiv = ref<HTMLDivElement | null>(null)

watch(
  [editableDiv, () => props.modelValue],
  ([el, value]) => {
    if (el && el.innerHTML !== (value || '')) el.innerHTML = value || ''
  },
  { flush: 'post' },
)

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
  const url = prompt(t('editor.prompt_url'))
  if (url) {
    const text = prompt(t('editor.prompt_link_text'), url)
    if (text !== null) {
      const selection = window.getSelection()
      if (selection && selection.rangeCount > 0) {
        const range = selection.getRangeAt(0)
        const link = document.createElement('a')
        link.href = url
        link.textContent = text || url
        link.target = '_blank'
        range.deleteContents()
        range.insertNode(link)
        
        if (editableDiv.value) {
          emit('update:modelValue', editableDiv.value.innerHTML)
        }
      }
    }
  }
}

const insertImage = () => {
  const url = prompt(t('editor.prompt_image'))
  if (url) {
    const alt = prompt(t('editor.prompt_alt'), '')
    const img = document.createElement('img')
    img.src = url
    img.alt = alt || ''
    img.style.maxWidth = '100%'
    img.style.height = 'auto'
    
    const selection = window.getSelection()
    if (selection && selection.rangeCount > 0) {
      const range = selection.getRangeAt(0)
      range.insertNode(img)
      
      if (editableDiv.value) {
        emit('update:modelValue', editableDiv.value.innerHTML)
      }
    }
  }
}

const insertVideo = () => {
  const url = prompt(t('editor.prompt_video'))
  if (!url) return
  
  let embedCode = ''
  
  // YouTube
  if (url.includes('youtube.com') || url.includes('youtu.be')) {
    const videoId = url.includes('youtu.be') 
      ? url.split('youtu.be/')[1]?.split('?')[0]
      : url.split('v=')[1]?.split('&')[0]
    
    if (videoId) {
      embedCode = `<div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;">
        <iframe src="https://www.youtube.com/embed/${videoId}" 
          style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;" 
          frameborder="0" 
          allowfullscreen>
        </iframe>
      </div>`
    }
  }
  // Vimeo
  else if (url.includes('vimeo.com')) {
    const videoId = url.split('vimeo.com/')[1]?.split('?')[0]
    if (videoId) {
      embedCode = `<div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;">
        <iframe src="https://player.vimeo.com/video/${videoId}" 
          style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;" 
          frameborder="0" 
          allowfullscreen>
        </iframe>
      </div>`
    }
  }
  // Direct video
  else {
    embedCode = `<video controls style="max-width: 100%; height: auto;">
      <source src="${url}" type="video/mp4">
      Your browser does not support the video tag.
    </video>`
  }
  
  if (embedCode && editableDiv.value) {
    const selection = window.getSelection()
    if (selection && selection.rangeCount > 0) {
      const range = selection.getRangeAt(0)
      const tempDiv = document.createElement('div')
      tempDiv.innerHTML = embedCode
      range.insertNode(tempDiv.firstChild!)
      emit('update:modelValue', editableDiv.value.innerHTML)
    }
  }
}

const insertEmbed = () => {
  const code = prompt(t('editor.prompt_embed'))
  if (code && editableDiv.value) {
    const selection = window.getSelection()
    if (selection && selection.rangeCount > 0) {
      const range = selection.getRangeAt(0)
      const tempDiv = document.createElement('div')
      tempDiv.innerHTML = code
      range.insertNode(tempDiv.firstChild!)
      emit('update:modelValue', editableDiv.value.innerHTML)
    }
  }
}

const insertTable = () => {
  const rows = prompt(t('editor.prompt_rows'), '3')
  const cols = prompt(t('editor.prompt_cols'), '3')
  
  if (rows && cols) {
    const rowCount = parseInt(rows)
    const colCount = parseInt(cols)
    
    let tableHTML = '<table border="1" style="border-collapse: collapse; width: 100%; margin: 1rem 0;">'
    
    for (let i = 0; i < rowCount; i++) {
      tableHTML += '<tr>'
      for (let j = 0; j < colCount; j++) {
        const tag = i === 0 ? 'th' : 'td'
        tableHTML += `<${tag} style="border: 1px solid #ddd; padding: 8px;">${i === 0 ? 'Header' : 'Cell'}</${tag}>`
      }
      tableHTML += '</tr>'
    }
    
    tableHTML += '</table>'
    
    if (editableDiv.value) {
      const selection = window.getSelection()
      if (selection && selection.rangeCount > 0) {
        const range = selection.getRangeAt(0)
        const tempDiv = document.createElement('div')
        tempDiv.innerHTML = tableHTML
        range.insertNode(tempDiv.firstChild!)
        emit('update:modelValue', editableDiv.value.innerHTML)
      }
    }
  }
}

const insertHR = () => {
  if (editableDiv.value) {
    const selection = window.getSelection()
    if (selection && selection.rangeCount > 0) {
      const range = selection.getRangeAt(0)
      const hr = document.createElement('hr')
      range.insertNode(hr)
      emit('update:modelValue', editableDiv.value.innerHTML)
    }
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
  outline: 2px solid var(--accent);
  outline-offset: -2px;
}

/* Toolbar button styling */
.toolbar-btn {
  @apply px-1 text-xs font-semibold text-slate-700 rounded-control hover:bg-slate-200 transition-colors flex items-center justify-center min-w-10 h-10;
}

.toolbar-btn:active {
  @apply bg-gray-200;
}

.toolbar-btn svg {
  @apply text-gray-700;
}
</style>


