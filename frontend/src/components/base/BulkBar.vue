<template>
  <div class="flex flex-wrap items-center gap-2">
    <span class="text-sm font-semibold text-slate-900" aria-live="polite">{{ $t('ui.selected_count', { count: names.length, total }) }}</span>
    <span class="min-w-0 truncate text-sm text-slate-600">
      {{ names.slice(0, 3).join($i18n.locale === 'ar' ? '، ' : ', ') }}<template v-if="names.length > 3"> {{ $t('ui.and_more', { count: names.length - 3 }) }}</template>
    </span>
    <div class="ms-auto flex flex-wrap items-center gap-2">
      <slot />
      <button type="button" class="btn-ghost" @click="$emit('clear')">{{ $t('ui.clear_selection') }}</button>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{ names: string[]; total: number }>()
defineEmits<{ clear: [] }>()
</script>
