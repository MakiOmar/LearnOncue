<template>
  <div class="min-h-screen bg-slate-50">
    <div v-if="pageLoading" class="flex justify-center items-center min-h-[60vh]">
      <div class="text-center">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600 mx-auto mb-4"></div>
        <p class="text-gray-600">{{ $t('progress.loading') }}</p>
      </div>
    </div>

    <template v-else>
      <div class="bg-indigo-950 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
          <h1 class="text-3xl font-extrabold">{{ $t('progress.my_progress') }}</h1>
          <p class="mt-2 text-slate-200">{{ $t('progress.subtitle') }}</p>
        </div>
      </div>

      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <p v-if="loadError" class="mb-6 rounded-lg border border-error-200 bg-error-50 px-3 py-2 text-sm text-error-700" role="alert">
          {{ loadError }}
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
          <div
            v-for="card in summaryCards"
            :key="card.key"
            class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6"
          >
            <p class="text-sm font-medium text-gray-600">{{ card.label }}</p>
            <p class="mt-2 text-2xl font-semibold text-gray-900">{{ card.value }}</p>
          </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
          <h2 class="text-xl font-bold text-gray-900 mb-6">{{ $t('progress.subject_progress') }}</h2>

          <p v-if="subjects.length === 0" class="text-gray-600">{{ $t('progress.no_subjects') }}</p>

          <div v-else class="space-y-4">
            <div
              v-for="subject in subjects"
              :key="subject.id"
              class="border border-slate-100 rounded-2xl p-4"
            >
              <div class="flex items-start justify-between gap-4 mb-3">
                <div>
                  <h3 class="font-semibold text-gray-900">{{ subject.name }}</h3>
                  <p v-if="subject.educational_stage?.name" class="text-sm text-gray-600">
                    {{ subject.educational_stage.name }}
                  </p>
                </div>
                <div class="text-end">
                  <div class="text-lg font-bold text-teal-700">{{ subject.average_score || 0 }}%</div>
                  <div class="text-sm text-gray-600">{{ $t('progress.average_score') }}</div>
                </div>
              </div>

              <div class="mb-3">
                <div class="flex justify-between text-sm text-gray-600 mb-1">
                  <span>{{ $t('courses.course_progress') }}</span>
                  <span>{{ subject.completed_content || 0 }} / {{ subject.total_content || 0 }}</span>
                </div>
                <div class="h-2 bg-slate-100 rounded-full">
                  <div
                    class="h-2 bg-teal-600 rounded-full"
                    :style="{ width: `${subject.progress_percentage || 0}%` }"
                  ></div>
                </div>
              </div>

              <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                  <div class="font-semibold text-gray-900">{{ subject.lessons_completed || 0 }}</div>
                  <div class="text-gray-600">{{ $t('progress.lessons') }}</div>
                </div>
                <div>
                  <div class="font-semibold text-gray-900">{{ subject.quizzes_completed || 0 }}</div>
                  <div class="text-gray-600">{{ $t('progress.quizzes') }}</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'default'
})

const { localePath } = useLocalizedRoute()
const { t } = useLocale()
const { user, isStudent, init, goHome } = useAuth()

useHead({
  title: () => t('progress.my_progress'),
  meta: [
    { name: 'robots', content: 'noindex, nofollow' }
  ]
})

const pageLoading = ref(true)
const loadError = ref('')
const summary = ref({
  total_lessons: 0,
  completed: 0,
  hours: 0,
  score: 0
})
const subjects = ref<any[]>([])

const summaryCards = computed(() => [
  { key: 'total', label: t('progress.total_lessons'), value: summary.value.total_lessons },
  { key: 'completed', label: t('progress.completed_lessons'), value: summary.value.completed },
  { key: 'hours', label: t('progress.study_hours'), value: summary.value.hours },
  { key: 'score', label: t('progress.average_score'), value: `${summary.value.score}%` }
])

const loadProgress = async () => {
  loadError.value = ''
  try {
    const api = useApi()
    const response = await api.get('/dashboard/student-progress')
    const data = response.data.data || {}
    summary.value = {
      total_lessons: data.total_lessons ?? 0,
      completed: data.completed ?? 0,
      hours: data.hours ?? 0,
      score: data.score ?? 0
    }
    subjects.value = Array.isArray(data.subjects) ? data.subjects : []
  } catch {
    loadError.value = t('progress.load_failed')
    subjects.value = []
  }
}

onMounted(async () => {
  await init()

  if (!user.value) {
    const sessionReplaced = useState('auth.sessionReplaced', () => false)
    const replaced = sessionReplaced.value ? '&session=replaced' : ''
    await navigateTo(`/login?redirect=/student/progress${replaced}`)
    return
  }

  if (!isStudent.value) {
    await goHome(user.value)
    return
  }

  const settings = await useApi().get('/settings')
  const year = settings.data.data?.current_academic_year
  if (!user.value.educational_stage_id || !user.value.level_id || user.value.level_confirmed_year !== year) {
    await navigateTo({ path: localePath('/profile'), query: { need: 'stage' } })
    return
  }

  await loadProgress()
  pageLoading.value = false
})
</script>
