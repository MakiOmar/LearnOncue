<template>
  <div class="lesson-content space-y-6">
    <!-- Video -->
    <div v-if="showVideo" class="rounded-lg overflow-hidden bg-black">
      <div v-if="videoEmbed?.kind === 'iframe'" class="relative aspect-video">
        <iframe
          :src="videoEmbed.src"
          class="absolute inset-0 w-full h-full"
          frameborder="0"
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
          allowfullscreen
          :title="lesson.title"
        />
      </div>
      <video
        v-else-if="videoEmbed?.kind === 'video'"
        :src="videoEmbed.src"
        controls
        class="w-full aspect-video"
        :poster="posterUrl || undefined"
        @error="videoFailed = true"
        @timeupdate="onTimeUpdate"
        @ended="emit('ended')"
      >
        {{ $t('courses.lesson_video_not_supported') }}
      </video>
    </div>
    <p v-if="videoFailed" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
      {{ $t('courses.lesson_video_playback_failed') }}
    </p>
    <p v-else-if="isMediaType('video') && !videoEmbed" class="text-gray-500 text-center py-6">
      {{ $t('courses.lesson_video_not_available') }}
    </p>

    <!-- Live session -->
    <div v-if="isMediaType('live')" class="rounded-lg border border-amber-200 bg-amber-50 p-4">
      <p class="font-medium text-amber-900">{{ $t('courses.lesson_type_live') }}</p>
      <p v-if="lesson.scheduled_at" class="text-sm text-amber-800 mt-1">
        {{ $t('courses.lesson_scheduled_at') }}: {{ formatDate(lesson.scheduled_at) }}
      </p>
      <p v-if="lesson.duration_minutes" class="text-sm text-amber-800">
        {{ $t('courses.duration') }}: {{ lesson.duration_minutes }} {{ $t('courses.minutes') }}
      </p>
    </div>

    <!-- Audio -->
    <div v-if="showAudio" class="rounded-lg bg-gray-100 p-6">
      <audio :src="audioUrl" controls class="w-full">
        {{ $t('courses.lesson_audio_not_supported') }}
      </audio>
    </div>
    <p v-else-if="isMediaType('audio') && !audioUrl" class="text-gray-500 text-center py-6">
      {{ $t('courses.lesson_audio_not_available') }}
    </p>

    <!-- Document / file download -->
    <div
      v-if="showDownload"
      class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-lg border border-gray-200 p-4"
    >
      <div class="flex items-center gap-3">
        <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-red-100 flex items-center justify-center">
          <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
          </svg>
        </div>
        <div>
          <p class="font-medium text-gray-900">{{ downloadLabel }}</p>
          <p class="text-sm text-gray-600">{{ $t('courses.lesson_click_to_download') }}</p>
        </div>
      </div>
      <a :href="downloadUrl" target="_blank" rel="noopener noreferrer" class="btn-primary text-center px-5 py-2">
        {{ $t('common.download') }}
      </a>
    </div>

    <!-- Interactive -->
    <div
      v-if="isMediaType('interactive') && interactiveHtml"
      class="rounded-lg border border-gray-200 p-6"
    >
      <h3 class="text-lg font-semibold text-gray-900 mb-4">{{ $t('courses.lesson_interactive_content') }}</h3>
      <div class="prose prose-lg max-w-none text-gray-700 prose-rtl" v-html="interactiveHtml" />
    </div>

    <!-- Quiz -->
    <div v-if="isMediaType('quiz')" class="rounded-lg border border-purple-200 bg-purple-50 p-6 space-y-5">
      <div>
        <h3 class="text-lg font-semibold text-purple-900 mb-1">{{ $t('courses.lesson_type_quiz') }}</h3>
        <p v-if="quizTitle" class="text-purple-800 font-medium">{{ quizTitle }}</p>
      </div>

      <div
        v-if="quizId"
        class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-center"
      >
        <div class="bg-white/80 rounded-lg p-3 border border-purple-100">
          <p class="text-xl font-bold text-purple-700">{{ quizQuestionCount }}</p>
          <p class="text-xs text-purple-600">{{ $t('courses.quiz_questions') }}</p>
        </div>
        <div class="bg-white/80 rounded-lg p-3 border border-purple-100">
          <p class="text-xl font-bold text-green-700">{{ quizTimeLimit }}</p>
          <p class="text-xs text-purple-600">{{ $t('courses.minutes') }}</p>
        </div>
        <div class="bg-white/80 rounded-lg p-3 border border-purple-100">
          <p class="text-xl font-bold text-blue-700">{{ quizPassingScore }}%</p>
          <p class="text-xs text-purple-600">{{ $t('courses.quiz_passing') }}</p>
        </div>
      </div>

      <div
        v-if="quizDescriptionHtml"
        class="prose prose-sm max-w-none text-purple-900 prose-rtl"
        v-html="quizDescriptionHtml"
      />

      <NuxtLink
        v-if="quizId"
        :to="quizTakeUrl"
        class="inline-flex items-center justify-center px-6 py-3 rounded-lg bg-purple-600 text-white font-medium hover:bg-purple-700 transition-colors"
      >
        {{ $t('courses.quiz_start') }}
      </NuxtLink>
      <p v-else class="text-sm text-purple-700">{{ $t('courses.lesson_quiz_not_linked') }}</p>
    </div>

    <!-- Assignment -->
    <div v-if="isMediaType('assignment')" class="rounded-lg border border-gray-200 p-6">
      <h3 class="text-lg font-semibold text-gray-900 mb-4">{{ $t('courses.lesson_type_assignment') }}</h3>
      <div
        v-if="assignmentHtml"
        class="prose prose-lg max-w-none text-gray-700 prose-rtl mb-4"
        v-html="assignmentHtml"
      />
      <a
        v-if="assignmentFileUrl"
        :href="assignmentFileUrl"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-2 text-primary-600 hover:text-primary-500"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
        </svg>
        {{ $t('courses.lesson_download_assignment') }}
      </a>
    </div>

    <!-- Text / supplementary HTML body -->
    <div
      v-if="bodyHtml"
      class="prose prose-lg max-w-none text-gray-700 prose-headings:text-gray-900 prose-a:text-primary-600 prose-rtl"
      v-html="bodyHtml"
    />

    <!-- Intro description (shown for media types when separate from body) -->
    <div
      v-if="introHtml"
      class="prose prose-lg max-w-none text-gray-700 prose-headings:text-gray-900 prose-a:text-primary-600 prose-rtl"
      v-html="introHtml"
    />

    <!-- Attachments -->
    <div v-if="attachments.length" class="rounded-lg border border-gray-200 p-6">
      <h3 class="text-lg font-semibold text-gray-900 mb-4">{{ $t('courses.attachments') }}</h3>
      <ul class="space-y-2">
        <li v-for="(attachment, index) in attachments" :key="index">
          <a
            :href="attachmentHref(attachment)"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-2 text-primary-600 hover:text-primary-500"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
            </svg>
            {{ attachment.name || attachment.title || $t('courses.attachment') }} {{ index + 1 }}
          </a>
        </li>
      </ul>
    </div>

    <!-- Empty state -->
    <p v-if="!hasContent" class="text-gray-500 text-center py-8">
      {{ $t('courses.no_lesson_content') }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { getVideoEmbed, pickHtmlField, resolveMediaUrl } from '~/utils/lessonMedia'

const props = defineProps<{
  lesson: Record<string, any>
}>()

const emit = defineEmits<{
  progress: [payload: { currentTime: number; duration: number }]
  ended: []
}>()

const videoFailed = ref(false)

watch(() => props.lesson?.video_url, () => {
  videoFailed.value = false
})

const onTimeUpdate = (event: Event) => {
  const video = event.target as HTMLVideoElement
  if (!video.duration || Number.isNaN(video.duration)) return
  emit('progress', { currentTime: video.currentTime, duration: video.duration })
}

const route = useRoute()
const { localePath } = useLocalizedRoute()
const { t, getCurrentLocale } = useLocale()
const runtimeConfig = useRuntimeConfig()

const quizId = computed(() => {
  const quiz = props.lesson?.quiz
  const id = quiz?.id ?? props.lesson?.quiz_id
  return id != null && id !== '' ? Number(id) : null
})

const quizTakeUrl = computed(() =>
  quizId.value
    ? `${localePath(`/quizzes/${quizId.value}`)}?redirect=${encodeURIComponent(route.fullPath)}`
    : ''
)

const localizedQuizField = (quiz: Record<string, any>, base: string) => {
  const locale = getCurrentLocale()
  if (locale === 'ar') {
    return quiz[`${base}_ar`] || quiz[base] || ''
  }
  return quiz[`${base}_en`] || quiz[base] || ''
}

const quizTitle = computed(() => {
  const quiz = props.lesson?.quiz
  if (!quiz) return ''
  return localizedQuizField(quiz, 'title')
})

const quizDescriptionHtml = computed(() => {
  const quiz = props.lesson?.quiz
  if (quiz) {
    const fromQuiz = localizedQuizField(quiz, 'description')
    if (fromQuiz.trim()) return fromQuiz
  }
  return pickHtmlField(props.lesson, ['description'])
})

const quizQuestionCount = computed(() => {
  const count = props.lesson?.quiz?.questions_count
  return count != null ? count : '—'
})

const quizTimeLimit = computed(() => props.lesson?.quiz?.time_limit_minutes ?? 0)

const quizPassingScore = computed(() => {
  const score = props.lesson?.quiz?.passing_score
  return score != null ? Math.round(Number(score)) : 60
})

const mediaOrigin = computed(() =>
  (runtimeConfig.public.apiServerBase as string).replace(/\/api\/?$/, '')
)

const lessonType = computed(() => props.lesson?.type || 'text')

const isMediaType = (type: string) => lessonType.value === type

const resolveUrl = (url: string) => resolveMediaUrl(url, mediaOrigin.value)

const attachmentHref = (attachment: string | Record<string, string>) => {
  if (typeof attachment === 'string') return resolveUrl(attachment)
  return resolveUrl(attachment.url || attachment.path || '')
}

const videoEmbed = computed(() => {
  const typesWithVideo = ['video', 'live']
  if (!typesWithVideo.includes(lessonType.value) || !props.lesson?.video_url) return null
  return getVideoEmbed(props.lesson.video_url, mediaOrigin.value)
})

const showVideo = computed(() =>
  ['video', 'live'].includes(lessonType.value) && !!videoEmbed.value
)

const audioUrl = computed(() => {
  if (lessonType.value !== 'audio' || !props.lesson?.audio_url) return ''
  return resolveUrl(props.lesson.audio_url)
})

const showAudio = computed(() => lessonType.value === 'audio' && !!audioUrl.value)

const downloadUrl = computed(() => {
  if (lessonType.value === 'document' && props.lesson?.document_url) {
    return resolveUrl(props.lesson.document_url)
  }
  if (['file', 'assignment'].includes(lessonType.value) && props.lesson?.file_url) {
    return resolveUrl(props.lesson.file_url)
  }
  return ''
})

const showDownload = computed(() =>
  ['document', 'file'].includes(lessonType.value) && !!downloadUrl.value
)

const downloadLabel = computed(() =>
  lessonType.value === 'document'
    ? t('courses.lesson_document')
    : t('courses.lesson_file')
)

const posterUrl = computed(() =>
  props.lesson?.thumbnail ? resolveUrl(props.lesson.thumbnail) : ''
)

const interactiveHtml = computed(() =>
  isMediaType('interactive') ? pickHtmlField(props.lesson, ['interactive_content']) : ''
)

const assignmentHtml = computed(() =>
  isMediaType('assignment')
    ? pickHtmlField(props.lesson, ['content', 'description'])
    : ''
)

const assignmentFileUrl = computed(() =>
  isMediaType('assignment') && props.lesson?.file_url
    ? resolveUrl(props.lesson.file_url)
    : ''
)

const bodyHtml = computed(() => {
  if (lessonType.value === 'text') {
    return pickHtmlField(props.lesson, ['content', 'description'])
  }
  if (['assignment', 'interactive', 'quiz'].includes(lessonType.value)) {
    return ''
  }
  return pickHtmlField(props.lesson, ['content'])
})

const introHtml = computed(() => {
  if (['text', 'quiz'].includes(lessonType.value)) return ''
  const description = pickHtmlField(props.lesson, ['description'])
  const content = pickHtmlField(props.lesson, ['content'])
  if (description && description !== content) return description
  return ''
})

const attachments = computed(() => {
  const raw = props.lesson?.attachments
  if (!raw) return []
  return Array.isArray(raw) ? raw : []
})

const hasContent = computed(() =>
  !!(
    showVideo.value ||
    showAudio.value ||
    showDownload.value ||
    interactiveHtml.value ||
    assignmentHtml.value ||
    assignmentFileUrl.value ||
    bodyHtml.value ||
    introHtml.value ||
    isMediaType('quiz') ||
    isMediaType('live') ||
    attachments.value.length
  )
)

const formatDate = (date: string) => {
  const lang = getCurrentLocale() === 'ar' ? 'ar-EG' : 'en-US'
  return new Date(date).toLocaleString(lang, {
    dateStyle: 'medium',
    timeStyle: 'short'
  })
}
</script>
