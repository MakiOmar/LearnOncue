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

    <!-- Quiz Instructions -->
    <div v-else-if="!quizStarted" class="max-w-4xl mx-auto">
      <div class="card">
        <div class="text-center mb-8">
          <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
          </div>
          <h1 class="text-3xl font-bold text-gray-900 mb-4">{{ quiz.title }}</h1>
          <p class="text-lg text-gray-600">{{ quiz.description }}</p>
        </div>

        <!-- Quiz Info -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
          <div class="text-center">
            <div class="text-2xl font-bold text-primary-600">{{ quiz.questions_count || 0 }}</div>
            <div class="text-sm text-gray-600">{{ $t('quizzes.questions') }}</div>
          </div>
          <div class="text-center">
            <div class="text-2xl font-bold text-green-600">{{ quiz.time_limit || 0 }}</div>
            <div class="text-sm text-gray-600">{{ $t('quizzes.minutes') }}</div>
          </div>
          <div class="text-center">
            <div class="text-2xl font-bold text-blue-600">{{ quiz.max_attempts || 0 }}</div>
            <div class="text-sm text-gray-600">{{ $t('quizzes.max_attempts') }}</div>
          </div>
        </div>

        <!-- Instructions -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-8">
          <h3 class="text-lg font-semibold text-blue-900 mb-4">{{ $t('quizzes.instructions') }}</h3>
          <ul class="space-y-2 text-blue-800">
            <li class="flex items-start">
              <svg class="w-5 h-5 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
              </svg>
              {{ $t('quizzes.instruction_1') }}
            </li>
            <li class="flex items-start">
              <svg class="w-5 h-5 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
              </svg>
              {{ $t('quizzes.instruction_2') }}
            </li>
            <li class="flex items-start">
              <svg class="w-5 h-5 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
              </svg>
              {{ $t('quizzes.instruction_3') }}
            </li>
            <li class="flex items-start">
              <svg class="w-5 h-5 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
              </svg>
              {{ $t('quizzes.instruction_4') }}
            </li>
          </ul>
        </div>

        <!-- Previous Attempts -->
        <div v-if="previousAttempts.length > 0" class="mb-8">
          <h3 class="text-lg font-semibold text-gray-900 mb-4">{{ $t('quizzes.previous_attempts') }}</h3>
          <div class="space-y-3">
            <div
              v-for="attempt in previousAttempts"
              :key="attempt.id"
              class="border border-gray-200 rounded-lg p-4"
            >
              <div class="flex items-center justify-between">
                <div>
                  <p class="font-medium text-gray-900">{{ $t('quizzes.attempt') }} #{{ attempt.attempt_number }}</p>
                  <p class="text-sm text-gray-600">{{ formatDate(attempt.completed_at) }}</p>
                </div>
                <div class="text-right">
                  <p class="text-lg font-bold" :class="attempt.score >= 70 ? 'text-green-600' : 'text-red-600'">
                    {{ attempt.score }}%
                  </p>
                  <p class="text-sm text-gray-600">{{ attempt.time_taken }} {{ $t('quizzes.minutes') }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Start Quiz Button -->
        <div class="text-center">
          <button
            @click="startQuiz"
            :disabled="startingQuiz"
            class="btn-primary text-lg px-8 py-3"
          >
            <svg v-if="startingQuiz" class="animate-spin w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ startingQuiz ? $t('quizzes.starting') : $t('quizzes.start_quiz') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Quiz Questions -->
    <div v-else-if="quizStarted && !quizSubmitted" class="max-w-4xl mx-auto">
      <!-- Quiz Header -->
      <div class="card mb-6">
        <div class="flex items-center justify-between">
          <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ quiz.title }}</h1>
            <p class="text-gray-600">{{ $t('quizzes.question') }} {{ currentQuestionIndex + 1 }} {{ $t('quizzes.of') }} {{ questions.length }}</p>
          </div>
          <div class="text-right">
            <div class="text-2xl font-bold text-primary-600" :class="{ 'text-red-600': timeRemaining < 300 }">
              {{ formatTime(timeRemaining) }}
            </div>
            <div class="text-sm text-gray-600">{{ $t('quizzes.time_remaining') }}</div>
          </div>
        </div>
        
        <!-- Progress Bar -->
        <div class="mt-4">
          <div class="w-full bg-gray-200 rounded-full h-2">
            <div
              class="bg-primary-600 h-2 rounded-full transition-all duration-300"
              :style="{ width: `${((currentQuestionIndex + 1) / questions.length) * 100}%` }"
            ></div>
          </div>
        </div>
      </div>

      <!-- Current Question -->
      <div v-if="currentQuestion" class="card">
        <div class="mb-6">
          <h2 class="text-xl font-semibold text-gray-900 mb-4">
            {{ currentQuestion.question }}
          </h2>
          
          <!-- Question Type: Multiple Choice -->
          <div v-if="currentQuestion.type === 'multiple_choice'" class="space-y-3">
            <div
              v-for="option in currentQuestion.options"
              :key="option.id"
              class="flex items-center p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50 transition-colors"
              :class="{ 'border-primary-500 bg-primary-50': answers[currentQuestion.id] === option.id }"
              @click="selectAnswer(currentQuestion.id, option.id)"
            >
              <input
                type="radio"
                :id="`option-${option.id}`"
                :name="`question-${currentQuestion.id}`"
                :value="option.id"
                v-model="answers[currentQuestion.id]"
                class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300"
              />
              <label :for="`option-${option.id}`" class="ml-3 text-gray-900 cursor-pointer">
                {{ option.option_text }}
              </label>
            </div>
          </div>

          <!-- Question Type: True/False -->
          <div v-else-if="currentQuestion.type === 'true_false'" class="space-y-3">
            <div
              class="flex items-center p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50 transition-colors"
              :class="{ 'border-primary-500 bg-primary-50': answers[currentQuestion.id] === 'true' }"
              @click="selectAnswer(currentQuestion.id, 'true')"
            >
              <input
                type="radio"
                :id="`true-${currentQuestion.id}`"
                :name="`question-${currentQuestion.id}`"
                value="true"
                v-model="answers[currentQuestion.id]"
                class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300"
              />
              <label :for="`true-${currentQuestion.id}`" class="ml-3 text-gray-900 cursor-pointer">
                {{ $t('quizzes.true') }}
              </label>
            </div>
            <div
              class="flex items-center p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50 transition-colors"
              :class="{ 'border-primary-500 bg-primary-50': answers[currentQuestion.id] === 'false' }"
              @click="selectAnswer(currentQuestion.id, 'false')"
            >
              <input
                type="radio"
                :id="`false-${currentQuestion.id}`"
                :name="`question-${currentQuestion.id}`"
                value="false"
                v-model="answers[currentQuestion.id]"
                class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300"
              />
              <label :for="`false-${currentQuestion.id}`" class="ml-3 text-gray-900 cursor-pointer">
                {{ $t('quizzes.false') }}
              </label>
            </div>
          </div>

          <!-- Question Type: Fill in the Blank -->
          <div v-else-if="currentQuestion.type === 'fill_blank'" class="space-y-3">
            <input
              type="text"
              v-model="answers[currentQuestion.id]"
              :placeholder="$t('quizzes.enter_answer')"
              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
            />
          </div>

          <!-- Question Type: Essay -->
          <div v-else-if="currentQuestion.type === 'essay'" class="space-y-3">
            <textarea
              v-model="answers[currentQuestion.id]"
              :placeholder="$t('quizzes.enter_essay')"
              rows="6"
              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
            ></textarea>
          </div>
        </div>

        <!-- Navigation Buttons -->
        <div class="flex items-center justify-between pt-6 border-t border-gray-200">
          <button
            @click="previousQuestion"
            :disabled="currentQuestionIndex === 0"
            class="btn-secondary"
            :class="{ 'opacity-50 cursor-not-allowed': currentQuestionIndex === 0 }"
          >
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
            {{ $t('quizzes.previous') }}
          </button>
          
          <div class="flex items-center space-x-2">
            <button
              v-for="(question, index) in questions"
              :key="question.id"
              @click="goToQuestion(index)"
              class="w-8 h-8 rounded-full text-sm font-medium transition-colors"
              :class="{
                'bg-primary-600 text-white': index === currentQuestionIndex,
                'bg-green-100 text-green-800': answers[question.id] && index !== currentQuestionIndex,
                'bg-gray-200 text-gray-600': !answers[question.id] && index !== currentQuestionIndex
              }"
            >
              {{ index + 1 }}
            </button>
          </div>
          
          <button
            v-if="currentQuestionIndex < questions.length - 1"
            @click="nextQuestion"
            class="btn-primary"
          >
            {{ $t('quizzes.next') }}
            <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
            </svg>
          </button>
          <button
            v-else
            @click="submitQuiz"
            :disabled="submittingQuiz"
            class="btn-primary"
          >
            <svg v-if="submittingQuiz" class="animate-spin w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ submittingQuiz ? $t('quizzes.submitting') : $t('quizzes.submit_quiz') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Quiz Results -->
    <div v-else-if="quizSubmitted" class="max-w-4xl mx-auto">
      <div class="card text-center">
        <div class="mb-8">
          <div class="w-20 h-20 mx-auto mb-4 rounded-full flex items-center justify-center" :class="quizResult.score >= 70 ? 'bg-green-100' : 'bg-red-100'">
            <svg class="w-10 h-10" :class="quizResult.score >= 70 ? 'text-green-600' : 'text-red-600'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path v-if="quizResult.score >= 70" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
              <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
          </div>
          <h1 class="text-3xl font-bold text-gray-900 mb-2">{{ $t('quizzes.quiz_completed') }}</h1>
          <p class="text-lg text-gray-600">{{ quiz.title }}</p>
        </div>

        <!-- Results Summary -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
          <div class="text-center">
            <div class="text-3xl font-bold" :class="quizResult.score >= 70 ? 'text-green-600' : 'text-red-600'">
              {{ quizResult.score }}%
            </div>
            <div class="text-sm text-gray-600">{{ $t('quizzes.score') }}</div>
          </div>
          <div class="text-center">
            <div class="text-3xl font-bold text-primary-600">
              {{ quizResult.correct_answers }}/{{ quizResult.total_questions }}
            </div>
            <div class="text-sm text-gray-600">{{ $t('quizzes.correct_answers') }}</div>
          </div>
          <div class="text-center">
            <div class="text-3xl font-bold text-blue-600">
              {{ formatTime(quizResult.time_taken) }}
            </div>
            <div class="text-sm text-gray-600">{{ $t('quizzes.time_taken') }}</div>
          </div>
        </div>

        <!-- Pass/Fail Status -->
        <div class="mb-8">
          <div 
            class="inline-flex items-center px-6 py-3 rounded-full text-lg font-medium"
            :class="quizResult.score >= 70 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
          >
            <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path v-if="quizResult.score >= 70" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
              <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
            {{ quizResult.score >= 70 ? $t('quizzes.passed') : $t('quizzes.failed') }}
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
          <button @click="goBack" class="btn-secondary">
            {{ $t('quizzes.back_to_course') }}
          </button>
          <button @click="viewDetailedResults" class="btn-primary">
            {{ $t('quizzes.view_detailed_results') }}
          </button>
          <button 
            v-if="canRetake"
            @click="retakeQuiz"
            class="btn-outline"
          >
            {{ $t('quizzes.retake_quiz') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { quizzesAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'

const route = useRoute()
const router = useRouter()
const { showToast } = useToast()

// Reactive data
const quiz = ref<any>(null)
const questions = ref<any[]>([])
const previousAttempts = ref<any[]>([])
const loading = ref(false)
const startingQuiz = ref(false)
const submittingQuiz = ref(false)
const quizStarted = ref(false)
const quizSubmitted = ref(false)
const currentQuestionIndex = ref(0)
const answers = ref<Record<number, any>>({})
const timeRemaining = ref(0)
const quizResult = ref<any>(null)
const timer = ref<any>(null)

// Computed
const currentQuestion = computed(() => {
  return questions.value[currentQuestionIndex.value] || null
})

const canRetake = computed(() => {
  if (!quiz.value || !quizResult.value) return false
  return quizResult.value.attempt_number < (quiz.value.max_attempts || 1)
})

// Methods
const loadQuiz = async () => {
  loading.value = true
  try {
    const quizId = route.params.id
    const response = await quizzesAPI.getById(quizId)
    quiz.value = response.data?.data || response.data
    
    if (quiz.value) {
      await loadQuestions()
      await loadPreviousAttempts()
    }
  } catch (error: any) {
    console.error('Error loading quiz:', error)
    showToast('Error loading quiz: ' + (error.response?.data?.message || error.message), 'error')
    quiz.value = null
  } finally {
    loading.value = false
  }
}

const loadQuestions = async () => {
  if (!quiz.value?.id) return
  
  try {
    const response = await quizzesAPI.getQuestions(quiz.value.id)
    questions.value = response.data?.data?.data || response.data?.data || []
  } catch (error: any) {
    console.error('Error loading questions:', error)
    showToast('Error loading questions', 'error')
    questions.value = []
  }
}

const loadPreviousAttempts = async () => {
  if (!quiz.value?.id) return
  
  try {
    const response = await quizzesAPI.getAttempts(quiz.value.id)
    previousAttempts.value = response.data?.data?.data || response.data?.data || []
  } catch (error: any) {
    console.error('Error loading previous attempts:', error)
    previousAttempts.value = []
  }
}

const startQuiz = async () => {
  startingQuiz.value = true
  try {
    await quizzesAPI.start(quiz.value.id)
    quizStarted.value = true
    timeRemaining.value = (quiz.value.time_limit || 0) * 60
    startTimer()
  } catch (error: any) {
    console.error('Error starting quiz:', error)
    showToast('Error starting quiz', 'error')
  } finally {
    startingQuiz.value = false
  }
}

const startTimer = () => {
  timer.value = setInterval(() => {
    timeRemaining.value--
    if (timeRemaining.value <= 0) {
      submitQuiz()
    }
  }, 1000)
}

const stopTimer = () => {
  if (timer.value) {
    clearInterval(timer.value)
    timer.value = null
  }
}

const selectAnswer = (questionId: number, answer: any) => {
  answers.value[questionId] = answer
}

const nextQuestion = () => {
  if (currentQuestionIndex.value < questions.value.length - 1) {
    currentQuestionIndex.value++
  }
}

const previousQuestion = () => {
  if (currentQuestionIndex.value > 0) {
    currentQuestionIndex.value--
  }
}

const goToQuestion = (index: number) => {
  currentQuestionIndex.value = index
}

const submitQuiz = async () => {
  submittingQuiz.value = true
  stopTimer()
  
  try {
    const timeTaken = (quiz.value.time_limit || 0) * 60 - timeRemaining.value
    const response = await quizzesAPI.submit(quiz.value.id, {
      answers: answers.value,
      time_taken: timeTaken
    })
    
    quizResult.value = response.data?.data || response.data
    quizSubmitted.value = true
    showToast('Quiz submitted successfully!', 'success')
  } catch (error: any) {
    console.error('Error submitting quiz:', error)
    showToast('Error submitting quiz', 'error')
  } finally {
    submittingQuiz.value = false
  }
}

const retakeQuiz = () => {
  quizStarted.value = false
  quizSubmitted.value = false
  currentQuestionIndex.value = 0
  answers.value = {}
  quizResult.value = null
  timeRemaining.value = (quiz.value.time_limit || 0) * 60
}

const viewDetailedResults = () => {
  router.push(`/student/quiz-results/${quiz.value.id}`)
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

const formatDate = (dateString: string) => {
  if (!dateString) return 'N/A'
  return new Date(dateString).toLocaleDateString()
}

// Lifecycle
onMounted(() => {
  loadQuiz()
})

onUnmounted(() => {
  stopTimer()
})
</script>
