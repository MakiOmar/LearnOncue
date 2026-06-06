import { ref, computed } from 'vue'
import { quizzesAPI } from '@/services/api'

export function useQuiz(quizId: number | (() => number)) {
  const quiz = ref<any>(null)
  const questions = ref<any[]>([])
  const attempt = ref<any>(null)
  const answers = ref<Record<number, any>>({})
  const loading = ref(false)
  const starting = ref(false)
  const submitting = ref(false)
  const previousAttempts = ref<any[]>([])
  const timeRemaining = ref(0)
  let timer: ReturnType<typeof setInterval> | null = null

  const resolvedId = () => (typeof quizId === 'function' ? quizId() : quizId)

  const totalPoints = computed(() =>
    questions.value.reduce((sum, q) => sum + (Number(q.points) || 0), 0)
  )

  const loadQuiz = async () => {
    loading.value = true
    try {
      const response = await quizzesAPI.getById(resolvedId())
      quiz.value = response.data?.data || response.data
    } finally {
      loading.value = false
    }
  }

  const loadQuestions = async () => {
    const response = await quizzesAPI.getTakeQuestions(resolvedId())
    questions.value = response.data?.data || []
  }

  const loadAttempts = async () => {
    const response = await quizzesAPI.getAttempts(resolvedId())
    previousAttempts.value = response.data?.data || []
  }

  const startAttempt = async () => {
    starting.value = true
    try {
      const response = await quizzesAPI.start(resolvedId())
      attempt.value = response.data?.data || response.data
      const limit = quiz.value?.time_limit_minutes || 0
      timeRemaining.value = limit > 0 ? limit * 60 : 0
      if (timeRemaining.value > 0) {
        startTimer(() => submitAttempt())
      }
      await loadQuestions()
      return attempt.value
    } finally {
      starting.value = false
    }
  }

  const startTimer = (onExpire: () => void) => {
    stopTimer()
    timer = setInterval(() => {
      if (timeRemaining.value <= 0) {
        stopTimer()
        onExpire()
        return
      }
      timeRemaining.value--
    }, 1000)
  }

  const stopTimer = () => {
    if (timer) {
      clearInterval(timer)
      timer = null
    }
  }

  const autosave = async () => {
    if (!attempt.value?.id) return
    await quizzesAPI.autosave(resolvedId(), attempt.value.id, { answers: answers.value })
  }

  const submitAttempt = async () => {
    if (!attempt.value?.id) return null
    submitting.value = true
    stopTimer()
    try {
      const limit = quiz.value?.time_limit_minutes || 0
      const timeTaken = limit > 0 ? limit * 60 - timeRemaining.value : 0
      const response = await quizzesAPI.submit(resolvedId(), {
        attempt_id: attempt.value.id,
        answers: answers.value,
        time_taken_seconds: timeTaken,
      })
      return response.data?.data || response.data
    } finally {
      submitting.value = false
    }
  }

  const loadResults = async (attemptId?: number) => {
    const response = await quizzesAPI.getResults(resolvedId(), attemptId)
    return response.data?.data || response.data
  }

  const setAnswer = (questionId: number, value: any) => {
    answers.value[questionId] = value
  }

  const formatTime = (seconds: number) => {
    const m = Math.floor(seconds / 60)
    const s = seconds % 60
    return `${m}:${s.toString().padStart(2, '0')}`
  }

  return {
    quiz,
    questions,
    attempt,
    answers,
    loading,
    starting,
    submitting,
    previousAttempts,
    timeRemaining,
    totalPoints,
    loadQuiz,
    loadQuestions,
    loadAttempts,
    startAttempt,
    stopTimer,
    autosave,
    submitAttempt,
    loadResults,
    setAnswer,
    formatTime,
  }
}
