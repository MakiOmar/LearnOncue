<template>
  <section :id="id" class="card scroll-mt-24" :aria-labelledby="`${id}-title`">
    <div class="mb-4">
      <h2 :id="`${id}-title`" class="text-lg font-semibold text-slate-900">{{ title }}</h2>
      <p v-if="description" class="mt-1 text-sm text-slate-600">{{ description }}</p>
    </div>
    <div class="space-y-4">
      <slot />
    </div>
  </section>
</template>

<script setup lang="ts">
defineProps<{
  id?: string
  title: string
  description?: string
}>()
</script>
