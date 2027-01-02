<template>
  <div>
    <!-- Loading State -->
    <div v-if="loading" class="text-center py-8">
      <div class="flex items-center justify-center">
        <svg class="animate-spin h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        {{ $t('common.loading') }}
      </div>
    </div>

    <!-- Quiz Not Found -->
    <div v-else-if="!quiz" class="text-center py-8">
      <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
      </svg>
      <h3 class="text-lg font-medium text-gray-900 mb-2">{{ $t('quizzes.quiz_not_found') }}</h3>
      <p class="text-gray-500 mb-4">{{ $t('quizzes.quiz_not_found_description') }}</p>
      <button @click="goBack" class="btn-primary">
        {{ $t('quizzes.go_back') }}
      </button>
    </div>

    <!-- Quiz Results -->
    <div v-else>
      <!-- Header -->
      <div class="mb-8">
        <div class="flex items-center justify-between mb-4">
          <button @click="goBack" class="text-primary-600 hover:text-primary-800 flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
            {{ $t('quizzes.back_to_course') }}
          </button>
          <div class="flex items-center space-x-2">
            <button @click="downloadResults" class="btn-secondary text-sm">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
              </svg>
              {{ $t('quizzes.download_results') }}
            </button>
          </div>
        </div>

        <div class="text-center">
          <h1 class="text-3xl font-bold text-gray-900 mb-4">{{ quiz.title }}</h1>
          <p class="text-lg text-gray-600">{{ $t('quizzes.detailed_results') }}</p>
        </div>
      </div>

      <!-- Results Summary -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="card text-center">
          <div class="text-3xl font-bold text-primary-600 mb-2">{{ quizResult.score }}%</div>
          <div class="text-sm text-gray-600">{{ $t('quizzes.overall_score') }}</div>
        </div>
        <div class="card text-center">
          <div class="text-3xl font-bold text-green-600 mb-2">{{ quizResult.correct_answers }}/{{ quizResult.total_questions }}</div>
          <div class="text-sm text-gray-600">{{ $t('quizzes.correct_answers') }}</div>
        </div>
        <div class="card text-center">
          <div class="text-3xl font-bold text-blue-600 mb-2">{{ formatTime(quizResult.time_taken) }}</div>
          <div class="text-sm text-gray-600">{{ $t('quizzes.time_taken') }}</div>
        </div>
        <div class="card text-center">
          <div class="text-3xl font-bold text-purple-600 mb-2">{{ quizResult.attempt_number }}</div>
          <div class="text-sm text-gray-600">{{ $t('quizzes.attempt') }}</div>
        </div>
      </div>

      <!-- Pass/Fail Status -->
      <div class="card mb-8">
        <div class="text-center">
          <div class="w-16 h-16 mx-auto mb-4 rounded-full flex items-center justify-center" :class="passedResult ? 'bg-green-100' : 'bg-red-100'">
            <svg class="w-8 h-8" :class="passedResult ? 'text-green-600' : 'text-red-600'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path v-if="passedResult" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
              <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
          </div>
          <h2 class="text-2xl font-bold text-gray-900 mb-2">
            {{ passedResult ? $t('quizzes.passed') : $t('quizzes.failed') }}
          </h2>
          <p class="text-gray-600">
            {{ passedResult ? $t('quizzes.congratulations') : $t('quizzes.better_luck_next_time') }}
          </p>
        </div>
      </div>

      <!-- Question-by-Question Results -->
      <div class="card">
        <h3 class="text-xl font-bold text-gray-900 mb-6">{{ $t('quizzes.question_by_question_results') }}</h3>
        
        <div class="space-y-6">
          <div
            v-for="(question, index) in questions"
            :key="question.id"
            class="border border-gray-200 rounded-lg p-6"
            :class="{ 'border-green-200 bg-green-50': question.is_correct, 'border-red-200 bg-red-50': !question.is_correct }"
          >
            <div class="flex items-start justify-between mb-4">
              <div class="flex-1">
                <div class="flex items-center mb-2">
                  <span class="text-sm font-medium text-gray-600 mr-2">{{ $t('quizzes.question') }} {{ index + 1 }}:</span>
                  <span 
                    class="px-2 py-1 rounded-full text-xs font-medium"
                    :class="question.is_correct ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                  >
                    {{ question.is_correct ? $t('quizzes.correct') : $t('quizzes.incorrect') }}
                  </span>
                </div>
                <h4 class="text-lg font-semibold text-gray-900 mb-3">{{ question.question }}</h4>
              </div>
              <div class="text-right">
                <div class="text-sm text-gray-600">{{ $t('quizzes.points') }}: {{ question.points_earned }}/{{ question.points_possible }}</div>
              </div>
            </div>

            <!-- Multiple Choice Question -->
            <div v-if="question.type === 'multiple_choice'" class="space-y-3">
              <div
                v-for="option in question.options"
                :key="option.id"
                class="flex items-center p-3 rounded-lg border"
                :class="{
                  'border-green-500 bg-green-100': option.is_correct,
                  'border-red-500 bg-red-100': !option.is_correct && option.id === question.user_answer,
                  'border-gray-200 bg-gray-50': !option.is_correct && option.id !== question.user_answer
                }"
              >
                <div class="flex items-center">
                  <div 
                    class="w-4 h-4 rounded-full mr-3 flex items-center justify-center"
                    :class="{
                      'bg-green-500 text-white': option.is_correct,
                      'bg-red-500 text-white': !option.is_correct && option.id === question.user_answer,
                      'bg-gray-300': !option.is_correct && option.id !== question.user_answer
                    }"
                  >
                    <svg v-if="option.is_correct" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <svg v-else-if="!option.is_correct && option.id === question.user_answer" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                  </div>
                  <span 
                    class="font-medium"
                    :class="{
                      'text-green-800': option.is_correct,
                      'text-red-800': !option.is_correct && option.id === question.user_answer,
                      'text-gray-700': !option.is_correct && option.id !== question.user_answer
                    }"
                  >
                    {{ option.option_text }}
                  </span>
                </div>
                <div class="ml-auto">
                  <span 
                    class="text-xs px-2 py-1 rounded-full"
                    :class="{
                      'bg-green-200 text-green-800': option.is_correct,
                      'bg-red-200 text-red-800': !option.is_correct && option.id === question.user_answer,
                      'bg-gray-200 text-gray-600': !option.is_correct && option.id !== question.user_answer
                    }"
                  >
                    {{ option.is_correct ? $t('quizzes.correct_answer') : (option.id === question.user_answer ? $t('quizzes.your_answer') : '') }}
                  </span>
                </div>
              </div>
            </div>

            <!-- True/False Question -->
            <div v-else-if="question.type === 'true_false'" class="space-y-3">
              <div class="grid grid-cols-2 gap-4">
                <div 
                  class="p-3 rounded-lg border text-center"
                  :class="{
                    'border-green-500 bg-green-100': question.correct_answer === 'true',
                    'border-gray-200 bg-gray-50': question.correct_answer !== 'true'
                  }"
                >
                  <div class="font-medium" :class="question.correct_answer === 'true' ? 'text-green-800' : 'text-gray-700'">
                    {{ $t('quizzes.true') }}
                  </div>
                  <div class="text-xs mt-1" :class="question.correct_answer === 'true' ? 'text-green-600' : 'text-gray-500'">
                    {{ question.correct_answer === 'true' ? $t('quizzes.correct_answer') : '' }}
                  </div>
                </div>
                <div 
                  class="p-3 rounded-lg border text-center"
                  :class="{
                    'border-green-500 bg-green-100': question.correct_answer === 'false',
                    'border-gray-200 bg-gray-50': question.correct_answer !== 'false'
                  }"
                >
                  <div class="font-medium" :class="question.correct_answer === 'false' ? 'text-green-800' : 'text-gray-700'">
                    {{ $t('quizzes.false') }}
                  </div>
                  <div class="text-xs mt-1" :class="question.correct_answer === 'false' ? 'text-green-600' : 'text-gray-500'">
                    {{ question.correct_answer === 'false' ? $t('quizzes.correct_answer') : '' }}
                  </div>
                </div>
              </div>
              <div class="mt-3">
                <p class="text-sm text-gray-600">
                  <span class="font-medium">{{ $t('quizzes.your_answer') }}:</span> 
                  <span class="capitalize">{{ question.user_answer }}</span>
                </p>
              </div>
            </div>

            <!-- Fill in the Blank Question -->
            <div v-else-if="question.type === 'fill_blank'" class="space-y-3">
              <div class="p-3 bg-gray-50 rounded-lg">
                <p class="text-sm text-gray-600 mb-2">{{ $t('quizzes.correct_answer') }}:</p>
                <p class="font-medium text-green-800">{{ question.correct_answer }}</p>
              </div>
              <div class="p-3 bg-gray-50 rounded-lg">
                <p class="text-sm text-gray-600 mb-2">{{ $t('quizzes.your_answer') }}:</p>
                <p class="font-medium" :class="question.is_correct ? 'text-green-800' : 'text-red-800'">
                  {{ question.user_answer || $t('quizzes.no_answer') }}
                </p>
              </div>
            </div>

            <!-- Essay Question -->
            <div v-else-if="question.type === 'essay'" class="space-y-3">
              <div class="p-3 bg-gray-50 rounded-lg">
                <p class="text-sm text-gray-600 mb-2">{{ $t('quizzes.your_answer') }}:</p>
                <p class="text-gray-800">{{ question.user_answer || $t('quizzes.no_answer') }}</p>
              </div>
              <div v-if="question.feedback" class="p-3 bg-blue-50 rounded-lg">
                <p class="text-sm text-blue-600 mb-2">{{ $t('quizzes.instructor_feedback') }}:</p>
                <p class="text-blue-800">{{ question.feedback }}</p>
              </div>
            </div>

            <!-- Explanation -->
            <div v-if="question.explanation" class="mt-4 p-3 bg-blue-50 rounded-lg">
              <p class="text-sm text-blue-600 mb-2">{{ $t('quizzes.explanation') }}:</p>
              <p class="text-blue-800">{{ question.explanation }}</p>
            </div>
          </div>
        </div>
      </div>

      <p v-if="typeof remainingAttempts === 'number'" class="mt-8 text-center text-sm text-gray-600">
        {{ $t('quizzes.remaining_attempts') }}: {{ remainingAttempts }}
      </p>

      <!-- Action Buttons -->
      <div class="flex flex-col sm:flex-row gap-4 justify-center mt-8">
        <button @click="goBack" class="btn-secondary">
          {{ $t('quizzes.back_to_course') }}
        </button>
        <button 
          v-if="canRetake"
          @click="retakeQuiz"
          class="btn-primary"
        >
          {{ $t('quizzes.retake_quiz') }}
        </button>
        <button @click="downloadResults" class="btn-outline">
          {{ $t('quizzes.download_results') }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { quizzesAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useI18n } from 'vue-i18n'

const route = useRoute()
const router = useRouter()
const { showToast } = useToast()
const { t } = useI18n()

// Reactive data
const quiz = ref<any>(null)
const questions = ref<any[]>([])
const quizResult = ref<any>(null)
const loading = ref(false)

// Computed
// null means unlimited; undefined means the count is unknown.
const remainingAttempts = ref<number | null | undefined>()

const canRetake = computed(() => {
  if (!quiz.value || !quizResult.value) return false
  return remainingAttempts.value === null || (remainingAttempts.value ?? 0) > 0
})

const passedResult = computed(() => {
  if (!quiz.value || !quizResult.value) return false
  return (quizResult.value.score ?? 0) >= (quiz.value.passing_score ?? 60)
})

// Methods
const loadQuizResults = async () => {
  loading.value = true
  try {
    const quizId = Number(route.params.id)
    const response = await quizzesAPI.getResults(quizId)
    const resultsData = response.data?.data || response.data
    
    quiz.value = resultsData.quiz
    const attempt = resultsData.attempt
    quizResult.value = resultsData.result || {
      score: attempt?.percentage ?? 0,
      correct_answers: attempt?.correct_answers ?? 0,
      total_questions: attempt?.total_questions ?? 0,
      time_taken: attempt?.time_taken_seconds ?? 0,
      attempt_number: attempt?.attempt_number ?? 1,
      passed: (attempt?.percentage ?? 0) >= (resultsData.quiz?.passing_score ?? 60),
    }

    questions.value = (resultsData.detailed_results || []).map((item: any) => ({
      id: item.question?.id,
      question: item.question?.question,
      type: item.question?.type,
      is_correct: item.is_correct ?? item.result?.is_correct,
      points_earned: item.points_earned ?? item.result?.points_earned ?? 0,
      points_possible: item.result?.max_points ?? item.question?.points ?? 0,
      user_answer: item.user_answer,
      explanation: item.explanation,
    }))

    try {
      const quizResponse = await quizzesAPI.getById(quizId)
      const quizData = quizResponse.data?.data || quizResponse.data
      remainingAttempts.value = quizData?.remaining_attempts
      if (!quiz.value && attempt?.quiz_id) quiz.value = quizData
    } catch (error) {
      if (!quiz.value) throw error
      console.error('Error loading remaining attempts:', error)
    }
  } catch (error: any) {
    console.error('Error loading quiz results:', error)
    showToast(t('student_app.error_loading_quiz_results', { message: error.response?.data?.message || error.message }), 'error')
    quiz.value = null
  } finally {
    loading.value = false
  }
}

const retakeQuiz = () => {
  router.push(`/student/quizzes/${quiz.value.id}`)
}

const downloadResults = () => {
  // Create a simple text report
  const report = generateTextReport()
  const blob = new Blob([report], { type: 'text/plain' })
  const url = window.URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = `quiz-results-${quiz.value.title}-${new Date().toISOString().split('T')[0]}.txt`
  document.body.appendChild(a)
  a.click()
  document.body.removeChild(a)
  window.URL.revokeObjectURL(url)
  showToast(t('student_app.results_downloaded'), 'success')
}

const generateTextReport = () => {
  let report = `${t('student_app.report_title')}\n`
  report += `========================\n\n`
  report += `${t('student_app.report_quiz', { title: quiz.value.title })}\n`
  report += `${t('student_app.report_score', { score: quizResult.value.score })}\n`
  report += `${t('student_app.report_correct', { correct: quizResult.value.correct_answers, total: quizResult.value.total_questions })}\n`
  report += `${t('student_app.report_time', { time: formatTime(quizResult.value.time_taken) })}\n`
  report += `${t('student_app.report_attempt', { attempt: quizResult.value.attempt_number })}\n`
  report += `${t('student_app.report_date', { date: new Date().toLocaleDateString() })}\n\n`
  
  report += `${t('student_app.report_questions')}\n`
  report += `============================\n\n`
  
  questions.value.forEach((question, index) => {
    report += `${t('student_app.report_question', { index: index + 1, question: question.question })}\n`
    report += `${t('student_app.report_status', { status: question.is_correct ? t('quizzes.correct') : t('quizzes.incorrect') })}\n`
    report += `${t('student_app.report_points', { earned: question.points_earned, possible: question.points_possible })}\n`
    
    if (question.type === 'multiple_choice') {
      report += `${t('student_app.report_your_answer', { answer: question.user_answer })}\n`
      report += `${t('student_app.report_correct_answer', { answer: question.correct_answer })}\n`
    } else if (question.type === 'true_false') {
      report += `${t('student_app.report_your_answer', { answer: question.user_answer })}\n`
      report += `${t('student_app.report_correct_answer', { answer: question.correct_answer })}\n`
    } else if (question.type === 'fill_blank') {
      report += `${t('student_app.report_your_answer', { answer: question.user_answer || t('quizzes.no_answer') })}\n`
      report += `${t('student_app.report_correct_answer', { answer: question.correct_answer })}\n`
    } else if (question.type === 'essay') {
      report += `${t('student_app.report_your_answer', { answer: question.user_answer || t('quizzes.no_answer') })}\n`
      if (question.feedback) {
        report += `${t('student_app.report_feedback', { feedback: question.feedback })}\n`
      }
    }
    
    if (question.explanation) {
      report += `${t('student_app.report_explanation', { explanation: question.explanation })}\n`
    }
    
    report += `\n`
  })
  
  return report
}

const goBack = () => {
  if (quiz.value?.course_id) {
    router.push(`/student/courses/${quiz.value.course_id}`)
  } else {
    router.push('/student/courses')
  }
}

const formatTime = (seconds: number) => {
  const minutes = Math.floor(seconds / 60)
  const remainingSeconds = seconds % 60
  return `${minutes}:${remainingSeconds.toString().padStart(2, '0')}`
}

// Lifecycle
onMounted(() => {
  loadQuizResults()
})
</script>
