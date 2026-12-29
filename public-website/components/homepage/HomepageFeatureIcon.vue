<template>
  <svg class="w-9 h-9" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
    <path v-if="variant === 'chart'" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" stroke-linecap="round" stroke-linejoin="round" />
    <path
      v-else-if="variant === 'document'"
      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
      stroke-linecap="round"
      stroke-linejoin="round"
    />
    <path
      v-else-if="variant === 'clipboard'"
      d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"
      stroke-linecap="round"
      stroke-linejoin="round"
    />
    <template v-else>
      <path d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" stroke-linecap="round" stroke-linejoin="round" />
      <path d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round" />
    </template>
  </svg>
</template>

<script setup lang="ts">
const props = defineProps<{ name?: string | null }>()
const variant = computed(() => {
  const n = (props.name || '').toLowerCase()
  if (n.includes('chart') || n.includes('progress')) return 'chart'
  if (n.includes('doc') || n.includes('file')) return 'document'
  if (n.includes('quiz') || n.includes('exam') || n.includes('clipboard')) return 'clipboard'
  return 'play'
})
</script>