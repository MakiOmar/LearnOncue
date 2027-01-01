<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 class="text-base font-semibold text-slate-900">{{ $t('courses.lessons') }}</h2>
      <div class="flex flex-wrap gap-2">
        <button v-if="showDemoSeed" type="button" class="btn-ghost" :disabled="generatingDemo" :title="$t('lessons.generate_demo_tooltip')" @click="generateDemoLessons">
          {{ generatingDemo ? $t('lessons.generating') : $t('lessons.generate_demo') }}
        </button>
        <button type="button" class="btn-secondary" @click="openCreateModal">
          <PlusIcon class="h-5 w-5" aria-hidden="true" />{{ $t('lessons.add_lesson') }}
        </button>
      </div>
    </div>

    <div v-if="loading" class="space-y-3" role="status" :aria-label="$t('ui.loading')">
      <Skeleton v-for="row in 3" :key="row" h="64px" />
    </div>
    <ErrorState v-else-if="loadError" :message="$t('lessons.error_loading')" @retry="loadLessons" />
    <EmptyState v-else-if="lessons.length === 0" :title="$t('lessons.no_lessons_yet')">
      <template #action>
        <button type="button" class="btn-secondary" @click="openCreateModal">{{ $t('lessons.add_first_lesson') }}</button>
      </template>
    </EmptyState>
    <ul v-else class="divide-y divide-slate-200 rounded-container border border-slate-200">
      <li v-for="(lesson, index) in lessons" :key="lesson.id" class="flex items-center gap-3 p-3">
        <span class="w-8 shrink-0 text-center text-sm font-medium text-slate-600">{{ lesson.order_index || index + 1 }}</span>
        <div class="min-w-0 flex-1">
          <p class="truncate font-medium text-slate-900">{{ lesson.title }}</p>
          <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-600">
            <span v-if="lesson.type" class="chip chip-info">{{ $t(`lessons.type_${lesson.type}`) }}</span>
            <span v-if="!lesson.is_published" class="chip chip-neutral">{{ $t('lessons.draft') }}</span>
            <span v-if="lesson.is_preview" class="chip chip-warning">{{ $t('lessons.preview_badge') }}</span>
            <span v-if="lesson.duration_minutes">{{ lesson.duration_minutes }} {{ $t('lessons.minutes') }}</span>
          </div>
        </div>
        <RowActions :label="lesson.title" :actions="actionsFor(lesson)" />
      </li>
    </ul>

    <FormDialog
      v-model="showModal"
      size="lg"
      :title="isEditing ? $t('lessons.edit_lesson') : $t('lessons.create_lesson')"
      :saving="saving"
      :submit-label="isEditing ? $t('common.update') : $t('common.create')"
      :errors="errors"
      @submit="saveLesson"
      @clear="clearError"
    >
      <FormField v-slot="{ attrs }" name="title" :label="$t('lessons.lesson_title')" required :error="errors.title">
        <input v-model="lessonForm.title" v-bind="attrs" class="input-field" dir="rtl" lang="ar" :placeholder="$t('lessons.title_placeholder')" />
      </FormField>
      <template v-if="isMultilingualSite">
        <FormField v-slot="{ attrs }" name="title_en" :label="$t('courses.title_en', 'Title (English)')" :error="errors.title_en">
          <input v-model="lessonForm.title_en" v-bind="attrs" class="input-field" dir="ltr" lang="en" />
        </FormField>
        <RichTextEditor v-model="lessonForm.description_en" :label="$t('courses.description_en', 'Description (English)')" :min-height="120" />
      </template>
      <RichTextEditor v-model="lessonForm.description" :label="$t('lessons.description')" :min-height="160" />
      <div class="form-grid">
        <FormField v-slot="{ attrs }" name="type" :label="$t('lessons.type')" required :error="errors.type">
          <select v-model="lessonForm.type" v-bind="attrs" class="form-select">
            <option v-for="type in lessonTypes" :key="type" :value="type">{{ $t(`lessons.type_${type}`) }}</option>
          </select>
        </FormField>
        <FormField v-slot="{ attrs }" name="duration_minutes" :label="`${$t('lessons.duration')} (${$t('lessons.minutes')})`" required :error="errors.duration_minutes">
          <input v-model="lessonForm.duration_minutes" v-bind="attrs" type="number" min="0" class="input-field" :placeholder="$t('lessons.duration_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="order_index" :label="$t('lessons.order')" :error="errors.order_index">
          <input v-model="lessonForm.order_index" v-bind="attrs" type="number" min="0" class="input-field" :placeholder="$t('lessons.order_placeholder')" />
        </FormField>
        <FormField v-if="lessonForm.type === 'quiz'" v-slot="{ attrs }" name="quiz_id" :label="$t('lessons.linked_quiz')" :hint="$t('lessons.quiz_link_help')" :error="errors.quiz_id">
          <select v-model="lessonForm.quiz_id" v-bind="attrs" class="form-select">
            <option :value="null">{{ $t('lessons.auto_create_quiz') }}</option>
            <option v-for="quiz in courseQuizzes" :key="quiz.id" :value="quiz.id">{{ quiz.title }}</option>
          </select>
        </FormField>
      </div>
      <div v-if="lessonForm.type === 'video'" class="space-y-3">
        <FormField v-slot="{ attrs }" name="video_file" :label="$t('content.upload_video')" :hint="$t('lessons.video_upload_help')" :error="errors.video_file">
          <input
            v-bind="attrs"
            type="file"
            accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov"
            class="input-field"
            @change="onVideoFileChange"
          />
        </FormField>
        <p v-if="hasProtectedVideo && !videoFile" class="text-sm text-slate-600">{{ $t('lessons.protected_video_uploaded') }}</p>
        <div v-if="uploadProgress > 0 && uploadProgress < 100" class="h-2 rounded-full bg-slate-100">
          <div class="h-2 rounded-full bg-primary-600" :style="{ width: `${uploadProgress}%` }"></div>
        </div>
        <p v-if="uploadError" class="text-sm text-red-700">{{ uploadError }}</p>
        <FormField v-slot="{ attrs }" name="video_url" :label="$t('lessons.video_url')" :hint="$t('lessons.video_url_help')" :error="errors.video_url">
          <input v-model="lessonForm.video_url" v-bind="attrs" type="url" dir="ltr" class="input-field" :placeholder="$t('lessons.video_url_placeholder')" />
        </FormField>
      </div>
      <fieldset v-if="lessonForm.type === 'file'" class="space-y-2">
        <legend class="form-label">{{ $t('lessons.file_upload') }}</legend>
        <FileUpload
          v-model="lessonForm.file_url"
          accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.mp4,.avi,.mkv,.mp3,.wav"
          accepted-formats="PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, ZIP, MP4, AVI, MKV, MP3, WAV"
          :max-size="100"
          show-url-input
          multiple
        />
        <p class="form-help">{{ $t('lessons.file_upload_multiple_help') }}</p>
      </fieldset>
      <RichTextEditor v-if="lessonForm.type === 'text'" v-model="lessonForm.content" :label="$t('lessons.content')" :min-height="280" />
      <div class="flex flex-wrap gap-x-6">
        <CheckboxField v-model="lessonForm.is_published" name="is_published" :label="$t('lessons.publish_immediately')" />
        <div>
          <CheckboxField v-model="lessonForm.is_preview" name="is_preview" :label="$t('lessons.allow_preview')" />
          <p class="form-help">{{ $t('lessons.allow_preview_help') }}</p>
        </div>
      </div>
    </FormDialog>
  </div>
