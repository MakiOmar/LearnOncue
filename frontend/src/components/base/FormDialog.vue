<template>
  <BaseDialog :model-value="modelValue" :title="title" :subtitle="subtitle" :size="size" :persistent="saving" @update:model-value="$emit('update:modelValue', $event)">
    <form :id="formId" novalidate class="space-y-4" @submit.prevent="$emit('submit')" @input="onInput">
      <FormErrorSummary :errors="errors" />
      <slot />
    </form>
    <template #footer>
      <button type="button" class="btn-secondary" :disabled="saving" @click="$emit('update:modelValue', false)">{{ $t('common.cancel') }}</button>
      <button type="submit" :form="formId" class="btn-primary" :class="{ 'btn-loading': saving }" :disabled="saving">
        {{ submitLabel || $t('common.save') }}
      </button>
    </template>
  </BaseDialog>
</template>

<script setup lang="ts">
import { useId } from 'vue'
import BaseDialog from './BaseDialog.vue'
import FormErrorSummary from './FormErrorSummary.vue'

const props = withDefaults(
  defineProps<{
    modelValue: boolean
    title: string
    subtitle?: string
    size?: 'sm' | 'md' | 'lg'
    saving?: boolean
    submitLabel?: string
    errors?: Record<string, string>
  }>(),
  { size: 'md', errors: () => ({}) },
)
const emit = defineEmits<{ 'update:modelValue': [value: boolean]; submit: []; clear: [field: string] }>()
const formId = `form-${useId()}`

const onInput = (event: Event) => {
  const name = (event.target as HTMLInputElement).name
  if (name && props.errors[name]) emit('clear', name)
}
</script>
