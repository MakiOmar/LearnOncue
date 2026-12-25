<template>
  <div class="flex flex-col items-center justify-center py-12 px-4 text-center">
    <div class="mb-4 text-secondary-400">
      <slot name="icon">
        <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V7a2 2 0 00-2-2h-3.5M4 13V7a2 2 0 012-2h3.5m7 0V4m-7 1V4m7 1l-3.5 3.5M9.5 5L13 8.5M4 13h16" />
        </svg>
      </slot>
    </div>
    <p class="text-secondary-900 font-medium">{{ title }}</p>
    <p v-if="description" class="mt-1 text-sm text-secondary-500">{{ description }}</p>
    <div v-if="$slots.action" class="mt-4">
      <slot name="action" />
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  title: string
  description?: string
}>()
</script>