</template>

<script setup lang="ts">
import { confirmDelete } from '@/composables/useSwal'
import { computed, ref, onMounted } from 'vue'
import { activeSiteLocaleCodes, isMultilingualSite, useSiteLanguages } from '@/composables/useSiteLanguages'
import { useI18n } from 'vue-i18n'
import { PencilSquareIcon, PlusIcon, TrashIcon } from '@heroicons/vue/24/outline'
import EmptyState from '@/components/EmptyState.vue'
import CheckboxField from '@/components/base/CheckboxField.vue'
import ErrorState from '@/components/base/ErrorState.vue'
import FormDialog from '@/components/base/FormDialog.vue'
import FormField from '@/components/base/FormField.vue'
import RichTextEditor from '@/components/base/RichTextEditor.vue'
import RowActions, { type RowAction } from '@/components/base/RowActions.vue'
import Skeleton from '@/components/base/Skeleton.vue'
import { apiErrorMessage, rules, useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import api from '@/services/api'
import { lessonTranslationsPayload, omitKeys, translationField } from '@/utils/translationPayload'
import FileUpload from '@/components/shared/FileUpload.vue'
import Swal from 'sweetalert2'

const props = defineProps<{
  courseId: string | number
}>()

const { t } = useI18n()
const { showToast } = useToast()
const { loadLanguages } = useSiteLanguages()
const showDemoSeed = import.meta.env.DEV

const lessons = ref<any[]>([])
const courseQuizzes = ref<any[]>([])
const loading = ref(false)
const saving = ref(false)
const showModal = ref(false)
const isEditing = ref(false)
const editingLesson = ref<any>(null)
const generatingDemo = ref(false)
const videoFile = ref<File | null>(null)
const uploadProgress = ref(0)
const uploadError = ref('')
const hasProtectedVideo = computed(() => Boolean(editingLesson.value?.video_provider && editingLesson.value?.video_asset_id))

const loadError = ref(false)
const { errors, validate, clearError, applyServerErrors } = useFormErrors()

const lessonForm = ref<{
  title: string
  title_en: string
  description: string
  description_en: string
  content: string
  type: string
  video_url: string
  file_url: string | string[]
  duration_minutes: number
  order_index: number
  is_published: boolean
  is_preview: boolean
  quiz_id: number | null
}>({
  title: '',
  title_en: '',
  description: '',
  description_en: '',
  content: '',
  type: 'video',
  video_url: '',
  file_url: [],
  duration_minutes: 0,
  order_index: 0,
  is_published: true,
  is_preview: false,
  quiz_id: null
})

const lessonTypes = computed(() => {
  const types = ['video', 'text', 'quiz', 'file', 'live']
  return lessonForm.value.type && !types.includes(lessonForm.value.type) ? [...types, lessonForm.value.type] : types
})

const actionsFor = (lesson: any): RowAction[] => [
  { key: 'edit', label: t('common.edit'), icon: PencilSquareIcon, onSelect: () => openEditModal(lesson) },
  { key: 'delete', label: t('common.delete'), icon: TrashIcon, danger: true, onSelect: () => confirmDeleteLesson(lesson) },
]

// Methods
const loadCourseQuizzes = async () => {
  try {
    const response = await api.get(`/courses/${props.courseId}/quizzes`)
    courseQuizzes.value = response.data?.data || response.data || []
  } catch {
    courseQuizzes.value = []
  }
}

const loadLessons = async (quiet = false) => {
  if (!quiet || lessons.value.length === 0) loading.value = true
  loadError.value = false
  try {
    const response = await api.get(`/courses/${props.courseId}/lessons`)
    lessons.value = response.data?.data || response.data || []
  } catch {
    loadError.value = true
  } finally {
    loading.value = false
  }
}

const generateDemoLessons = async () => {
  const result = await Swal.fire({
    title: t('lessons.generate_demo_confirm_title'),
    text: t('lessons.generate_demo_confirm_text'),
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: t('lessons.generate_demo_confirm'),
    cancelButtonText: t('common.cancel')
  })

  if (!result.isConfirmed) return

  generatingDemo.value = true
  
  const demoLessons = [
    {
      title: 'مقدمة: ما هي الرياضيات؟',
      description: '<p>في هذا الدرس سنتعرف على علم الرياضيات وأهميته في حياتنا اليومية.</p><p>سنتعلم:</p><ul><li>تعريف الرياضيات</li><li>فروع الرياضيات المختلفة</li><li>استخدامات الرياضيات في الحياة</li></ul>',
      type: 'video',
      duration_minutes: 15,
      video_url: 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
      order_index: 1,
      is_published: true
    },
    {
      title: 'درس نصي: الأعداد الطبيعية',
      description: '<h3>الأعداد الطبيعية</h3><p>الأعداد الطبيعية هي الأعداد التي نستخدمها في العد:</p><p><strong>1, 2, 3, 4, 5, ...</strong></p><p>خصائص الأعداد الطبيعية:</p><ol><li>تبدأ من الرقم 1</li><li>ليس لها نهاية</li><li>كل عدد أكبر من السابق بمقدار 1</li></ol><h4>أمثلة:</h4><p>عدد التلاميذ في الفصل: 30 تلميذ</p><p>عدد أيام الأسبوع: 7 أيام</p>',
      type: 'text',
      duration_minutes: 20,
      order_index: 2,
      is_published: true
    },
    {
      title: 'ملف PDF: جدول الضرب',
      description: '<p>ملف PDF يحتوي على جدول الضرب الكامل من 1 إلى 12</p><p>يمكنك تحميل الملف وطباعته للمراجعة</p>',
      type: 'file',
      duration_minutes: 10,
      file_url: '/files/multiplication-table.pdf',
      order_index: 3,
      is_published: true
    },
    {
      title: 'اختبار: جمع وطرح الأعداد',
      description: '<p>اختبار تفاعلي لقياس مدى فهمك لعمليات الجمع والطرح</p><p>يحتوي على 10 أسئلة متنوعة</p>',
      type: 'quiz',
      duration_minutes: 30,
      order_index: 4,
      is_published: true
    },
    {
      title: 'درس مباشر: حل المسائل الكلامية',
      description: '<p>درس مباشر عبر الإنترنت لشرح كيفية حل المسائل الكلامية</p><p>سيتم التفاعل المباشر مع المعلم والإجابة على أسئلتكم</p>',
      type: 'live',
      duration_minutes: 45,
      meeting_url: 'https://meet.jit.si/demo-lesson-' + Date.now(),
      order_index: 5,
      is_published: true
    },
    {
      title: 'تمارين عملية: حل التمارين',
      description: '<p>مجموعة من التمارين العملية لتطبيق ما تعلمته</p><h4>التمارين تشمل:</h4><ul><li>تمارين على الجمع</li><li>تمارين على الطرح</li><li>تمارين على الضرب</li><li>تمارين على القسمة</li></ul>',
      type: 'assignment',
      duration_minutes: 60,
      order_index: 6,
      is_published: true
    }
  ]

  try {
    let successCount = 0
    for (const lesson of demoLessons) {
      try {
        await api.post(`/courses/${props.courseId}/lessons`, {
          ...omitKeys(lesson, ['title', 'description', 'content']),
          translations: lessonTranslationsPayload(lesson),
        })
        successCount++
      } catch (error) {
        console.error('Failed to create lesson:', lesson.title, error)
      }
    }

    await loadLessons()
    
    Swal.fire({
      icon: 'success',
      title: t('lessons.demo_generated_title'),
      text: t('lessons.demo_generated_text', { count: successCount }),
      confirmButtonText: t('common.ok')
    })
  } catch (error: any) {
    console.error('Failed to generate demo lessons:', error)
    Swal.fire({
      icon: 'error',
      title: t('common.error'),
      text: error.response?.data?.message || t('lessons.demo_generation_failed'),
      confirmButtonText: t('common.ok')
    })
  } finally {
    generatingDemo.value = false
  }
}

const onVideoFileChange = (event: Event) => {
  const input = event.target as HTMLInputElement
  videoFile.value = input.files?.[0] || null
  uploadError.value = ''
  uploadProgress.value = 0
  clearError('video_file')
}

const uploadLessonVideo = async (lessonId: number) => {
  if (!videoFile.value) return
  uploadError.value = ''
  uploadProgress.value = 1
  await api.post(`/lessons/${lessonId}/video/start`, { provider: 'self_hosted' })
  const body = new FormData()
  body.append('file', videoFile.value)
  await api.post(`/lessons/${lessonId}/video/self-hosted`, body, {
    headers: { 'Content-Type': 'multipart/form-data' },
    timeout: 600000,
    onUploadProgress: (event) => {
      uploadProgress.value = event.total ? Math.round((event.loaded * 100) / event.total) : 1
    },
  })
  uploadProgress.value = 100
}

const openCreateModal = () => {
  isEditing.value = false
  editingLesson.value = null
  videoFile.value = null
  uploadProgress.value = 0
  uploadError.value = ''
  lessonForm.value = {
    title: '',
    title_en: '',
    description: '',
    description_en: '',
    content: '',
    type: 'video',
    video_url: '',
    file_url: [],
    duration_minutes: 0,
    order_index: lessons.value.length + 1,
    is_published: true,
    is_preview: false,
    quiz_id: null
  }
  clearError()
  showModal.value = true
}

const openEditModal = (lesson: any) => {
  isEditing.value = true
  editingLesson.value = lesson
  videoFile.value = null
  uploadProgress.value = 0
  uploadError.value = ''
  
  // Parse file_url to array if it's a string (for backward compatibility)
  let fileUrl: string | string[] = []
  if (lesson.file_url) {
    try {
      fileUrl = typeof lesson.file_url === 'string' && lesson.file_url.startsWith('[') 
        ? JSON.parse(lesson.file_url) 
        : lesson.file_url
    } catch {
      fileUrl = lesson.file_url
    }
  }
  
  lessonForm.value = {
    title: translationField(lesson, 'ar', 'title') || lesson.title || '',
    title_en: translationField(lesson, 'en', 'title'),
    description: translationField(lesson, 'ar', 'description') || lesson.description || '',
    description_en: translationField(lesson, 'en', 'description'),
    content: translationField(lesson, 'ar', 'content') || lesson.content || '',
    type: lesson.type || 'video',
    video_url: lesson.video_provider ? '' : (lesson.video_url || ''),
    file_url: fileUrl,
    duration_minutes: lesson.duration_minutes || 0,
    order_index: lesson.order_index || 0,
    is_published: lesson.is_published !== undefined ? lesson.is_published : true,
    is_preview: lesson.is_preview || false,
    quiz_id: lesson.quiz?.id ?? null
  }
  clearError()
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  isEditing.value = false
  editingLesson.value = null
}

const normalizeFileUrl = (fileUrl: string | string[]): string | null => {
  if (Array.isArray(fileUrl)) {
    if (fileUrl.length === 0) return null
    return fileUrl.length === 1 ? fileUrl[0] : JSON.stringify(fileUrl)
  }

  const trimmed = (fileUrl || '').trim()
  return trimmed || null
}

const saveLesson = async () => {
  if (saving.value) return
  const valid = validate(lessonForm.value, {
    title: [rules.required, rules.maxLength(255)],
    type: [rules.required],
    duration_minutes: [rules.required, rules.integer, rules.min(0)],
    order_index: [rules.integer, rules.min(0)],
  })
  if (lessonForm.value.type === 'video' && !lessonForm.value.video_url.trim() && !videoFile.value && !hasProtectedVideo.value) {
    errors.value.video_url = t('lessons.video_or_upload_required')
    return
  }
  if (!valid) return
  saving.value = true
  try {
    const translations = lessonTranslationsPayload(lessonForm.value, activeSiteLocaleCodes())
    const payload = {
      ...omitKeys(lessonForm.value as Record<string, unknown>, ['title', 'title_en', 'description', 'description_en', 'content']),
      file_url: normalizeFileUrl(lessonForm.value.file_url),
      order_index: Number(lessonForm.value.order_index) || 0,
      ...(translations ? { translations } : {}),
    }
    if (lessonForm.value.type === 'video' && hasProtectedVideo.value && !lessonForm.value.video_url.trim()) {
      delete (payload as Record<string, unknown>).video_url
    }
    
    let lessonId = editingLesson.value?.id
    if (isEditing.value && editingLesson.value) {
      await api.put(`/courses/${props.courseId}/lessons/${editingLesson.value.id}`, payload)
    } else {
      const created = await api.post(`/courses/${props.courseId}/lessons`, payload)
      lessonId = created.data?.data?.id
    }
    if (lessonForm.value.type === 'video' && videoFile.value && lessonId) {
      try {
        await uploadLessonVideo(lessonId)
      } catch (error: any) {
        uploadError.value = apiErrorMessage(error, t('content.video_upload_error'))
        showToast(uploadError.value, 'error')
        isEditing.value = true
        editingLesson.value = { ...(editingLesson.value || {}), id: lessonId }
        saving.value = false
        return
      }
    }
    showToast(isEditing.value ? t('lessons.lesson_updated') : t('lessons.lesson_created'), 'success')
    closeModal()
    await loadLessons(true)
  } catch (error: any) {
    if (!applyServerErrors(error)) showToast(apiErrorMessage(error, t('lessons.error_saving')), 'error')
  } finally {
    saving.value = false
  }
}

const confirmDeleteLesson = async (lesson: any) => {
  if (await confirmDelete(lesson.title, t('lessons.confirm_delete', { title: lesson.title }))) {
    deleteLesson(lesson.id)
  }
}

const deleteLesson = async (id: number) => {
  try {
    await api.delete(`/courses/${props.courseId}/lessons/${id}`)
    showToast(t('lessons.lesson_deleted'), 'success')
    await loadLessons()
  } catch (error: any) {
    showToast(apiErrorMessage(error, t('lessons.error_deleting')), 'error')
  }
}

onMounted(() => {
  void loadLanguages()
  loadLessons()
  loadCourseQuizzes()
})
</script>

