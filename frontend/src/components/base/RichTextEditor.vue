<template>
  <div
    class="rich-text"
    :style="{
      '--rt-min': `${minHeight}px`,
      '--rt-normal': `'${$t('editor.paragraph')}'`,
      '--rt-h1': `'${$t('editor.h1')}'`,
      '--rt-h2': `'${$t('editor.h2')}'`,
      '--rt-h3': `'${$t('editor.h3')}'`,
    }"
  >
    <span v-if="label" :id="labelId" class="form-label">{{ label }}</span>
    <div class="rounded-control border border-slate-300 bg-white">
      <QuillEditor
        :content="modelValue || ''"
        content-type="html"
        theme="snow"
        :toolbar="toolbar"
        @update:content="onUpdate"
        @ready="onReady"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { useId, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { QuillEditor } from '@vueup/vue-quill'
import '@vueup/vue-quill/dist/vue-quill.snow.css'

const props = withDefaults(defineProps<{ modelValue?: string | null; label?: string; minHeight?: number }>(), { minHeight: 240 })
const emit = defineEmits<{ 'update:modelValue': [value: string] }>()
const { t, locale } = useI18n()
const labelId = useId()

const toolbar = [
  [{ header: [1, 2, 3, false] }, 'blockquote', 'code-block'],
  ['bold', 'italic', 'underline', 'strike', { color: [] }, { background: [] }],
  [{ list: 'ordered' }, { list: 'bullet' }, { align: [] }, { direction: 'rtl' }],
  ['link', 'image', 'video', 'clean'],
]

const labels: [string, string][] = [
  ['.ql-header .ql-picker-label', 'block'],
  ['.ql-blockquote', 'quote'],
  ['.ql-code-block', 'code'],
  ['.ql-bold', 'bold'],
  ['.ql-italic', 'italic'],
  ['.ql-underline', 'underline'],
  ['.ql-strike', 'strike'],
  ['.ql-color .ql-picker-label', 'color'],
  ['.ql-background .ql-picker-label', 'background'],
  ['.ql-list[value="ordered"]', 'numbered'],
  ['.ql-list[value="bullet"]', 'bullets'],
  ['.ql-align .ql-picker-label', 'align'],
  ['.ql-direction', 'direction'],
  ['.ql-link', 'link'],
  ['.ql-image', 'image'],
  ['.ql-video', 'video'],
  ['.ql-clean', 'clear'],
]

let quill: any
const labelControls = () => {
  if (!quill) return
  const bar: HTMLElement = quill.getModule('toolbar').container
  bar.setAttribute('role', 'toolbar')
  bar.setAttribute('aria-label', t('editor.toolbar'))
  for (const [selector, key] of labels) {
    const control = bar.querySelector(selector)
    const text = t(`editor.${key}`)
    control?.setAttribute('aria-label', text)
    control?.setAttribute('title', text)
  }
  quill.root.setAttribute('role', 'textbox')
  quill.root.setAttribute('aria-multiline', 'true')
  if (props.label) quill.root.setAttribute('aria-labelledby', labelId)
}

const onReady = (instance: any) => {
  quill = instance
  labelControls()
}
watch(locale, labelControls)

const onUpdate = (value: string) => {
  const next = value === '<p><br></p>' ? '' : value
  if (next !== (props.modelValue || '')) emit('update:modelValue', next)
}
</script>

<style>
.rich-text .ql-toolbar.ql-snow {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 0;
  border: 0;
  border-bottom: 1px solid var(--border);
  background: #f8fafc;
  padding: 4px 8px;
  font-family: inherit;
}
.rich-text .ql-snow .ql-formats {
  display: inline-flex;
  flex-wrap: wrap;
  align-items: center;
  margin: 0;
  padding-inline-end: 8px;
  margin-inline-end: 8px;
  border-inline-end: 1px solid var(--border);
}
.rich-text .ql-snow .ql-formats:last-child {
  border-inline-end: 0;
}
.rich-text .ql-snow.ql-toolbar button,
.rich-text .ql-snow.ql-toolbar .ql-picker-label {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 40px;
  height: 40px;
  padding: 10px;
  float: none;
}
.rich-text .ql-toolbar.ql-snow .ql-picker.ql-expanded .ql-picker-label {
  border-color: transparent;
}
.rich-text .ql-snow .ql-picker:not(.ql-color-picker):not(.ql-icon-picker) {
  width: 128px;
}
.rich-text .ql-snow .ql-picker.ql-header .ql-picker-label {
  justify-content: flex-start;
  width: 100%;
}
.rich-text .ql-snow .ql-picker-label::before {
  line-height: 20px;
}
.rich-text .ql-snow .ql-picker.ql-header .ql-picker-label::before,
.rich-text .ql-snow .ql-picker.ql-header .ql-picker-item::before { content: var(--rt-normal); }
.rich-text .ql-snow .ql-picker.ql-header .ql-picker-label[data-value='1']::before,
.rich-text .ql-snow .ql-picker.ql-header .ql-picker-item[data-value='1']::before { content: var(--rt-h1); }
.rich-text .ql-snow .ql-picker.ql-header .ql-picker-label[data-value='2']::before,
.rich-text .ql-snow .ql-picker.ql-header .ql-picker-item[data-value='2']::before { content: var(--rt-h2); }
.rich-text .ql-snow .ql-picker.ql-header .ql-picker-label[data-value='3']::before,
.rich-text .ql-snow .ql-picker.ql-header .ql-picker-item[data-value='3']::before { content: var(--rt-h3); }
.rich-text .ql-container.ql-snow {
  border: 0;
  font-family: inherit;
  font-size: 14px;
}
.rich-text .ql-editor {
  min-height: var(--rt-min);
  text-align: start;
}
.rich-text .ql-snow .ql-picker:not(.ql-color-picker):not(.ql-icon-picker) svg {
  top: 50%;
  margin-top: -9px;
  right: auto;
  left: auto;
  inset-inline-end: 6px;
}
.rich-text .ql-snow .ql-picker.ql-header .ql-picker-label {
  padding-inline-end: 28px;
}
[dir='rtl'] .rich-text .ql-align .ql-picker-label:not([data-value]) svg,
[dir='rtl'] .rich-text .ql-align .ql-picker-item:not([data-value]) svg,
[dir='rtl'] .rich-text .ql-list svg {
  transform: scaleX(-1);
}
</style>
