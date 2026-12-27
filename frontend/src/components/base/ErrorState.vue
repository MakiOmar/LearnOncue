<template>
  <div role="alert" class="flex flex-col items-center justify-center px-4 py-12 text-center">
    <ExclamationTriangleIcon class="mb-3 h-10 w-10 text-red-600" aria-hidden="true" />
    <p class="text-base font-semibold text-slate-900">{{ message || $t('ui.load_error') }}</p>
    <button type="button" class="btn-secondary mt-4" @click="$emit('retry')">{{ $t('common.retry') }}</button>
  </div>
</template>

<script setup lang="ts">
import { ExclamationTriangleIcon } from '@heroicons/vue/24/outline'

defineProps<{ message?: string }>()
defineEmits<{ retry: [] }>()
</script>
