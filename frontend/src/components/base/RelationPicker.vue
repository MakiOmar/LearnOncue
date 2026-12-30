<template>
  <fieldset class="min-w-0">
    <legend class="form-label">{{ label }}</legend>
    <p v-if="hint" class="form-help mb-2 !mt-0">{{ hint }}</p>
    <p v-if="!options.length" class="rounded-control border border-dashed border-slate-300 p-3 text-sm text-slate-600">
      {{ emptyText || $t('ui.no_options') }}
    </p>
    <ul v-else class="max-h-56 divide-y divide-slate-100 overflow-y-auto rounded-control border border-slate-200">
      <li v-for="option in options" :key="option.value" class="flex flex-wrap items-center justify-between gap-2 px-3">
        <CheckboxField
          :model-value="modelValue.includes(option.value)"
          :label="option.label"
          :name="name"
          @update:model-value="toggle(option.value, $event)"
        />
        <CheckboxField
          v-if="modelValue.includes(option.value)"
          :model-value="required.includes(option.value)"
          :label="$t('ui.mark_required')"
          @update:model-value="toggleRequired(option.value, $event)"
        />
      </li>
    </ul>
    <p v-if="error" class="form-error">{{ error }}</p>
  </fieldset>
</template>

<script setup lang="ts">
import CheckboxField from './CheckboxField.vue'

const props = defineProps<{
  modelValue: number[]
  required: number[]
  label: string
  name: string
  options: { value: number; label: string }[]
  hint?: string
  emptyText?: string
  error?: string
}>()
const emit = defineEmits<{ 'update:modelValue': [value: number[]]; 'update:required': [value: number[]] }>()

const toggleRequired = (id: number, on: boolean) =>
  emit('update:required', on ? [...props.required, id] : props.required.filter((value) => value !== id))

const toggle = (id: number, on: boolean) => {
  emit('update:modelValue', on ? [...props.modelValue, id] : props.modelValue.filter((value) => value !== id))
  if (!on && props.required.includes(id)) toggleRequired(id, false)
}
</script>
