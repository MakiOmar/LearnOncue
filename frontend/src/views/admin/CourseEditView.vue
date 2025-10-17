<template>
  <div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <!-- Header -->
      <div class="mb-8">
        <div class="flex items-center justify-between">
          <div>
            <h1 class="text-3xl font-bold text-gray-900">{{ $t('courses.edit_course') }}</h1>
            <p class="mt-2 text-sm text-gray-600">{{ course?.title || $t('courses.loading') }}</p>
          </div>
          <div class="flex space-x-3">
            <router-link
              :to="`/courses/${course?.slug}`"
              target="_blank"
              v-if="course?.slug"
              class="px-4 py-2 text-primary-600 border border-primary-600 rounded-lg hover:bg-primary-50 transition-colors inline-flex items-center"
            >
              <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
              </svg>
              {{ $t('courses.view_course') }}
            </router-link>
            <router-link
              to="/admin/courses"
              class="px-4 py-2 text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
            >
              {{ $t('common.back') }}
            </router-link>
          </div>
        </div>
      </div>

      <!-- Tabs Navigation -->
      <div class="bg-white rounded-t-lg shadow-sm border-b border-gray-200">
        <nav class="flex space-x-4 px-6" aria-label="Tabs">
          <button
            v-for="tab in tabs"
            :key="tab.id"
            @click="activeTab = tab.id"
            :class="[
              activeTab === tab.id
                ? 'border-primary-500 text-primary-600'
                : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
              'whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors flex items-center'
            ]"
          >
            <component :is="tab.icon" class="h-5 w-5 mr-2" />
            {{ tab.label }}
          </button>
        </nav>
      </div>

      <!-- Tab Content -->
      <div class="bg-white rounded-b-lg shadow-sm p-6 min-h-[500px]">
        <!-- Basic Info Tab -->
        <div v-if="activeTab === 'basic'" class="space-y-6">
          <form @submit.prevent="saveCourse">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <!-- Title -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('courses.title') }} <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.title"
                  type="text"
                  required
                  @input="onTitleChange"
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                />
              </div>

              <!-- Slug -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('courses.slug') }} <span class="text-red-500">*</span>
                  <button
                    @click.prevent="toggleSlugEdit"
                    type="button"
                    class="ml-2 text-xs text-primary-600 hover:text-primary-700"
                  >
                    {{ isSlugEditable ? $t('courses.auto_generate') : $t('courses.edit_slug') }}
                  </button>
                </label>
                <input
                  v-model="form.slug"
                  type="text"
                  required
                  :readonly="!isSlugEditable"
                  @input="onSlugManualEdit"
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                  :class="{ 'bg-gray-50': !isSlugEditable }"
                />
                <p class="mt-1 text-xs text-gray-500">
                  {{ $t('courses.slug_preview') }}: <span class="font-mono text-primary-600">{{ slugPreview }}</span>
                </p>
              </div>

              <!-- Description with Rich Editor -->
              <div class="col-span-2 mb-6">
                <div class="flex justify-between items-center mb-2">
                  <label class="block text-sm font-medium text-gray-700">
                    {{ $t('courses.description') }}
                  </label>
                  <div class="flex gap-2">
                    <button
                      type="button"
                      @click="switchDescriptionEditorMode('visual')"
                      :class="[
                        'px-3 py-1 text-xs font-medium rounded transition-colors',
                        descriptionEditorMode === 'visual'
                          ? 'bg-primary-600 text-white'
                          : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                      ]"
                    >
                      <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
                      </svg>
                      {{ $t('courses.visual_editor') }}
                    </button>
                    <button
                      type="button"
                      @click="switchDescriptionEditorMode('code')"
                      :class="[
                        'px-3 py-1 text-xs font-medium rounded transition-colors',
                        descriptionEditorMode === 'code'
                          ? 'bg-primary-600 text-white'
                          : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                      ]"
                    >
                      <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path>
                      </svg>
                      {{ $t('courses.code_editor') }}
                    </button>
                  </div>
                </div>
                
                <!-- Visual Editor -->
                <div v-if="descriptionEditorMode === 'visual'" class="border border-gray-300 rounded-lg overflow-hidden">
                  <QuillEditor
                    :key="`quill-${descriptionEditorKey}`"
                    v-model:content="form.description"
                    contentType="html"
                    theme="snow"
                    :toolbar="editorToolbar"
                    class="min-h-[200px]"
                  />
                </div>
                
                <!-- Code Editor -->
                <div v-else class="border border-gray-300 rounded-lg overflow-hidden">
                  <textarea
                    v-model="form.description"
                    class="w-full min-h-[200px] p-4 font-mono text-sm bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500"
                    :placeholder="$t('courses.html_code_placeholder')"
                  ></textarea>
                </div>
              </div>

              <!-- School Type -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('courses.school_type') }} <span class="text-red-500">*</span>
                </label>
                <select v-model="form.school_type_id" required class="w-full px-4 py-3 border border-gray-300 rounded-lg">
                  <option value="">{{ $t('courses.select_school_type') }}</option>
                  <option v-for="st in schoolTypes" :key="st.id" :value="st.id">
                    {{ getLocalizedSchoolTypeName(st) }}
                  </option>
                </select>
              </div>

              <!-- Educational Stage -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('courses.educational_stage') }} <span class="text-red-500">*</span>
                </label>
                <select v-model="form.educational_stage_id" required :disabled="!form.school_type_id" class="w-full px-4 py-3 border border-gray-300 rounded-lg">
                  <option value="">{{ $t('courses.select_stage') }}</option>
                  <option v-for="stage in educationalStages" :key="stage.id" :value="stage.id">
                    {{ getLocalizedEducationalStageName(stage) }}
                  </option>
                </select>
              </div>

              <!-- Level -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('courses.level') }} <span class="text-red-500">*</span>
                </label>
                <select v-model="form.level_id" required :disabled="!form.educational_stage_id" class="w-full px-4 py-3 border border-gray-300 rounded-lg">
                  <option value="">{{ $t('courses.select_level') }}</option>
                  <option v-for="level in levels" :key="level.id" :value="level.id">
                    {{ getLocalizedLevelName(level) }}
                  </option>
                </select>
              </div>

              <!-- Subject -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('courses.subject') }} <span class="text-red-500">*</span>
                </label>
                <select v-model="form.subject_id" required :disabled="!form.level_id" class="w-full px-4 py-3 border border-gray-300 rounded-lg">
                  <option value="">{{ $t('courses.select_subject') }}</option>
                  <option v-for="subject in subjects" :key="subject.id" :value="subject.id">
                    {{ getLocalizedSubjectName(subject) }}
                  </option>
                </select>
              </div>

              <!-- Language -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('courses.language') }} <span class="text-red-500">*</span>
                </label>
                <select v-model="form.language_code" required class="w-full px-4 py-3 border border-gray-300 rounded-lg">
                  <option value="">{{ $t('courses.select_language') }}</option>
                  <option v-for="language in languages" :key="language.code" :value="language.code">
                    {{ language.flag }} {{ language.native_name }}
                  </option>
                </select>
              </div>

              <!-- Instructor -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('courses.instructor') }} <span class="text-red-500">*</span>
                </label>
                <select v-model="form.instructor_id" required class="w-full px-4 py-3 border border-gray-300 rounded-lg">
                  <option value="">{{ $t('courses.select_instructor') }}</option>
                  <option v-for="instructor in instructors" :key="instructor.id" :value="instructor.id">
                    {{ instructor.name }}
                  </option>
                </select>
              </div>

              <!-- Duration -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('courses.duration_hours') }}
                </label>
                <input v-model="form.duration_hours" type="number" min="0" step="0.5" class="w-full px-4 py-3 border border-gray-300 rounded-lg" />
              </div>

              <!-- Pricing Type -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('courses.pricing_type') }} <span class="text-red-500">*</span>
                </label>
                <select v-model="form.pricing_type" required class="w-full px-4 py-3 border border-gray-300 rounded-lg">
                  <option value="free">{{ $t('courses.free') }}</option>
                  <option value="paid">{{ $t('courses.paid') }}</option>
                  <option value="subscription">{{ $t('courses.subscription') }}</option>
                </select>
              </div>

              <!-- Price -->
              <div v-if="form.pricing_type === 'paid' || form.pricing_type === 'subscription'">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('courses.price') }}
                </label>
                <input v-model="form.price" type="number" min="0" step="0.01" class="w-full px-4 py-3 border border-gray-300 rounded-lg" />
              </div>

              <!-- Status -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('courses.status') }}
                </label>
                <select v-model="form.status" class="w-full px-4 py-3 border border-gray-300 rounded-lg">
                  <option value="draft">{{ $t('courses.draft') }}</option>
                  <option value="published">{{ $t('courses.published') }}</option>
                  <option value="archived">{{ $t('courses.archived') }}</option>
                </select>
              </div>

              <!-- Featured -->
              <div class="flex items-center">
                <input v-model="form.is_featured" type="checkbox" id="is_featured" class="h-4 w-4 text-primary-600 rounded" />
                <label for="is_featured" class="ml-2 text-sm text-gray-900">{{ $t('courses.featured') }}</label>
              </div>
            </div>

            <div class="mt-6 flex justify-end">
              <button
                type="submit"
                :disabled="saving"
                class="px-6 py-3 bg-primary-600 text-white rounded-lg hover:bg-primary-700 disabled:opacity-50 flex items-center"
              >
                <svg v-if="saving" class="animate-spin h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                {{ $t('common.save_changes') }}
              </button>
            </div>
          </form>
        </div>

        <!-- Lessons Tab -->
        <div v-if="activeTab === 'lessons'">
          <LessonsManager :courseId="courseId" />
        </div>

        <!-- Quizzes Tab -->
        <div v-if="activeTab === 'quizzes'">
          <QuizzesManager :courseId="courseId" />
        </div>

        <!-- Prerequisites Tab -->
        <div v-if="activeTab === 'prerequisites'">
          <PrerequisitesManager v-model:prerequisites="form.prerequisites" v-model:requirements="form.learning_objectives" />
        </div>

        <!-- FAQs Tab -->
        <div v-if="activeTab === 'faqs'">
          <FAQsManager v-model:faqs="form.faqs" :courseId="courseId" />
        </div>

        <!-- Media Tab -->
        <div v-if="activeTab === 'media'">
          <MediaManager v-model:thumbnail="form.thumbnail" v-model:cover="form.cover_image" />
        </div>

        <!-- SEO Tab -->
        <div v-if="activeTab === 'seo'">
          <SEOManager v-model="seoData" />
        </div>

        <!-- Settings Tab -->
        <div v-if="activeTab === 'settings'">
          <CourseSettingsManager :courseId="courseId" />
        </div>
      </div>

      <!-- Sticky Save Button (visible on all tabs) -->
      <div class="sticky bottom-0 left-0 right-0 bg-white border-t border-gray-200 shadow-lg rounded-b-lg p-4 mt-6 z-40">
        <div class="flex items-center justify-between">
          <div class="text-sm text-gray-500">
            <span v-if="hasUnsavedChanges" class="flex items-center">
              <svg class="h-4 w-4 mr-1 text-yellow-500" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
              </svg>
              {{ $t('common.unsaved_changes') }}
            </span>
          </div>
          <div class="flex space-x-3">
            <button
              @click="resetForm"
              :disabled="saving || !hasUnsavedChanges"
              class="px-4 py-2 text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
            >
              {{ $t('common.reset') }}
            </button>
            <button
              @click="saveCourse"
              :disabled="saving"
              class="px-6 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 disabled:opacity-50 flex items-center"
            >
              <svg v-if="saving" class="animate-spin h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              {{ saving ? $t('common.saving') : $t('common.save') }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch, nextTick } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useToast } from '@/composables/useToast'
