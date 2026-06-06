export function useQuizApi() {
  const { $api } = useNuxtApp()

  const getQuiz = (id: number) => $api.get(`/quizzes/${id}`)
  const getTakeQuestions = (id: number) => $api.get(`/quizzes/${id}/take`)
  const start = (id: number) => $api.post(`/quizzes/${id}/start`)
  const submit = (id: number, data: any) => $api.post(`/quizzes/${id}/submit`, data)
  const getResults = (id: number, attemptId?: number) =>
    $api.get(`/quizzes/${id}/results`, { params: attemptId ? { attempt_id: attemptId } : {} })
  const getAttempts = (id: number) => $api.get(`/quizzes/${id}/attempts`)

  return { getQuiz, getTakeQuestions, start, submit, getResults, getAttempts }
}

export function useQuiz(quizId: Ref<number> | ComputedRef<number> | number) {
  const api = useQuizApi()
  const quiz = ref<any>(null)
  const questions = ref<any[]>([])
  const attempt = ref<any>(null)
  const answers = ref<Record<number, any>>({})
  const loading = ref(false)
  const submitting = ref(false)
  const timeRemaining = ref(0)
  let timer: ReturnType<typeof setInterval> | null = null

  const id = computed(() => (typeof quizId === 'number' ? quizId : quizId.value))

  const loadQuiz = async () => {
    loading.value = true
    try {
      const res = await api.getQuiz(id.value)
      quiz.value = res.data?.data || res.data
    } finally {
      loading.value = false
    }
  }

  const loadQuestions = async () => {
    const res = await api.getTakeQuestions(id.value)
    questions.value = res.data?.data || []
  }

  const startAttempt = async () => {
    const res = await api.start(id.value)
    attempt.value = res.data?.data || res.data
    const limit = quiz.value?.time_limit_minutes || 0
    timeRemaining.value = limit > 0 ? limit * 60 : 0
    if (timeRemaining.value > 0) {
      timer = setInterval(() => {
        if (timeRemaining.value <= 0) {
          clearInterval(timer!)
          submitAttempt()
        } else {
          timeRemaining.value--
        }
      }, 1000)
    }
    await loadQuestions()
  }

  const submitAttempt = async () => {
    if (!attempt.value?.id) return null
    submitting.value = true
    if (timer) clearInterval(timer)
    try {
      const limit = quiz.value?.time_limit_minutes || 0
      const res = await api.submit(id.value, {
        attempt_id: attempt.value.id,
        answers: answers.value,
        time_taken_seconds: limit > 0 ? limit * 60 - timeRemaining.value : 0,
      })
      return res.data?.data || res.data
    } finally {
      submitting.value = false
    }
  }

  const formatTime = (seconds: number) => {
    const m = Math.floor(seconds / 60)
    const s = seconds % 60
    return `${m}:${s.toString().padStart(2, '0')}`
  }

  onUnmounted(() => {
    if (timer) clearInterval(timer)
  })

  return {
    quiz,
    questions,
    attempt,
    answers,
    loading,
    submitting,
    timeRemaining,
    loadQuiz,
    loadQuestions,
    startAttempt,
    submitAttempt,
    formatTime,
  }
}
