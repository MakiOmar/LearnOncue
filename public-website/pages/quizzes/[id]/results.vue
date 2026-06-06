<template>
  <div class="container mx-auto px-4 py-8 max-w-3xl">
    <div v-if="loading" class="text-center py-12 text-gray-500">{{ $t('common.loading') }}</div>
    <div v-else-if="!quiz" class="text-center py-12 text-gray-600">{{ $t('courses.quiz_not_found') }}</div>
    <div v-else>
      <h1 class="text-2xl font-bold mb-2">{{ quiz.title }}</h1>
      <p class="text-gray-600 mb-6">{{ $t('courses.quiz_detailed_results') }}</p>
      <div class="grid grid-cols-2 gap-4 mb-8">
        <div class="rounded-lg border p-4 text-center">
          <p class="text-3xl font-bold text-primary-600">{{ summary.score }}%</p>
          <p class="text-sm text-gray-500">{{ $t('courses.quiz_score') }}</p>
        </div>
        <div class="rounded-lg border p-4 text-center">
          <p class="text-3xl font-bold text-green-600">{{ summary.correct }}/{{ summary.total }}</p>
          <p class="text-sm text-gray-500">{{ $t('courses.quiz_correct') }}</p>
        </div>
      </div>
      <div class="space-y-4">
        <div v-for="(item, idx) in items" :key="idx" class="border rounded-lg p-4" :class="item.is_correct ? 'border-green-200 bg-green-50' : 'border-red-200 bg-red-50'">
          <p class="font-medium mb-1">{{ idx + 1 }}. {{ item.question }}</p>
          <p class="text-sm text-gray-600">{{ $t('courses.quiz_points') }}: {{ item.points_earned }}/{{ item.points_possible }}</p>
        </div>
      </div>
      <div class="mt-8 flex gap-3">
        <NuxtLink :to="`/quizzes/${quizRouteId}`" class="btn-primary">{{ $t('courses.quiz_retake') }}</NuxtLink>
        <NuxtLink v-if="redirectPath" :to="redirectPath" class="btn-secondary">{{ $t('courses.back_to_lesson') }}</NuxtLink>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: 'default' })

const route = useRoute()
const quizRouteId = computed(() => Number(route.params.id))
const redirectPath = computed(() => (route.query.redirect as string) || '')
const { getResults } = useQuizApi()

const loading = ref(true)
const quiz = ref<any>(null)
const summary = ref({ score: 0, correct: 0, total: 0 })
const items = ref<any[]>([])

onMounted(async () => {
  const { init, token } = useAuth()
  await init()
  if (!token.value) {
    await navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
    return
  }
  try {
    const res = await getResults(quizRouteId.value)
    const data = res.data?.data || res.data
    quiz.value = data.quiz
    summary.value = {
      score: data.result?.score ?? data.attempt?.percentage ?? 0,
      correct: data.result?.correct_answers ?? data.attempt?.correct_answers ?? 0,
      total: data.result?.total_questions ?? data.attempt?.total_questions ?? 0,
    }
    items.value = (data.detailed_results || []).map((item: any) => ({
      question: item.question?.question,
      is_correct: item.is_correct ?? item.result?.is_correct,
      points_earned: item.points_earned ?? item.result?.points_earned ?? 0,
      points_possible: item.result?.max_points ?? item.question?.points ?? 0,
    }))
  } finally {
    loading.value = false
  }
})
</script>