import { QuillEditor } from '@vueup/vue-quill'
import Swal from 'sweetalert2'
import '@vueup/vue-quill/dist/vue-quill.snow.css'
import { optimizedApiService, parallelDataLoaders } from '@/services/optimizedApi'
import { getLocalizedEducationalStageName } from '@/utils/educationalStageUtils'
import { getLocalizedSchoolTypeName } from '@/utils/schoolTypeUtils'
import { getLocalizedLevelName } from '@/utils/levelUtils'
import { getLocalizedSubjectName } from '@/utils/subjectUtils'
import { getLocalizedEducationalPathName } from '@/utils/educationalPathUtils'

// Import tab components (we'll create these)
import LessonsManager from '@/components/course/LessonsManager.vue'
import QuizzesManager from '@/components/course/QuizzesManager.vue'
import PrerequisitesManager from '@/components/course/PrerequisitesManager.vue'
import FAQsManager from '@/components/course/FAQsManager.vue'
import MediaManager from '@/components/course/MediaManager.vue'
import SEOManager from '@/components/course/SEOManager.vue'
import CourseSettingsManager from '@/components/course/CourseSettingsManager.vue'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const { showToast } = useToast()

const courseId = ref(route.params.id)
const course = ref<any>(null)
const saving = ref(false)
const loading = ref(false)
const activeTab = ref('basic')
const descriptionEditorMode = ref<'visual' | 'code'>('visual')
const descriptionContent = ref('')
const descriptionEditorKey = ref(0)

