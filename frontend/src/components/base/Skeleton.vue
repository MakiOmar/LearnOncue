<template>
  <span
    aria-hidden="true"
    class="skeleton block bg-slate-200 motion-safe:animate-pulse"
    :class="rounded"
    :style="{ width: w, height: h }"
  />
</template>

<script setup lang="ts">
withDefaults(defineProps<{ w?: string; h?: string; rounded?: string }>(), {
  w: '100%',
  h: '14px',
  rounded: 'rounded',
})
</script>
