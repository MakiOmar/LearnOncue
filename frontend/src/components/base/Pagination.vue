<template>
  <nav :aria-label="$t('ui.pagination')" class="flex flex-wrap items-center justify-between gap-3">
    <span class="text-sm text-slate-600">{{ $t('ui.page_of', { page, pages: lastPage }) }}</span>
    <div class="flex flex-wrap items-center gap-2">
      <select
        v-if="perPage"
        class="form-select !w-auto"
        :value="perPage"
        :aria-label="$t('ui.per_page')"
        @change="$emit('update:perPage', Number(($event.target as HTMLSelectElement).value))"
      >
        <option v-for="size in [10, 15, 20, 30, 50, 100]" :key="size" :value="size">{{ size }}</option>
      </select>
      <button type="button" class="btn-secondary" :disabled="page <= 1" @click="$emit('update:page', page - 1)">{{ $t('ui.previous') }}</button>
      <button type="button" class="btn-secondary" :disabled="page >= lastPage" @click="$emit('update:page', page + 1)">{{ $t('ui.next') }}</button>
    </div>
  </nav>
</template>

<script setup lang="ts">
defineProps<{ page: number; lastPage: number; perPage?: number }>()
defineEmits<{ 'update:page': [page: number]; 'update:perPage': [size: number] }>()
</script>