// Data refs
const instructors = ref([])
const allEducationalStages = ref([])
const schoolTypes = ref([])
const allLevels = ref([])
const allSubjects = ref([])
const allEducationalPaths = ref([])
const languages = ref([])

// Slug management
const isSlugEditable = ref(false)
const slugAutoGenerated = ref(false)

// Quill editor toolbar configuration
const editorToolbar = [
  ['bold', 'italic', 'underline', 'strike'],
  ['blockquote', 'code-block'],
  [{ 'header': 1 }, { 'header': 2 }],
  [{ 'list': 'ordered'}, { 'list': 'bullet' }],
  [{ 'script': 'sub'}, { 'script': 'super' }],
  [{ 'indent': '-1'}, { 'indent': '+1' }],
  [{ 'direction': 'rtl' }],
  [{ 'size': ['small', false, 'large', 'huge'] }],
  [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
  [{ 'color': [] }, { 'background': [] }],
  [{ 'font': [] }],
  [{ 'align': [] }],
  ['link', 'image', 'video'],
  ['clean']
]

// Form data
const form = ref({
  title: '',
  slug: '',
  description: '',
  instructor_id: '',
  educational_stage_id: '',
  school_type_id: '',
  level_id: '',
  subject_id: '',
  language_code: '',
  educational_path_ids: [],
  pricing_type: 'free',
  price: 0,
  status: 'draft',
  duration_hours: null,
  is_featured: false,
  thumbnail: '',
  cover_image: '',
  prerequisites: [],
  learning_objectives: [],
  target_audience: [],
  faqs: []
})

const seoData = ref({
  meta_title: '',
  meta_description: '',
  meta_keywords: '',
  og_title: '',
  og_description: '',
  og_image: ''
})

// Tab configuration
const tabs = computed(() => [
  { 
    id: 'basic', 
    label: t('courses.basic_info'),
    icon: 'svg'
  },
  { 
    id: 'lessons', 
    label: t('courses.lessons'),
    icon: 'svg'
  },
  { 
    id: 'quizzes', 
    label: t('courses.quizzes'),
    icon: 'svg'
  },
  { 
    id: 'prerequisites', 
    label: t('courses.prerequisites_requirements'),
    icon: 'svg'
  },
  { 
    id: 'faqs', 
    label: t('courses.faqs'),
    icon: 'svg'
  },
  { 
    id: 'media', 
    label: t('courses.media'),
    icon: 'svg'
  },
  { 
    id: 'seo', 
    label: t('courses.seo'),
    icon: 'svg'
  },
  { 
    id: 'settings', 
    label: t('courses.settings'),
    icon: 'svg'
  }
])

// Track original form data for unsaved changes detection
const originalForm = ref<any>(null)

// Computed property to check for unsaved changes
const hasUnsavedChanges = computed(() => {
  if (!originalForm.value) return false
  return JSON.stringify(form.value) !== JSON.stringify(originalForm.value)
})

// Reset form to original values
const resetForm = () => {
  if (originalForm.value) {
    form.value = JSON.parse(JSON.stringify(originalForm.value))
  }
}

// Computed
const educationalStages = computed(() => {
  if (!form.value.school_type_id) return allEducationalStages.value
  return allEducationalStages.value.filter(stage => 
    stage.school_types?.some((st: any) => st.id === Number(form.value.school_type_id))
  )
})

const levels = computed(() => {
  if (!form.value.educational_stage_id) return []
  return allLevels.value.filter(level => 
    level.educational_stage_id === Number(form.value.educational_stage_id)
  )
})

const subjects = computed(() => {
  if (!form.value.level_id) return []
  return allSubjects.value.filter(subject => {
    if (!subject.levels || !Array.isArray(subject.levels)) return false
    return subject.levels.some(level => level.id === Number(form.value.level_id))
  })
})

const educationalPaths = computed(() => {
  if (!form.value.level_id) return []
  return allEducationalPaths.value.filter(path => {
    if (!path.levels || !Array.isArray(path.levels)) return false
    return path.levels.some(level => level.id === Number(form.value.level_id))
  })
})

const slugPreview = computed(() => {
  if (!form.value.slug) return t('courses.slug_not_set')
  return `${window.location.origin}/courses/${form.value.slug}`
})

// Slug methods
const generateSlug = (text: string): string => {
  return text
    .toLowerCase()
    .trim()
    .replace(/[^\w\s-]/g, '')
    .replace(/\s+/g, '-')
    .replace(/-+/g, '-')
    .replace(/^-+|-+$/g, '')
}

const onTitleChange = () => {
  if (!isSlugEditable.value && slugAutoGenerated.value) {
    form.value.slug = generateSlug(form.value.title)
  }
}

const onSlugManualEdit = () => {
  slugAutoGenerated.value = false
  form.value.slug = generateSlug(form.value.slug)
}

const toggleSlugEdit = () => {
  isSlugEditable.value = !isSlugEditable.value
  if (!isSlugEditable.value) {
    slugAutoGenerated.value = true
    form.value.slug = generateSlug(form.value.title)
  }
}

// Load methods
const loadCourse = async () => {
  loading.value = true
  try {
    const response = await optimizedApiService.courses.getById(courseId.value)
    course.value = response.data || response
    
    // Populate form
    form.value = {
      title: course.value.title || '',
      slug: course.value.slug || '',
      description: course.value.description || '',
      instructor_id: course.value.instructor_id || '',
      educational_stage_id: course.value.educational_stage_id || '',
      school_type_id: course.value.school_type_id || '',
      level_id: course.value.level_id || '',
      subject_id: course.value.subject_id || '',
      language_code: course.value.language_code || '',
      educational_path_ids: course.value.educational_paths?.map((p: any) => p.id) || [],
      pricing_type: course.value.pricing_type || 'free',
      price: course.value.price || 0,
      status: course.value.status || 'draft',
      duration_hours: course.value.duration_hours || null,
      is_featured: course.value.is_featured || false,
      thumbnail: course.value.thumbnail || '',
      cover_image: course.value.cover_image || '',
      prerequisites: course.value.prerequisites || [],
      learning_objectives: course.value.learning_objectives || [],
      target_audience: course.value.target_audience || [],
      faqs: course.value.faqs || []
    }
    
    // Save original form data for change detection
    originalForm.value = JSON.parse(JSON.stringify(form.value))
  } catch (error: any) {
    showToast(t('courses.error_loading_course'), 'error')
    router.push('/admin/courses')
  } finally {
    loading.value = false
  }
}

const loadInstructors = async () => {
  try {
    // Load instructors with caching
    const response = await optimizedApiService.users.getInstructors()
    
    // Extract data from response
    let allUsers = []
    if (response?.data?.data && Array.isArray(response.data.data)) {
      allUsers = response.data.data
    } else if (response?.data && Array.isArray(response.data)) {
      allUsers = response.data
    } else if (Array.isArray(response.data)) {
      allUsers = response.data
    }
    
    // Filter for teachers and school_teachers
    instructors.value = allUsers.filter((user: any) => 
      user && 
      user.id && 
      user.name &&
      (user.role === 'teacher' || user.role === 'school_teacher')
    )
  } catch (error: any) {
    console.error('Failed to load instructors:', error.response?.data || error)
    instructors.value = []
  }
}

const loadEducationalStages = async () => {
  try {
    const response = await optimizedApiService.educational.getEducationalStages()
    allEducationalStages.value = response.data || response || []
  } catch (error) {
    console.error('Failed to load educational stages:', error)
  }
}

const loadSchoolTypes = async () => {
  try {
    const response = await optimizedApiService.educational.getSchoolTypes()
    schoolTypes.value = response.data || response || []
  } catch (error) {
    console.error('Failed to load school types:', error)
  }
}

const loadLevels = async () => {
  try {
    const response = await optimizedApiService.educational.getLevels()
    const data = response.data || response || []
    allLevels.value = Array.isArray(data) ? data : []
  } catch (error) {
    console.error('Failed to load levels:', error)
  }
}

const loadSubjects = async () => {
  try {
    const response = await optimizedApiService.educational.getSubjects()
    const data = response.data || response || []
    allSubjects.value = Array.isArray(data) ? data : []
  } catch (error) {
    console.error('Failed to load subjects:', error)
  }
}

const loadEducationalPaths = async () => {
  try {
    const response = await optimizedApiService.educational.getEducationalPaths()
    const data = response.data || response || []
    allEducationalPaths.value = Array.isArray(data) ? data : []
  } catch (error) {
    console.error('Failed to load educational paths:', error)
  }
}

const loadLanguages = async () => {
  try {
    const response = await optimizedApiService.languages.getLanguages()
    const data = response.data || response || []
    languages.value = Array.isArray(data) ? data : []
  } catch (error) {
    console.error('Failed to load languages:', error)
  }
}

const switchDescriptionEditorMode = async (mode: 'visual' | 'code') => {
  // Store current content before switching
  descriptionContent.value = form.value.description
  descriptionEditorMode.value = mode
  
  // If switching to visual, increment key to force fresh QuillEditor instance
  if (mode === 'visual') {
    descriptionEditorKey.value++
    
    // Wait for next tick and restore content
    await nextTick()
    if (descriptionContent.value && form.value.description !== descriptionContent.value) {
      form.value.description = descriptionContent.value
    }
  }
}

const saveCourse = async () => {
  saving.value = true
  try {
    await optimizedApiService.courses.update(courseId.value, form.value)
    
    // Update original form data after successful save
    originalForm.value = JSON.parse(JSON.stringify(form.value))
    
    // Use SweetAlert2 for success message
    await Swal.fire({
      icon: 'success',
      title: t('common.success'),
      text: t('courses.course_updated_successfully'),
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 3000,
      timerProgressBar: true
    })
    
    await loadCourse()
  } catch (error: any) {
    Swal.fire({
      icon: 'error',
      title: t('common.error'),
      text: error.response?.data?.message || t('courses.error_updating_course'),
      confirmButtonColor: '#dc2626'
    })
  } finally {
    saving.value = false
  }
}

// Lifecycle
onMounted(async () => {
  // Load course data immediately (critical)
  await loadCourse()
  
  // Load filter data in parallel (cached)
  await Promise.all([
    loadInstructors(),
    loadEducationalStages(),
    loadSchoolTypes(),
    loadLevels(),
    loadSubjects(),
    loadEducationalPaths(),
    loadLanguages()
  ])
})
</script>

<style scoped>
/* Fix QuillEditor layout issues */
.ql-editor {
  min-height: 150px !important;
}

.ql-container {
  border: none !important;
}

.ql-toolbar {
  border-bottom: 1px solid #e5e7eb !important;
  border-left: none !important;
  border-right: none !important;
  border-top: none !important;
}

/* Ensure proper spacing for form fields */
.grid > div {
  position: relative;
  z-index: 1;
}
</style>

