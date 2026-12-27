<template>
  <label class="flex items-start gap-3 min-h-10 cursor-pointer">
    <input
      :id="id"
      :checked="modelValue"
      type="checkbox"
      class="form-checkbox mt-0.5 shrink-0"
      @change="onChange"
    />
    <span>
      <span class="block text-sm font-medium text-slate-900">{{ label }}</span>
      <span v-if="help" class="block mt-0.5 text-xs text-slate-600">{{ help }}</span>
    </span>
  </label>
</template>

<script setup lang="ts">
defineProps<{
  id?: string
  modelValue: boolean
  label: string
  help?: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const onChange = (event: Event) => {
  emit('update:modelValue', (event.target as HTMLInputElement).checked)
}
</script>
