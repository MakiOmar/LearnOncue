<template>
  <div>
    <label :for="id" class="block text-sm font-medium text-slate-700 mb-2">
      {{ label }}
      <span v-if="required" class="text-red-500" aria-hidden="true">*</span>
    </label>
    <slot />
    <p v-if="help" class="mt-1 text-xs text-slate-500">{{ help }}</p>
    <p v-if="error" class="mt-1 text-xs text-red-600" role="alert">{{ error }}</p>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  id?: string
  label: string
  help?: string
  error?: string
  required?: boolean
}>()
</script>
