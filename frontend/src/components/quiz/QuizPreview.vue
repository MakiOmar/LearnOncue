<template>
  <div class="space-y-6">
    <div v-for="(question, index) in questions" :key="question.id || index" class="border border-gray-200 rounded-lg p-4">
      <p class="font-medium text-gray-900 mb-2">{{ index + 1 }}. {{ question.question }}</p>
      <QuizQuestionRenderer
        :question="question"
        :model-value="null"
        readonly
      />
    </div>
    <p v-if="!questions.length" class="text-center text-gray-500 py-8">{{ emptyText }}</p>
  </div>
</template>

<script setup lang="ts">
import QuizQuestionRenderer from './QuizQuestionRenderer.vue'

defineProps<{
  questions: any[]
  emptyText?: string
}>()
</script>
