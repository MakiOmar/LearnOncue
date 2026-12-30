<template>
  <div class="card mb-6 !p-4">
    <div class="flex flex-wrap items-end gap-3">
      <div v-if="search !== undefined" class="w-full min-w-0 md:w-auto md:min-w-56 md:flex-1">
        <label :for="searchId" class="sr-only">{{ searchLabel || $t('common.search') }}</label>
        <div class="relative">
          <MagnifyingGlassIcon class="pointer-events-none absolute start-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
          <input
            :id="searchId"
            type="search"
            class="input-field !ps-10"
            :value="search"
            :placeholder="searchLabel || $t('common.search')"
            @input="$emit('update:search', ($event.target as HTMLInputElement).value)"
          />
          <span
            v-if="searching && search"
            class="pointer-events-none absolute end-3 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin rounded-full border-2 border-slate-300 border-t-primary-600"
            aria-hidden="true"
          />
        </div>
      </div>
      <slot />
      <button type="button" class="btn-secondary" :disabled="!active" @click="$emit('clear')">{{ $t('common.clear_filters') }}</button>
      <slot name="actions" />
    </div>
    <div v-if="chips.length || count !== undefined" class="mt-3 flex flex-wrap items-center gap-2">
      <span v-if="count !== undefined" class="text-sm text-slate-600" aria-live="polite">
        {{ count === null ? '—' : $t('ui.results', { count: formatNumber(count) }) }}
      </span>
      <button
        v-for="chip in chips"
        :key="chip.key"
        type="button"
        class="chip chip-neutral min-h-10 hover:bg-slate-200"
        :aria-label="$t('ui.remove_filter', { name: chip.label })"
        @click="$emit('remove', chip.key)"
      >
        {{ chip.label }}
        <XMarkIcon class="h-4 w-4" aria-hidden="true" />
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, useId } from 'vue'
import { MagnifyingGlassIcon, XMarkIcon } from '@heroicons/vue/24/outline'
import { formatNumber } from '@/utils/format'

const props = withDefaults(
  defineProps<{
    search?: string
    searchLabel?: string
    chips?: { key: string; label: string }[]
    count?: number | null
    searching?: boolean
  }>(),
  { chips: () => [] },
)
defineEmits<{ 'update:search': [value: string]; clear: []; remove: [key: string] }>()

const searchId = useId()
const active = computed(() => !!props.search || props.chips.length > 0)
</script>
