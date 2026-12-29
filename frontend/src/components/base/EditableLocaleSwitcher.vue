<template>
  <div
    role="group"
    class="inline-flex flex-wrap gap-1 rounded-control border border-slate-200 bg-slate-50 p-1"
    :aria-label="ariaLabel"
  >
    <button
      v-for="language in languages"
      :key="language.code"
      type="button"
      class="min-h-9 rounded-control px-3 text-sm font-medium transition-colors"
      :class="
        modelValue === language.code
          ? 'bg-white text-primary-800 shadow-sm ring-1 ring-slate-200'
          : 'text-slate-600 hover:text-slate-900'
      "
      :aria-pressed="modelValue === language.code"
      @click="$emit('update:modelValue', language.code)"
    >
      <span v-if="language.flag" class="me-1.5" aria-hidden="true">{{ language.flag }}</span>
      {{ language.native_name || language.name || language.code }}
    </button>
  </div>
</template>

<script setup lang="ts">
import type { SiteLanguage } from '@/composables/useSiteLanguages'

defineProps<{
  modelValue: string
  languages: SiteLanguage[]
  ariaLabel: string
}>()

defineEmits<{
  'update:modelValue': [code: string]
}>()
</script>