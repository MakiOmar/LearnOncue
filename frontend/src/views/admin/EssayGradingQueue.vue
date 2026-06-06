<template>
  <div class="p-6">
    <h1 class="text-2xl font-bold mb-6">{{ $t('quizzes.essay_grading_queue') }}</h1>
    <div v-if="loading" class="text-gray-500">{{ $t('common.loading') }}</div>
    <div v-else-if="!queue.length" class="text-gray-500">{{ $t('quizzes.no_essays_pending') }}</div>
    <div v-else class="space-y-4">
      <div v-for="item in queue" :key="item.id" class="border rounded-lg p-4">
        <div class="flex justify-between mb-2">
          <div>
            <p class="font-medium">{{ item.user?.name }}</p>
            <p class="text-sm text-gray-500">{{ item.quiz?.title }}</p>
          </div>
          <span class="text-sm text-amber-600">{{ $t('quizzes.pending_review') }}</span>
        </div>
        <div v-for="q in pendingQuestions(item)" :key="q.id" class="mt-3 border-t pt-3">
          <p class="font-medium mb-1">{{ q.question }}</p>
          <p class="text-sm text-gray-600 mb-2">{{ answerText(item, q.id) }}</p>
          <div class="flex gap-2 items-end">
            <input v-model.number="grades[`${item.id}-${q.id}`]" type="number" min="0" :max="q.points" class="w-24 border rounded px-2 py-1" />
            <span class="text-sm text-gray-500">/ {{ q.points }}</span>
            <button class="btn-primary text-sm px-3 py-1" @click="submitGrade(item, q)">{{ $t('quizzes.submit_grade') }}</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { quizzesAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'

const { t } = useI18n()
const { showToast } = useToast()
const loading = ref(true)
const queue = ref<any[]>([])
const grades = ref<Record<string, number>>({})

const loadQueue = async () => {
  loading.value = true
  try {
    // Load from first quiz with pending - simplified: admin picks quiz via query ?quiz_id=
    const quizId = new URLSearchParams(window.location.search).get('quiz_id')
    if (quizId) {
      const res = await quizzesAPI.getGradeQueue(Number(quizId))
      queue.value = res.data?.data || []
    }
  } finally {
    loading.value = false
  }
}

const pendingQuestions = (attempt: any) => {
  const results = attempt.results || {}
  return (attempt.quiz?.questions || []).filter((q: any) => q.type === 'essay' && (results[q.id]?.needs_review))
}

const answerText = (attempt: any, questionId: number) => attempt.answers?.[questionId] || '—'

const submitGrade = async (attempt: any, question: any) => {
  const key = `${attempt.id}-${question.id}`
  const points = grades.value[key] ?? 0
  await quizzesAPI.gradeEssay(attempt.id, {
    question_id: question.id,
    points_earned: points,
  })
  showToast(t('quizzes.grade_saved'), 'success')
  await loadQueue()
}

onMounted(loadQueue)
</script>
