<template>
  <div class="min-w-0">
    <label :for="id" class="form-label">
      {{ label }}<span v-if="required" class="text-red-600" aria-hidden="true"> *</span>
    </label>
    <slot :id="id" :attrs="attrs" />
    <p v-if="hint && !error" :id="`${id}-hint`" class="form-help">{{ hint }}</p>
    <p v-if="error" :id="`${id}-error`" class="form-error">{{ error }}</p>
  </div>
</template>

<script setup lang="ts">
import { computed, useId } from 'vue'

const props = defineProps<{
  label: string
  name: string
  required?: boolean
  hint?: string
  error?: string
}>()

const id = `${props.name}-${useId()}`
const attrs = computed(() => ({
  id,
  name: props.name,
  required: props.required,
  'aria-invalid': props.error ? ('true' as const) : undefined,
  'aria-describedby': props.error ? `${id}-error` : props.hint ? `${id}-hint` : undefined,
}))
</script>
