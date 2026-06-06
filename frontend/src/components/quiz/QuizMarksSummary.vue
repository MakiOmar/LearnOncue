<template>
  <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 flex items-center justify-between">
    <div>
      <span class="text-sm text-gray-600">{{ label }}</span>
      <p class="text-lg font-semibold text-gray-900">{{ questionCount }} {{ questionsLabel }}</p>
    </div>
    <div class="text-right">
      <span class="text-sm text-gray-600">{{ marksLabel }}</span>
      <p class="text-lg font-semibold text-primary-600">{{ totalPoints }}</p>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  questionCount: number
  totalPoints: number
  label?: string
  questionsLabel?: string
  marksLabel?: string
}>()
</script>
