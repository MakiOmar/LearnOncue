<template>
  <div>
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-secondary-900">{{ $t('subjects.my_subjects') }}</h1>
      <p class="mt-2 text-secondary-600">{{ $t('student_app.my_subjects_description') }}</p>
    </div>

    <!-- Search and Filters -->
    <div class="card mb-6">
      <div class="flex flex-col md:flex-row gap-4">
        <div class="flex-1">
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="$t('subjects.search_subjects_placeholder')"
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
            @input="debounceSearch"
          />
        </div>
        <div class="flex gap-2">
          <select
            v-model="stageFilter"
            class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
          >
            <option value="">{{ $t('subjects.all_stages') }}</option>
            <option v-for="stage in stages" :key="stage.id" :value="stage.id">
              {{ stage.name }}
            </option>
          </select>
        </div>
      </div>
    </div>

    <!-- Subjects Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div v-if="loading" class="col-span-full">
        <div class="card text-center py-8">
          <div class="flex items-center justify-center">
            <svg class="animate-spin h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ $t('subjects.loading_subjects') }}
          </div>
        </div>
      </div>
      
      <div v-else-if="filteredSubjects.length === 0" class="col-span-full">
        <div class="card text-center py-8">
          <p class="text-gray-500">{{ $t('subjects.no_subjects_found') }}</p>
        </div>
      </div>
      
      <div
        v-for="subject in filteredSubjects"
        :key="subject.id"
        class="card hover:shadow-lg transition-shadow"
      >
        <div class="flex justify-between items-start mb-4">
          <div class="flex-1">
            <h3 class="text-lg font-semibold text-gray-900 mb-1">{{ getLocalizedSubjectName(subject) }}</h3>
            <p class="text-sm text-gray-600">{{ getLocalizedEducationalStageName(subject.educational_stage) }}</p>
          </div>
          <div class="flex space-x-2">
            <button
              @click="viewContent(subject)"
              class="text-blue-600 hover:text-blue-800 p-1"
              :title="$t('subjects.view_content')"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
              </svg>
            </button>
            <button
              @click="viewProgress(subject)"
              class="text-green-600 hover:text-green-800 p-1"
              :title="$t('subjects.view_progress')"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
              </svg>
            </button>
          </div>
        </div>
        
        <div class="space-y-3 mb-4">
          <div class="flex justify-between text-sm">
            <span class="text-gray-600">{{ $t('subjects.subject_code') }}:</span>
            <span class="text-gray-900 font-mono">{{ subject.code }}</span>
          </div>
          
          <div class="flex justify-between text-sm">
            <span class="text-gray-600">{{ $t('users.teacher') }}:</span>
            <span class="text-gray-900">{{ subject.teacher?.name || $t('users.not_assigned') }}</span>
          </div>
          
          <p class="text-sm text-gray-600 line-clamp-2">{{ subject.description || $t('subjects.no_description') }}</p>
        </div>
        
        <!-- Progress Bar -->
        <div class="mb-4">
          <div class="flex justify-between text-sm text-gray-600 mb-1">
            <span>{{ $t('students.overall_progress') }}</span>
            <span>{{ subject.progress_percentage || 0 }}%</span>
          </div>
          <div class="w-full bg-gray-200 rounded-full h-2">
            <div
              class="bg-green-600 h-2 rounded-full transition-all duration-300"
              :style="{ width: `${subject.progress_percentage || 0}%` }"
            ></div>
          </div>
        </div>
        
        <div class="border-t border-gray-200 pt-4">
          <div class="grid grid-cols-3 gap-4 text-sm">
            <div class="text-center">
              <div class="text-lg font-semibold text-primary-600">{{ subject.total_content || 0 }}</div>
              <div class="text-gray-600">{{ $t('student_app.total') }}</div>
            </div>
            <div class="text-center">
              <div class="text-lg font-semibold text-green-600">{{ subject.completed_content || 0 }}</div>
              <div class="text-gray-600">{{ $t('students.completed') }}</div>
            </div>
            <div class="text-center">
              <div class="text-lg font-semibold text-blue-600">{{ subject.average_score || 0 }}%</div>
              <div class="text-gray-600">{{ $t('student_app.average') }}</div>
            </div>
          </div>
        </div>
        
        <div class="mt-4 pt-4 border-t border-gray-200">
          <div class="flex justify-between text-sm text-gray-600">
            <span>{{ $t('student_app.last_activity', { date: formatDate(subject.last_activity) }) }}</span>
            <span>{{ $t('student_app.enrolled_on', { date: formatDate(subject.enrolled_at) }) }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Progress Modal -->
    <div v-if="showProgressModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-lg font-semibold">{{ $t('student_app.subject_progress_named', { name: selectedSubject?.name }) }}</h3>
          <button
            @click="closeProgressModal"
            class="text-gray-400 hover:text-gray-600"
          >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
        
        <div v-if="progressLoading" class="text-center py-8">
          <div class="flex items-center justify-center">
            <svg class="animate-spin h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ $t('student_app.loading_progress') }}
          </div>
        </div>
        
        <div v-else class="space-y-6">
          <!-- Overall Progress -->
          <div class="card">
            <h4 class="font-semibold mb-3">{{ $t('students.overall_progress') }}</h4>
            <div class="grid grid-cols-3 gap-4 text-center">
              <div>
                <div class="text-2xl font-bold text-primary-600">{{ subjectProgress.total_content || 0 }}</div>
                <div class="text-sm text-gray-600">{{ $t('students.total_content') }}</div>
              </div>
              <div>
                <div class="text-2xl font-bold text-green-600">{{ subjectProgress.completed_content || 0 }}</div>
                <div class="text-sm text-gray-600">{{ $t('students.completed') }}</div>
              </div>
              <div>
                <div class="text-2xl font-bold text-blue-600">{{ subjectProgress.average_score || 0 }}%</div>
                <div class="text-sm text-gray-600">{{ $t('progress.average_score') }}</div>
              </div>
            </div>
          </div>
          
          <!-- Content Types Progress -->
          <div class="card">
            <h4 class="font-semibold mb-3">{{ $t('student_app.content_types_progress') }}</h4>
            <div class="space-y-3">
              <div
                v-for="type in contentTypesProgress"
                :key="type.type"
                class="flex items-center justify-between p-3 bg-gray-50 rounded-lg"
              >
                <div>
                  <div class="font-medium capitalize">{{ type.type }}</div>
                  <div class="text-sm text-gray-600">{{ $t('students.completed_of', { completed: type.completed || 0, total: type.total || 0 }) }}</div>
                </div>
                <div class="text-right">
                  <div class="font-semibold text-green-600">{{ type.average_score || 0 }}%</div>
                  <div class="text-sm text-gray-600">{{ $t('student_app.average') }}</div>
                </div>
              </div>
            </div>
          </div>
          
          <!-- Recent Activity -->
          <div class="card">
            <h4 class="font-semibold mb-3">{{ $t('students.recent_activity') }}</h4>
            <div class="space-y-2">
              <div
                v-for="activity in recentActivity"
                :key="activity.id"
                class="flex items-center justify-between py-2 border-b border-gray-100 last:border-b-0"
              >
                <div>
                  <div class="font-medium">{{ activity.content_title }}</div>
                  <div class="text-sm text-gray-600">{{ activity.type }}</div>
                </div>
                <div class="text-right">
                  <div class="font-semibold" :class="activity.score >= 70 ? 'text-green-600' : 'text-red-600'">
                    {{ activity.score || $t('student_app.not_available') }}%
                  </div>
                  <div class="text-sm text-gray-600">{{ formatDate(activity.completed_at) }}</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { subjectsAPI, educationalStagesAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'
import { getLocalizedSubjectName } from '@/utils/subjectUtils'
import { getLocalizedEducationalStageName } from '@/utils/educationalStageUtils'
import { useI18n } from 'vue-i18n'

const { showToast } = useToast()
const { t } = useI18n()

// Reactive data
const subjects = ref<any[]>([])
const stages = ref<any[]>([])
const loading = ref(false)
const progressLoading = ref(false)
const searchQuery = ref('')
const stageFilter = ref('')
const showProgressModal = ref(false)
const selectedSubject = ref<any>(null)
const subjectProgress = ref<any>({})
const contentTypesProgress = ref<any[]>([])
const recentActivity = ref<any[]>([])

// Computed
const filteredSubjects = computed(() => {
  let filtered = subjects.value

  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(subject => 
      subject.name.toLowerCase().includes(query) ||
      subject.code.toLowerCase().includes(query) ||
      subject.description?.toLowerCase().includes(query)
    )
  }

  if (stageFilter.value) {
    filtered = filtered.filter(subject => subject.educational_stage_id == stageFilter.value)
  }

  return filtered
})

// Methods
const loadSubjects = async () => {
  loading.value = true
  try {
    const response = await subjectsAPI.getAll()
    // Handle paginated response structure
    const subjectsData = response.data?.data?.data || response.data?.data || []
    subjects.value = Array.isArray(subjectsData) ? subjectsData : []
  } catch (error: any) {
    showToast(t('subjects.error_loading_subjects'), 'error')
  } finally {
    loading.value = false
  }
}

const loadStages = async () => {
  try {
    const response = await educationalStagesAPI.getAll()
    // Handle paginated response structure
    const stagesData = response.data?.data?.data || response.data?.data || []
    stages.value = Array.isArray(stagesData) ? stagesData : []
  } catch (error: any) {
    showToast(t('subjects.error_loading_stages'), 'error')
  }
}

const debounceSearch = () => {
  setTimeout(() => {
    // Search is handled by computed property
  }, 300)
}

const formatDate = (dateString: string) => {
  if (!dateString) return t('student_app.not_available')
  return new Date(dateString).toLocaleDateString()
}

const viewContent = (subject: any) => {
  // Navigate to content view with subject filter
  showToast(t('subjects.viewing_content_for', { name: subject.name }), 'info')
}

const viewProgress = async (subject: any) => {
  selectedSubject.value = subject
  showProgressModal.value = true
  progressLoading.value = true
  
  try {
    // Load detailed progress data for this subject
    await new Promise(resolve => setTimeout(resolve, 1000))
    
    subjectProgress.value = {
      total_content: 15,
      completed_content: 12,
      average_score: 87
    }
    
    contentTypesProgress.value = [
      { type: 'lesson', completed: 8, total: 10, average_score: 92 },
      { type: 'quiz', completed: 3, total: 3, average_score: 88 },
      { type: 'assignment', completed: 1, total: 2, average_score: 85 }
    ]
    
    recentActivity.value = [
      { id: 1, content_title: 'Algebra Basics Quiz', type: 'quiz', score: 95, completed_at: new Date().toISOString() },
      { id: 2, content_title: 'Linear Equations Lesson', type: 'lesson', score: 90, completed_at: new Date(Date.now() - 86400000).toISOString() },
      { id: 3, content_title: 'Problem Solving Assignment', type: 'assignment', score: 85, completed_at: new Date(Date.now() - 172800000).toISOString() }
    ]
  } catch (error: any) {
    showToast(t('student_app.error_loading_subject_progress'), 'error')
  } finally {
    progressLoading.value = false
  }
}

const closeProgressModal = () => {
  showProgressModal.value = false
  selectedSubject.value = null
  subjectProgress.value = {}
  contentTypesProgress.value = []
  recentActivity.value = []
}

// Lifecycle
onMounted(() => {
  loadSubjects()
  loadStages()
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