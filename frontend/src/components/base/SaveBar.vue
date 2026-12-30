<template>
  <div class="sticky bottom-0 z-30 mt-6 flex flex-wrap items-center justify-between gap-3 rounded-t-container [@media(max-height:30rem)]:static [@media(max-height:30rem)]:rounded-b-container border border-slate-200 bg-white px-4 py-3 shadow-overlay">
    <p class="text-sm" :class="dirty ? 'text-amber-800' : 'text-slate-600'" aria-live="polite">
      {{ dirty ? message || $t('common.unsaved_changes') : $t('common.all_saved') }}
    </p>
    <div class="flex flex-wrap items-center gap-2 max-sm:w-full max-sm:[&>*]:flex-1">
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{ dirty: boolean; message?: string }>()
</script>
