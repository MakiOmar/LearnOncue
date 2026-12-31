<template>
  <div>
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-secondary-900">{{ $t('navigation.learning_content') }}</h1>
      <p class="mt-2 text-secondary-600">{{ $t('student_app.learning_content_description') }}</p>
    </div>

    <!-- Search and Filters -->
    <div class="card mb-6">
      <div class="flex flex-col md:flex-row gap-4">
        <div class="flex-1">
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="$t('content.search_content_placeholder')"
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
            @input="debounceSearch"
          />
        </div>
        <div class="flex gap-2">
          <select
            v-model="subjectFilter"
            class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
          >
            <option value="">{{ $t('content.all_subjects') }}</option>
            <option v-for="subject in subjects" :key="subject.id" :value="subject.id">
              {{ subject.name }}
            </option>
          </select>
          <select
            v-model="typeFilter"
            class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
          >
            <option value="">{{ $t('content.all_types') }}</option>
            <option value="lesson">{{ $t('content.lesson') }}</option>
            <option value="quiz">{{ $t('content.quiz') }}</option>
            <option value="assignment">{{ $t('content.assignment') }}</option>
            <option value="video">{{ $t('content.video') }}</option>
            <option value="document">{{ $t('content.document') }}</option>
          </select>
          <select
            v-model="statusFilter"
            class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
          >
            <option value="">{{ $t('student_app.all_status') }}</option>
            <option value="completed">{{ $t('lessons.status_completed') }}</option>
            <option value="in_progress">{{ $t('student_app.in_progress') }}</option>
            <option value="not_started">{{ $t('student_app.not_started') }}</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Content Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div v-if="loading" class="col-span-full">
        <div class="card text-center py-8">
          <div class="flex items-center justify-center">
            <svg class="animate-spin h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ $t('content.loading_content') }}
          </div>
        </div>
      </div>
      
      <div v-else-if="filteredContent.length === 0" class="col-span-full">
        <div class="card text-center py-8">
          <p class="text-gray-500">{{ $t('content.no_content_found') }}</p>
        </div>
      </div>
      
      <div
        v-for="content in filteredContent"
        :key="content.id"
        class="card hover:shadow-lg transition-shadow cursor-pointer"
        @click="openContent(content)"
      >
        <div class="flex justify-between items-start mb-4">
          <div class="flex-1">
            <h3 class="text-lg font-semibold text-gray-900 mb-1">{{ content.title }}</h3>
            <p class="text-sm text-gray-600">{{ content.subject?.name }}</p>
          </div>
          <div class="flex space-x-2">
            <span
              :class="{
                'bg-blue-100 text-blue-800': content.type === 'lesson',
                'bg-green-100 text-green-800': content.type === 'quiz',
                'bg-yellow-100 text-yellow-800': content.type === 'assignment',
                'bg-purple-100 text-purple-800': content.type === 'video',
                'bg-gray-100 text-gray-800': content.type === 'document'
              }"
              class="px-2 py-1 rounded-full text-xs font-medium capitalize"
            >
              {{ content.type }}
            </span>
          </div>
        </div>
        
        <div class="space-y-2 mb-4">
          <p class="text-sm text-gray-600 line-clamp-2">{{ content.description || $t('content.no_description') }}</p>
          
          <div class="flex items-center justify-between text-sm">
            <span class="text-gray-600">{{ $t('student_app.duration_minutes', { duration: content.duration || $t('student_app.not_available') }) }}</span>
            <span class="text-gray-600">{{ $t('student_app.difficulty', { difficulty: content.difficulty || $t('student_app.not_available') }) }}</span>
          </div>
        </div>
        
        <!-- Progress Bar -->
        <div class="mb-4">
          <div class="flex justify-between text-sm text-gray-600 mb-1">
            <span>{{ $t('courses.progress') }}</span>
            <span>{{ content.progress_percentage || 0 }}%</span>
          </div>
          <div class="w-full bg-gray-200 rounded-full h-2">
            <div
              class="bg-green-600 h-2 rounded-full transition-all duration-300"
              :style="{ width: `${content.progress_percentage || 0}%` }"
            ></div>
          </div>
        </div>
        
        <div class="border-t border-gray-200 pt-4">
          <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4 text-sm">
              <span
                :class="{
                  'text-green-600': content.status === 'completed',
                  'text-yellow-600': content.status === 'in_progress',
                  'text-gray-600': content.status === 'not_started'
                }"
                class="font-medium"
              >
                {{ getStatusText(content.status) }}
              </span>
              <span v-if="content.score" class="text-gray-600">
                {{ $t('student_app.score', { score: content.score }) }}
              </span>
            </div>
            <button
              @click.stop="openContent(content)"
              class="text-primary-600 hover:text-primary-800 font-medium text-sm"
            >
              {{ content.status === 'completed' ? $t('student_app.review') : $t('student_app.start') }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Content Viewer Modal -->
    <div v-if="showContentModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-lg font-semibold">{{ selectedContent?.title }}</h3>
          <button
            @click="closeContentModal"
            class="text-gray-400 hover:text-gray-600"
          >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
        
        <div class="space-y-4">
          <!-- Content Info -->
          <div class="flex items-center space-x-4 text-sm text-gray-600">
            <span>{{ selectedContent?.subject?.name }}</span>
            <span>•</span>
            <span>{{ $t('student_app.duration_short', { duration: selectedContent?.duration || $t('student_app.not_available') }) }}</span>
            <span>•</span>
            <span>{{ selectedContent?.difficulty || $t('student_app.not_available') }}</span>
          </div>
          
          <!-- Content Description -->
          <p class="text-gray-700">{{ selectedContent?.description }}</p>
          
          <!-- Content Display -->
          <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
            <div v-if="selectedContent?.content_url" class="mb-4">
              <h4 class="font-semibold mb-2">{{ $t('student_app.external_content') }}</h4>
              <a
                :href="selectedContent.content_url"
                target="_blank"
                class="text-primary-600 hover:text-primary-800 underline"
              >
                {{ $t('student_app.open_external') }}
              </a>
            </div>
            
            <div v-if="selectedContent?.content_text">
              <h4 class="font-semibold mb-2">{{ $t('lessons.content') }}</h4>
              <div class="prose max-w-none">
                {{ selectedContent.content_text }}
              </div>
            </div>
            
            <div v-if="!selectedContent?.content_url && !selectedContent?.content_text" class="text-center py-8">
              <p class="text-gray-500">{{ $t('student_app.preview_unavailable') }}</p>
            </div>
          </div>
          
          <!-- Action Buttons -->
          <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
            <button
              @click="closeContentModal"
              class="px-4 py-2 text-gray-600 border border-gray-300 rounded-md hover:bg-gray-50"
            >
              {{ $t('common.close') }}
            </button>
            <button
              v-if="selectedContent?.status !== 'completed'"
              @click="markAsComplete"
              class="btn btn-primary"
            >
              {{ $t('student_app.mark_as_complete') }}
            </button>
            <button
              v-if="selectedContent?.type === 'quiz'"
              @click="startQuiz"
              class="btn btn-primary"
            >
              {{ $t('courses.start_quiz') }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { contentAPI, subjectsAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useI18n } from 'vue-i18n'

const { showToast } = useToast()
const { t } = useI18n()

// Reactive data
const content = ref<any[]>([])
const subjects = ref<any[]>([])
const loading = ref(false)
const searchQuery = ref('')
const subjectFilter = ref('')
const typeFilter = ref('')
const statusFilter = ref('')
const showContentModal = ref(false)
const selectedContent = ref<any>(null)

// Computed
const filteredContent = computed(() => {
  let filtered = content.value

  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(item => 
      item.title.toLowerCase().includes(query) ||
      item.description?.toLowerCase().includes(query)
    )
  }

  if (subjectFilter.value) {
    filtered = filtered.filter(item => item.subject_id == subjectFilter.value)
  }

  if (typeFilter.value) {
    filtered = filtered.filter(item => item.type === typeFilter.value)
  }

  if (statusFilter.value) {
    filtered = filtered.filter(item => item.status === statusFilter.value)
  }

  return filtered
})

// Methods
const loadContent = async () => {
  loading.value = true
  try {
    const response = await contentAPI.getAll()
    // Handle paginated response structure
    const contentData = response.data?.data?.data || response.data?.data || []
    content.value = Array.isArray(contentData) ? contentData : []
  } catch (error: any) {
    console.error('Error loading content:', error)
    showToast(t('content.error_loading_content') + ': ' + (error.response?.data?.message || error.message), 'error')
    content.value = []
  } finally {
    loading.value = false
  }
}

const loadSubjects = async () => {
  try {
    const response = await subjectsAPI.getAll()
    // Handle paginated response structure
    const subjectsData = response.data?.data?.data || response.data?.data || []
    subjects.value = Array.isArray(subjectsData) ? subjectsData : []
  } catch (error: any) {
    showToast(t('content.error_loading_subjects'), 'error')
  }
}

const debounceSearch = () => {
  setTimeout(() => {
    // Search is handled by computed property
  }, 300)
}

const getStatusText = (status: string) => {
  switch (status) {
    case 'completed': return t('lessons.status_completed')
    case 'in_progress': return t('student_app.in_progress')
    case 'not_started': return t('student_app.not_started')
    default: return t('student_app.not_started')
  }
}

const openContent = (item: any) => {
  selectedContent.value = item
  showContentModal.value = true
}

const closeContentModal = () => {
  showContentModal.value = false
  selectedContent.value = null
}

const markAsComplete = async () => {
  if (!selectedContent.value) return
  
  try {
    // This would update the student's progress
    showToast(t('student_app.content_marked_complete'), 'success')
    closeContentModal()
    loadContent() // Reload to update progress
  } catch (error: any) {
    showToast(t('student_app.error_updating_progress'), 'error')
  }
}

const startQuiz = () => {
  showToast(t('student_app.quiz_coming_soon'), 'info')
}

// Lifecycle
onMounted(() => {
  loadContent()
  loadSubjects()
})
</script>

<style scoped>
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style> 