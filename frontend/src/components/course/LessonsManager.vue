<template>
  <div class="space-y-6">
    <div class="flex justify-between items-center">
      <h3 class="text-lg font-medium text-gray-900">{{ $t('lessons.title') }}</h3>
      <div class="flex space-x-3">
        <button
          @click="generateDemoLessons"
          :disabled="generatingDemo"
          class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 flex items-center disabled:opacity-50 disabled:cursor-not-allowed"
          :title="$t('lessons.generate_demo_tooltip')"
        >
          <svg class="h-4 w-4 mr-2" :class="{ 'animate-spin': generatingDemo }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
          </svg>
          {{ generatingDemo ? $t('lessons.generating') : $t('lessons.generate_demo') }}
        </button>
        <button
          @click="openCreateModal"
          class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 flex items-center"
        >
          <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
          </svg>
          {{ $t('lessons.add_lesson') }}
        </button>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="text-center py-12">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-primary-600"></div>
      <p class="mt-2 text-gray-500">{{ $t('common.loading') }}</p>
    </div>

    <!-- Empty State -->
    <div v-else-if="lessons.length === 0" class="text-center py-12 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
      <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
      </svg>
      <p class="mt-2 text-sm text-gray-500">{{ $t('lessons.no_lessons_yet') }}</p>
      <button
        @click="openCreateModal"
        class="mt-4 text-primary-600 hover:text-primary-700 text-sm font-medium"
      >
        {{ $t('lessons.add_first_lesson') }}
      </button>
    </div>

    <!-- Lessons List -->
    <div v-else class="space-y-3">
      <div
        v-for="(lesson, index) in lessons"
        :key="lesson.id"
        class="bg-white border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow"
      >
        <div class="flex items-center justify-between">
          <div class="flex items-center space-x-4 flex-1">
            <div class="flex items-center space-x-2">
              <button class="text-gray-400 hover:text-gray-600 cursor-move">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
              </button>
              <div class="text-gray-600 font-medium w-8">{{ lesson.order_index || index + 1 }}</div>
            </div>
            <div class="flex-1">
              <h4 class="font-medium text-gray-900">{{ lesson.title }}</h4>
              <div class="flex items-center space-x-4 mt-1 text-sm text-gray-500">
                <span v-if="lesson.duration_minutes">
                  <svg class="inline h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                  </svg>
                  {{ lesson.duration_minutes }} {{ $t('lessons.minutes') }}
                </span>
                <span v-if="lesson.type">
                  <span class="px-2 py-1 text-xs rounded-full" :class="{
                    'bg-blue-100 text-blue-800': lesson.type === 'video',
                    'bg-green-100 text-green-800': lesson.type === 'text',
                    'bg-purple-100 text-purple-800': lesson.type === 'quiz',
                    'bg-yellow-100 text-yellow-800': lesson.type === 'file'
                  }">
                    {{ $t(`lessons.type_${lesson.type}`) }}
                  </span>
                </span>
                <span v-if="!lesson.is_published" class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800">
                  {{ $t('lessons.draft') }}
                </span>
              </div>
            </div>
          </div>
          <div class="flex space-x-2">
            <button
              @click="openEditModal(lesson)"
              class="text-blue-600 hover:text-blue-800 p-2"
              :title="$t('common.edit')"
            >
              <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
            </button>
            <button
              @click="confirmDeleteLesson(lesson)"
              class="text-red-600 hover:text-red-800 p-2"
              :title="$t('common.delete')"
            >
              <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
              </svg>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Create/Edit Modal -->
    <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-lg w-full max-w-4xl max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-white border-b border-gray-200 px-6 py-4 flex justify-between items-center">
          <h3 class="text-lg font-semibold">
            {{ isEditing ? $t('lessons.edit_lesson') : $t('lessons.create_lesson') }}
          </h3>
          <button @click="closeModal" class="text-gray-400 hover:text-gray-600">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
          </button>
        </div>

        <form @submit.prevent="saveLesson" class="p-6">
          <div class="space-y-6">
            <!-- Title -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('lessons.title') }} <span class="text-red-500">*</span>
              </label>
              <input
                v-model="lessonForm.title"
                type="text"
                required
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500"
                :placeholder="$t('lessons.title_placeholder')"
              />
            </div>

            <!-- Description with Rich Editor -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('lessons.description') }}
              </label>
              <QuillEditor
                v-model:content="lessonForm.description"
                contentType="html"
                theme="snow"
                :toolbar="editorToolbar"
                class="bg-white"
                style="min-height: 200px;"
              />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <!-- Lesson Type -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('lessons.type') }} <span class="text-red-500">*</span>
                </label>
                <select
                  v-model="lessonForm.type"
                  required
                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500"
                >
                  <option value="">{{ $t('lessons.select_type') }}</option>
                  <option value="video">{{ $t('lessons.type_video') }}</option>
                  <option value="text">{{ $t('lessons.type_text') }}</option>
                  <option value="quiz">{{ $t('lessons.type_quiz') }}</option>
                  <option value="file">{{ $t('lessons.type_file') }}</option>
                  <option value="live">{{ $t('lessons.type_live') }}</option>
                </select>
              </div>

              <!-- Quiz lesson link -->
            <div v-if="lessonForm.type === 'quiz'" class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-2">{{ $t('lessons.linked_quiz') }}</label>
              <select
                v-model="lessonForm.quiz_id"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500"
              >
                <option :value="null">{{ $t('lessons.auto_create_quiz') }}</option>
                <option v-for="quiz in courseQuizzes" :key="quiz.id" :value="quiz.id">
                  {{ quiz.title }} ({{ quiz.type }})
                </option>
              </select>
              <p class="mt-1 text-xs text-gray-500">{{ $t('lessons.quiz_link_help') }}</p>
            </div>

            <!-- Duration -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('lessons.duration') }} <span class="text-red-500">*</span>
                </label>
                <div class="flex items-center space-x-2">
                  <input
                    v-model="lessonForm.duration_minutes"
                    type="number"
                    min="0"
                    required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500"
                    :placeholder="$t('lessons.duration_placeholder')"
                  />
                  <span class="text-gray-600 whitespace-nowrap">{{ $t('lessons.minutes') }}</span>
                </div>
              </div>

              <!-- Order Index -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('lessons.order') }}
                </label>
                <input
                  v-model="lessonForm.order_index"
                  type="number"
                  min="0"
                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500"
                  :placeholder="$t('lessons.order_placeholder')"
                />
              </div>

              <!-- Is Free -->
              <div class="flex items-center pt-8">
                <input
                  v-model="lessonForm.is_free"
                  type="checkbox"
                  id="is_free"
                  class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                />
                <label for="is_free" class="ml-2 text-sm text-gray-900">
                  {{ $t('lessons.is_free') }}
                </label>
              </div>
            </div>

            <!-- Video URL (if type is video) -->
            <div v-if="lessonForm.type === 'video'">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('lessons.video_url') }} <span class="text-red-500">*</span>
              </label>
              <input
                v-model="lessonForm.video_url"
                type="url"
                :required="lessonForm.type === 'video'"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500"
                :placeholder="$t('lessons.video_url_placeholder')"
              />
              <p class="mt-1 text-xs text-gray-500">{{ $t('lessons.video_url_help') }}</p>
            </div>

            <!-- File Upload (if type is file) -->
            <div v-if="lessonForm.type === 'file'">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('lessons.file_upload') }}
              </label>
              <FileUpload
                v-model="lessonForm.file_url"
                accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.mp4,.avi,.mkv,.mp3,.wav"
                acceptedFormats="PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, ZIP, MP4, AVI, MKV, MP3, WAV"
                :maxSize="100"
                :showUrlInput="true"
                :multiple="true"
                uploadEndpoint="/api/upload/lesson-file"
              />
              <p class="mt-2 text-xs text-gray-500">{{ $t('lessons.file_upload_multiple_help') }}</p>
            </div>

            <!-- Content (for text type) -->
            <div v-if="lessonForm.type === 'text'">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('lessons.content') }}
              </label>
              <QuillEditor
                v-model:content="lessonForm.content"
                contentType="html"
                theme="snow"
                :toolbar="editorToolbar"
                class="bg-white"
                style="min-height: 300px;"
              />
            </div>

            <!-- Additional Settings -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <!-- Is Published -->
              <div class="flex items-center">
                <input
                  v-model="lessonForm.is_published"
                  type="checkbox"
                  id="is_published"
                  class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                />
                <label for="is_published" class="ml-2 text-sm text-gray-900">
                  {{ $t('lessons.publish_immediately') }}
                </label>
              </div>

              <!-- Is Preview Available -->
              <div class="flex items-center">
                <input
                  v-model="lessonForm.is_preview"
                  type="checkbox"
                  id="is_preview"
                  class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                />
                <label for="is_preview" class="ml-2 text-sm text-gray-900">
                  {{ $t('lessons.allow_preview') }}
                </label>
              </div>
            </div>
          </div>

          <!-- Form Actions -->
          <div class="flex justify-end space-x-3 mt-8 pt-6 border-t border-gray-200">
            <button
              type="button"
              @click="closeModal"
              class="px-6 py-2 text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50"
            >
              {{ $t('common.cancel') }}
            </button>
            <button
              type="submit"
              :disabled="saving"
              class="px-6 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 disabled:opacity-50 flex items-center"
            >
              <svg v-if="saving" class="animate-spin h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              {{ saving ? $t('common.saving') : (isEditing ? $t('common.update') : $t('common.create')) }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { confirmDelete } from '@/composables/useSwal'
