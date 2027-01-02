<template>
  <div class="container mx-auto px-4 py-8 max-w-3xl">
    <div v-if="loading" class="text-center py-12 text-gray-500">{{ $t('common.loading') }}</div>

    <div v-else-if="error" class="text-center py-12">
      <p class="text-gray-600 mb-4">{{ error }}</p>
      <NuxtLink v-if="redirectPath" :to="redirectPath" class="btn-secondary inline-block">
        {{ $t('courses.back_to_lesson') }}
      </NuxtLink>
    </div>

    <div v-else-if="!quiz" class="text-center py-12">
      <p class="text-gray-600">{{ $t('courses.quiz_not_found') }}</p>
    </div>

    <!-- Instructions -->
    <div v-else-if="!started && !submitted" class="bg-white rounded-xl shadow-sm border p-8">
      <h1 class="text-2xl font-bold text-gray-900 mb-2">{{ quiz.title }}</h1>
      <p v-if="quiz.description" class="text-gray-600 mb-6">{{ quiz.description }}</p>
      <div class="grid grid-cols-3 gap-4 mb-8 text-center">
        <div><p class="text-xl font-bold text-primary-600">{{ questionCount }}</p><p class="text-sm text-gray-500">{{ $t('courses.quiz_questions') }}</p></div>
        <div><p class="text-xl font-bold text-green-600">{{ quiz.time_limit_minutes || 0 }}</p><p class="text-sm text-gray-500">{{ $t('courses.minutes') }}</p></div>
        <div><p class="text-xl font-bold text-blue-600">{{ quiz.passing_score }}%</p><p class="text-sm text-gray-500">{{ $t('courses.quiz_passing') }}</p></div>
      </div>
      <p v-if="typeof quiz.remaining_attempts === 'number'" class="mb-4 text-center text-sm font-medium text-gray-700">
        {{ $t('courses.quiz_remaining_attempts') }}: {{ quiz.remaining_attempts }}
      </p>
      <p v-if="notice" role="alert" class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">{{ notice }}</p>
      <button class="btn-primary w-full py-3" :disabled="starting" @click="begin">
        {{ starting ? $t('courses.quiz_starting') : $t('courses.quiz_start') }}
      </button>
    </div>

    <!-- Taking quiz -->
    <div v-else-if="started && !submitted && currentQuestion" class="bg-white rounded-xl shadow-sm border p-6">
      <div class="flex justify-between items-center mb-4">
        <span class="text-sm text-gray-500">{{ $t('courses.quiz_question') }} {{ currentIndex + 1 }} / {{ questions.length }}</span>
        <span v-if="quiz.time_limit_minutes > 0" class="font-mono text-primary-600">{{ formatTime(timeRemaining) }}</span>
      </div>
      <h2 class="text-lg font-semibold mb-4">{{ currentQuestion.question }}</h2>
      <QuizQuestionRenderer :question="currentQuestion" v-model="answers[currentQuestion.id]" />
      <p v-if="notice" role="alert" class="mt-6 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ notice }}</p>
      <div class="flex justify-between mt-8 pt-4 border-t">
        <button class="btn-secondary" :disabled="currentIndex === 0" @click="currentIndex--">{{ $t('courses.quiz_previous') }}</button>
        <button v-if="currentIndex < questions.length - 1" class="btn-primary" @click="currentIndex++">{{ $t('courses.quiz_next') }}</button>
        <button v-else class="btn-primary" :disabled="submitting" @click="finish">{{ $t('courses.quiz_submit') }}</button>
      </div>
    </div>

    <!-- Results summary -->
    <div v-else-if="submitted && result" class="bg-white rounded-xl shadow-sm border p-8 text-center">
      <h2 class="text-2xl font-bold mb-2">{{ result.score_data?.passed ? $t('courses.quiz_passed') : $t('courses.quiz_failed') }}</h2>
      <p class="text-4xl font-bold text-primary-600 mb-4">{{ result.score_data?.percentage ?? 0 }}%</p>
      <NuxtLink v-if="quiz.allow_review !== false" :to="resultsLink" class="btn-primary inline-block mr-2">{{ $t('courses.quiz_view_results') }}</NuxtLink>
      <NuxtLink v-if="redirectPath" :to="redirectPath" class="btn-secondary inline-block">{{ $t('courses.back_to_lesson') }}</NuxtLink>
    </div>
  </div>
</template>

<script setup lang="ts">
const route = useRoute()
const { localePath } = useLocalizedRoute()

definePageMeta({ layout: 'default' })

const quizRouteId = computed(() => Number(route.params.id))
const redirectPath = computed(() => (route.query.redirect as string) || '')
const resultsLink = computed(() => `${localePath(`/quizzes/${quizRouteId.value}/results`)}${redirectPath.value ? `?redirect=${encodeURIComponent(redirectPath.value)}` : ''}`)

const {
  quiz, questions, answers, loading, error, submitting, timeRemaining,
  loadQuiz, startAttempt, submitAttempt, formatTime,
} = useQuiz(quizRouteId, () => finish())
const { t } = useLocale()
const notice = ref('')

const started = ref(false)
const starting = ref(false)
const submitted = ref(false)
const result = ref<any>(null)
const currentIndex = ref(0)
const currentQuestion = computed(() => questions.value[currentIndex.value] || null)

const questionCount = computed(() => {
  if (questions.value.length > 0) return questions.value.length
  if (quiz.value?.questions?.length) return quiz.value.questions.length
  if (quiz.value?.questions_count != null) return quiz.value.questions_count
  return '—'
})

onMounted(async () => {
  const { init, token } = useAuth()
  await init()
  if (!token.value) {
    await navigateTo(`${localePath('/login')}?redirect=${encodeURIComponent(route.fullPath)}`)
    return
  }
  await loadQuiz()
  const attempts = await useQuizApi().getAttempts(quizRouteId.value).catch(() => null)
  const rows = attempts?.data?.data || attempts?.data || []
  if (Array.isArray(rows) && rows.some((attempt: any) => attempt.status === 'in_progress')) {
    await begin()
  }
})

const begin = async () => {
  starting.value = true
  notice.value = ''
  try {
    await startAttempt()
    started.value = true
  } catch (err: any) {
    const message = err.response?.data?.message || err.message || t('courses.quiz_start_failed')
    if (err.response?.status === 409) {
      notice.value = message
      await loadQuiz()
    } else error.value = message
  } finally {
    starting.value = false
  }
}

const finish = async () => {
  if (submitting.value) return
  notice.value = ''
  try {
    result.value = await submitAttempt()
    submitted.value = true
  } catch (err: any) {
    const message = err.response?.data?.message || err.message || t('courses.quiz_submit_failed')
    if (err.response?.status === 408) error.value = message
    else notice.value = message
  }
}
</script>
