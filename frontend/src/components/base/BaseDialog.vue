<template>
  <Dialog :open="modelValue" :initial-focus="initialFocus" class="fixed inset-0 z-50" @close="onClose">
    <div class="fixed inset-0 bg-slate-900/50" aria-hidden="true" />
    <div class="fixed inset-0 flex items-center justify-center p-4">
      <DialogPanel
        class="flex max-h-[90vh] w-full flex-col overflow-hidden rounded-container bg-white shadow-overlay"
        :class="sizes[size]"
      >
        <div class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-200 px-6 py-4">
          <div class="min-w-0">
            <DialogTitle as="h2" class="text-base font-semibold text-slate-900">{{ title }}</DialogTitle>
            <DialogDescription v-if="subtitle" class="mt-1 text-sm text-slate-600">{{ subtitle }}</DialogDescription>
          </div>
          <button type="button" class="btn-icon -me-2 -mt-1" :aria-label="$t('common.close')" @click="close">
            <XMarkIcon class="h-5 w-5" aria-hidden="true" />
          </button>
        </div>
        <div ref="body" class="min-h-0 flex-1 overflow-y-auto p-4 md:p-6">
          <slot />
        </div>
        <div v-if="$slots.footer" class="form-footer shrink-0 border-t border-slate-200 px-6 py-4">
          <slot name="footer" />
        </div>
      </DialogPanel>
    </div>
  </Dialog>
</template>

<script setup lang="ts">
import { Dialog, DialogDescription, DialogPanel, DialogTitle } from '@headlessui/vue'
import { XMarkIcon } from '@heroicons/vue/24/outline'
import { nextTick, ref, watch } from 'vue'

const props = withDefaults(
  defineProps<{
    modelValue: boolean
    title: string
    subtitle?: string
    size?: 'sm' | 'md' | 'lg'
    persistent?: boolean
  }>(),
  { size: 'md', persistent: false },
)

const emit = defineEmits<{ 'update:modelValue': [value: boolean]; close: [] }>()

const body = ref<HTMLElement | null>(null)
const initialFocus = ref<HTMLElement | null>(null)

watch(
  () => props.modelValue,
  async (open) => {
    if (!open) return
    await nextTick()
    const field = body.value?.querySelector<HTMLElement>('input:not([type="hidden"]):not(:disabled), select:not(:disabled), textarea:not(:disabled)')
    initialFocus.value = field || null
    field?.focus()
  },
  { immediate: true },
)

const sizes = { sm: 'max-w-lg', md: 'max-w-2xl', lg: 'max-w-4xl' }

const close = () => {
  emit('update:modelValue', false)
  emit('close')
}

const onClose = () => {
  if (!props.persistent) close()
}
</script>
