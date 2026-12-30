<template>
  <div v-if="entries.length" ref="root" role="alert" class="rounded-control border border-red-200 bg-red-50 p-3 text-sm text-red-800">
    <p class="font-semibold">{{ $t('validation.summary', { count: entries.length }) }}</p>
    <ul class="mt-1 list-inside list-disc space-y-0.5">
      <li v-for="[field, message] in entries" :key="field">
        <button type="button" class="text-start underline" @click="focusField(field)">
          <template v-if="labels[field]">{{ labels[field] }}: </template>{{ message }}
        </button>
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'

const props = defineProps<{ errors: Record<string, string> }>()
const entries = computed(() => Object.entries(props.errors).filter(([, message]) => message))
const root = ref<HTMLElement | null>(null)
const labels = ref<Record<string, string>>({})

const find = (field: string) =>
  (root.value?.closest('form, [role="dialog"]') || document).querySelector<HTMLInputElement>(`[name="${CSS.escape(field)}"]`)

watch(
  entries,
  (list) => {
    labels.value = Object.fromEntries(
      list.map(([field]) => [field, find(field)?.labels?.[0]?.textContent?.replace('*', '').trim() || '']),
    )
  },
  { immediate: true, flush: 'post' },
)

const focusField = (field: string) => find(field)?.focus()
</script>
