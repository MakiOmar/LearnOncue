<template>
  <div class="min-w-[calc(50%-6px)] flex-1 md:min-w-40 md:flex-none">
    <label :for="id" class="form-label">{{ label }}</label>
    <select
      :id="id"
      class="form-select"
      :value="modelValue ?? ''"
      @change="$emit('update:modelValue', ($event.target as HTMLSelectElement).value)"
    >
      <option v-if="allLabel !== false" value="">{{ allLabel || $t('ui.all') }}</option>
      <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
    </select>
  </div>
</template>

<script setup lang="ts">
import { useId } from 'vue'

withDefaults(
  defineProps<{
    modelValue: string | number | null | undefined
    label: string
    options: { value: string | number; label: string }[]
    allLabel?: string | false
  }>(),
  { allLabel: '' },
)
defineEmits<{ 'update:modelValue': [value: string] }>()
const id = useId()
</script>