import { ref, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from '@/composables/useToast'
import { QuillEditor } from '@vueup/vue-quill'
import '@vueup/vue-quill/dist/vue-quill.snow.css'
import api from '@/services/api'
import FileUpload from '@/components/shared/FileUpload.vue'
import Swal from 'sweetalert2'

const props = defineProps<{
  courseId: string | number
}>()

const { t } = useI18n()
const { showToast } = useToast()

const lessons = ref<any[]>([])
const courseQuizzes = ref<any[]>([])
const loading = ref(false)
const saving = ref(false)
const showModal = ref(false)
const isEditing = ref(false)
const editingLesson = ref<any>(null)
const generatingDemo = ref(false)

// Quill editor toolbar
const editorToolbar = [
  ['bold', 'italic', 'underline', 'strike'],
  ['blockquote', 'code-block'],
  [{ 'header': [1, 2, 3, false] }],
  [{ 'list': 'ordered'}, { 'list': 'bullet' }],
  [{ 'direction': 'rtl' }],
  [{ 'color': [] }, { 'background': [] }],
  [{ 'align': [] }],
  ['link', 'image'],
  ['clean']
]

const lessonForm = ref<{
  title: string
  description: string
  content: string
  type: string
  video_url: string
  file_url: string | string[]
  duration_minutes: number
  order_index: number
  is_free: boolean
  is_published: boolean
  is_preview: boolean
  quiz_id: number | null
}>({
  title: '',
  description: '',
  content: '',
  type: 'video',
  video_url: '',
  file_url: [],
  duration_minutes: 0,
  order_index: 0,
  is_free: false,
  is_published: true,
  is_preview: false,
  quiz_id: null
})

// Methods
const loadCourseQuizzes = async () => {
  try {
    const response = await api.get(`/courses/${props.courseId}/quizzes`)
    courseQuizzes.value = response.data?.data || response.data || []
  } catch {
    courseQuizzes.value = []
  }
}

const loadLessons = async () => {
  loading.value = true
  try {
    const response = await api.get(`/courses/${props.courseId}/lessons`)
    lessons.value = response.data?.data || response.data || []
  } catch (error: any) {
    console.error('Failed to load lessons:', error)
    showToast(t('lessons.error_loading'), 'error')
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
      is_free: true,
      is_published: true
    },
    {
      title: 'درس نصي: الأعداد الطبيعية',
      description: '<h3>الأعداد الطبيعية</h3><p>الأعداد الطبيعية هي الأعداد التي نستخدمها في العد:</p><p><strong>1, 2, 3, 4, 5, ...</strong></p><p>خصائص الأعداد الطبيعية:</p><ol><li>تبدأ من الرقم 1</li><li>ليس لها نهاية</li><li>كل عدد أكبر من السابق بمقدار 1</li></ol><h4>أمثلة:</h4><p>عدد التلاميذ في الفصل: 30 تلميذ</p><p>عدد أيام الأسبوع: 7 أيام</p>',
      type: 'text',
      duration_minutes: 20,
      order_index: 2,
      is_free: true,
      is_published: true
    },
    {
      title: 'ملف PDF: جدول الضرب',
      description: '<p>ملف PDF يحتوي على جدول الضرب الكامل من 1 إلى 12</p><p>يمكنك تحميل الملف وطباعته للمراجعة</p>',
      type: 'file',
      duration_minutes: 10,
      file_url: '/files/multiplication-table.pdf',
      order_index: 3,
      is_free: false,
      is_published: true
    },
    {
      title: 'اختبار: جمع وطرح الأعداد',
      description: '<p>اختبار تفاعلي لقياس مدى فهمك لعمليات الجمع والطرح</p><p>يحتوي على 10 أسئلة متنوعة</p>',
      type: 'quiz',
      duration_minutes: 30,
      order_index: 4,
      is_free: false,
      is_published: true
    },
    {
      title: 'درس مباشر: حل المسائل الكلامية',
      description: '<p>درس مباشر عبر الإنترنت لشرح كيفية حل المسائل الكلامية</p><p>سيتم التفاعل المباشر مع المعلم والإجابة على أسئلتكم</p>',
      type: 'live',
      duration_minutes: 45,
      meeting_url: 'https://meet.jit.si/demo-lesson-' + Date.now(),
      order_index: 5,
      is_free: false,
      is_published: true
    },
    {
      title: 'تمارين عملية: حل التمارين',
      description: '<p>مجموعة من التمارين العملية لتطبيق ما تعلمته</p><h4>التمارين تشمل:</h4><ul><li>تمارين على الجمع</li><li>تمارين على الطرح</li><li>تمارين على الضرب</li><li>تمارين على القسمة</li></ul>',
      type: 'assignment',
      duration_minutes: 60,
      order_index: 6,
      is_free: false,
      is_published: true
    }
  ]

  try {
    let successCount = 0
    for (const lesson of demoLessons) {
      try {
        await api.post(`/courses/${props.courseId}/lessons`, lesson)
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

const openCreateModal = () => {
  isEditing.value = false
  editingLesson.value = null
  lessonForm.value = {
    title: '',
    description: '',
    content: '',
    type: 'video',
    video_url: '',
    file_url: [],
    duration_minutes: 0,
    order_index: lessons.value.length + 1,
    is_free: false,
    is_published: true,
    is_preview: false,
    quiz_id: null
  }
  showModal.value = true
}

const openEditModal = (lesson: any) => {
  isEditing.value = true
  editingLesson.value = lesson
  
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
    title: lesson.title || '',
    description: lesson.description || '',
    content: lesson.content || '',
    type: lesson.type || 'video',
    video_url: lesson.video_url || '',
    file_url: fileUrl,
    duration_minutes: lesson.duration_minutes || 0,
    order_index: lesson.order_index || 0,
    is_free: lesson.is_free || false,
    is_published: lesson.is_published !== undefined ? lesson.is_published : true,
    is_preview: lesson.is_preview || false,
    quiz_id: lesson.quiz?.id ?? null
  }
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
  saving.value = true
  try {
    const payload = {
      ...lessonForm.value,
      file_url: normalizeFileUrl(lessonForm.value.file_url)
    }
    
    if (isEditing.value && editingLesson.value) {
      await api.put(`/courses/${props.courseId}/lessons/${editingLesson.value.id}`, payload)
      showToast(t('lessons.lesson_updated'), 'success')
    } else {
      await api.post(`/courses/${props.courseId}/lessons`, payload)
      showToast(t('lessons.lesson_created'), 'success')
    }
    closeModal()
    await loadLessons()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('lessons.error_saving'), 'error')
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
    showToast(error.response?.data?.message || t('lessons.error_deleting'), 'error')
  }
}

onMounted(() => {
  loadLessons()
  loadCourseQuizzes()
})
</script>

