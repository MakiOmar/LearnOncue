<template>
  <span class="chip" :class="tones[status] || 'chip-neutral'">{{ tones[status] ? $t(`common.${status}`) : status }}</span>
</template>

<script setup lang="ts">
defineProps<{ status: string }>()
const tones: Record<string, string> = { published: 'chip-success', draft: 'chip-warning', archived: 'chip-neutral' }
</script>
