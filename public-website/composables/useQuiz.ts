export function useQuizApi() {
  const api = useApi()

  const getQuiz = (id: number) => api.get(`/quizzes/${id}`)
  const getTakeQuestions = (id: number) => api.get(`/quizzes/${id}/take`)
  const start = (id: number) => api.post(`/quizzes/${id}/start`)
  const submit = (id: number, data: any) => api.post(`/quizzes/${id}/submit`, data)
  const getResults = (id: number, attemptId?: number) =>
    api.get(`/quizzes/${id}/results`, { params: attemptId ? { attempt_id: attemptId } : {} })
  const getAttempts = (id: number) => api.get(`/quizzes/${id}/attempts`)
  const autosave = (id: number, attemptId: number, answers: Record<number, any>) =>
    api.post(`/quizzes/${id}/attempts/${attemptId}/autosave`, { answers })

  return { getQuiz, getTakeQuestions, start, submit, getResults, getAttempts, autosave }
}

export function useQuiz(quizId: Ref<number> | ComputedRef<number> | number, onExpire?: () => void) {
  const api = useQuizApi()
  const quiz = ref<any>(null)
  const questions = ref<any[]>([])
  const attempt = ref<any>(null)
  const answers = ref<Record<number, any>>({})
  const loading = ref(false)
  const error = ref<string | null>(null)
  const submitting = ref(false)
  const timeRemaining = ref(0)
  let timer: ReturnType<typeof setInterval> | null = null
  let saveTimer: ReturnType<typeof setTimeout> | null = null
  let deadline = 0

  const stopTimer = () => {
    if (timer) clearInterval(timer)
    timer = null
  }

  const cancelSave = () => {
    if (saveTimer) clearTimeout(saveTimer)
    saveTimer = null
  }

  const saveAnswers = () => {
    cancelSave()
    if (!attempt.value?.id || submitting.value || !Object.keys(answers.value).length) return
    // The next change or the final submit carries these answers again.
    api.autosave(id.value, attempt.value.id, answers.value).catch(() => {})
  }

  watch(answers, () => {
    if (!attempt.value?.id) return
    cancelSave()
    saveTimer = setTimeout(saveAnswers, 1000)
  }, { deep: true })

  const tick = () => {
    timeRemaining.value = Math.max(0, Math.ceil((deadline - Date.now()) / 1000))
    if (timeRemaining.value === 0) {
      stopTimer()
      onExpire?.()
    }
  }

  const id = computed(() => (typeof quizId === 'number' ? quizId : quizId.value))

  const loadQuiz = async () => {
    loading.value = true
    error.value = null
    try {
      const res = await api.getQuiz(id.value)
      quiz.value = res.data?.data || res.data
      if (Array.isArray(quiz.value?.questions) && quiz.value.questions.length > 0) {
        questions.value = quiz.value.questions
      }
    } catch (err: any) {
      quiz.value = null
      error.value = err.response?.data?.message || err.message || useLocale().t('courses.quiz_load_failed')
    } finally {
      loading.value = false
    }
  }

  const loadQuestions = async () => {
    const res = await api.getTakeQuestions(id.value)
    questions.value = res.data?.data || res.data || []
  }

  const startAttempt = async () => {
    const res = await api.start(id.value)
    const started = res.data?.data || res.data
    const saved = started?.answers
    answers.value = saved && !Array.isArray(saved) ? { ...saved } : {}
    await loadQuestions()
    attempt.value = started

    const remaining = started?.remaining_seconds
    deadline = typeof remaining === 'number' ? Date.now() + remaining * 1000 : 0
    stopTimer()
    timeRemaining.value = 0
    if (deadline) {
      timer = setInterval(tick, 500)
      tick()
    }
  }

  const submitAttempt = async () => {
    if (!attempt.value?.id || submitting.value) return null
    submitting.value = true
    stopTimer()
    cancelSave()
    try {
      const res = await api.submit(id.value, {
        attempt_id: attempt.value.id,
        answers: answers.value,
      })
      attempt.value = null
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

  onMounted(() => window.addEventListener('pagehide', saveAnswers))

  onUnmounted(() => {
    window.removeEventListener('pagehide', saveAnswers)
    stopTimer()
    if (saveTimer) saveAnswers()
  })

  return {
    quiz,
    questions,
    attempt,
    answers,
    loading,
    error,
    submitting,
    timeRemaining,
    loadQuiz,
    loadQuestions,
    startAttempt,
    submitAttempt,
    formatTime,
  }
}
