<template>
  <div class="min-w-0">
    <label :for="id" class="form-label">
      {{ label }}<span v-if="required" class="text-red-600" aria-hidden="true"> *</span>
    </label>
    <slot />
    <p v-if="error" :id="`${id}-error`" class="form-error">{{ error }}</p>
    <p v-else-if="warning" :id="`${id}-warning`" class="mt-1 flex items-start gap-1 text-xs text-amber-800">
      <ExclamationTriangleIcon class="h-4 w-4 shrink-0" aria-hidden="true" />{{ warning }}
    </p>
    <p v-else-if="help" :id="`${id}-help`" class="form-help">{{ help }}</p>
  </div>
</template>

<script setup lang="ts">
import { ExclamationTriangleIcon } from '@heroicons/vue/24/outline'

defineProps<{
  id?: string
  label: string
  help?: string
  error?: string
  warning?: string
  required?: boolean
}>()
</script>
