<template>
  <section :id="id" class="bg-white p-5 sm:p-6 rounded-2xl shadow-sm border border-slate-100">
    <div class="mb-4">
      <h2 class="text-lg font-bold text-slate-900">{{ title }}</h2>
      <p v-if="description" class="mt-1 text-sm text-slate-500">{{ description }}</p>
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
