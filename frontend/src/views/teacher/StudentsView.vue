<template>
  <div>
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-secondary-900">{{ $t('students.my_students') }}</h1>
      <p class="mt-2 text-secondary-600">{{ $t('students.manage_students') }}</p>
    </div>

    <!-- Search and Filters -->
    <div class="card mb-6">
      <div class="flex flex-col md:flex-row gap-4">
        <div class="flex-1">
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="$t('students.search_placeholder')"
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
            @input="debounceSearch"
          />
        </div>
        <div class="flex gap-2">
          <select
            v-model="stageFilter"
            class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
          >
            <option value="">{{ $t('students.all_stages') }}</option>
            <option v-for="stage in stages" :key="stage.id" :value="stage.id">
              {{ stage.name }}
            </option>
          </select>
          <select
            v-model="subjectFilter"
            class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
          >
            <option value="">{{ $t('students.all_subjects') }}</option>
            <option v-for="subject in subjects" :key="subject.id" :value="subject.id">
              {{ subject.name }}
            </option>
          </select>
        </div>
      </div>
    </div>

    <!-- Students Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div v-if="loading" class="col-span-full">
        <div class="card text-center py-8">
          <div class="flex items-center justify-center">
            <svg class="animate-spin h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ $t('students.loading_students') }}
          </div>
        </div>
      </div>
      
      <div v-else-if="filteredStudents.length === 0" class="col-span-full">
        <div class="card text-center py-8">
          <p class="text-gray-500">{{ $t('students.no_students_found') }}</p>
        </div>
      </div>
      
      <div
        v-for="student in filteredStudents"
        :key="student.id"
        class="card hover:shadow-lg transition-shadow"
      >
        <div class="flex items-start justify-between mb-4">
          <div class="flex items-center">
            <div class="w-12 h-12 bg-primary-100 rounded-full flex items-center justify-center mr-3">
              <span class="text-primary-600 font-semibold text-lg">{{ student.name.charAt(0).toUpperCase() }}</span>
            </div>
            <div>
              <h3 class="text-lg font-semibold text-gray-900">{{ student.name }}</h3>
              <p class="text-sm text-gray-600">{{ student.email }}</p>
            </div>
          </div>
          <div class="flex space-x-2">
            <button
              @click="viewProgress(student)"
              class="text-green-600 hover:text-green-800 p-1"
              :title="$t('students.view_progress')"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
              </svg>
            </button>
            <button
              @click="sendMessage(student)"
              class="text-blue-600 hover:text-blue-800 p-1"
              :title="$t('students.send_message')"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
              </svg>
            </button>
          </div>
        </div>
        
        <div class="space-y-3">
          <div class="flex justify-between text-sm">
            <span class="text-gray-600">{{ $t('students.stage') }}:</span>
            <span class="text-gray-900 font-medium">{{ getLocalizedEducationalStageName(student.educational_stage) || $t('users.not_assigned') }}</span>
          </div>
          
          <div class="flex justify-between text-sm">
            <span class="text-gray-600">{{ $t('common.status') }}:</span>
            <span
              :class="student.email_verified_at ? 'text-green-600' : 'text-yellow-600'"
              class="font-medium"
            >
              {{ student.email_verified_at ? $t('common.active') : $t('common.pending') }}
            </span>
          </div>
        </div>
        
        <div class="mt-4 pt-4 border-t border-gray-200">
          <div class="grid grid-cols-2 gap-4 text-sm">
            <div class="text-center">
              <div class="text-lg font-semibold text-primary-600">{{ student.completed_content_count || 0 }}</div>
              <div class="text-gray-600">{{ $t('students.completed') }}</div>
            </div>
            <div class="text-center">
              <div class="text-lg font-semibold text-green-600">{{ student.average_score || 0 }}%</div>
              <div class="text-gray-600">{{ $t('students.average_score') }}</div>
            </div>
          </div>
        </div>
        
        <div class="mt-4">
          <div class="flex justify-between items-center text-sm text-gray-600">
            <span>{{ $t('students.last_active') }}: {{ formatDate(student.last_login_at || student.created_at) }}</span>
            <span>{{ $t('students.joined') }}: {{ formatDate(student.created_at) }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Progress Modal -->
    <div v-if="showProgressModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-lg font-semibold">{{ $t('students.progress_for', { name: selectedStudent?.name }) }}</h3>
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
            {{ $t('students.loading_progress') }}
          </div>
        </div>
        
        <div v-else class="space-y-6">
          <!-- Overall Progress -->
          <div class="card">
            <h4 class="font-semibold mb-3">{{ $t('students.overall_progress') }}</h4>
            <div class="grid grid-cols-3 gap-4 text-center">
              <div>
                <div class="text-2xl font-bold text-primary-600">{{ overallProgress.total_content || 0 }}</div>
                <div class="text-sm text-gray-600">{{ $t('students.total_content') }}</div>
              </div>
              <div>
                <div class="text-2xl font-bold text-green-600">{{ overallProgress.completed_content || 0 }}</div>
                <div class="text-sm text-gray-600">{{ $t('students.completed') }}</div>
              </div>
              <div>
                <div class="text-2xl font-bold text-blue-600">{{ overallProgress.average_score || 0 }}%</div>
                <div class="text-sm text-gray-600">{{ $t('students.average_score') }}</div>
              </div>
            </div>
          </div>
          
          <!-- Subject Progress -->
          <div class="card">
            <h4 class="font-semibold mb-3">{{ $t('students.subject_progress') }}</h4>
            <div class="space-y-3">
              <div
                v-for="subject in subjectProgress"
                :key="subject.id"
                class="flex items-center justify-between p-3 bg-gray-50 rounded-lg"
              >
                <div>
                  <div class="font-medium">{{ subject.name }}</div>
                  <div class="text-sm text-gray-600">{{ $t('students.completed_of', { completed: subject.completed_content || 0, total: subject.total_content || 0 }) }}</div>
                </div>
                <div class="text-right">
                  <div class="font-semibold text-green-600">{{ subject.average_score || 0 }}%</div>
                  <div class="text-sm text-gray-600">{{ $t('students.average') }}</div>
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
                  <div class="text-sm text-gray-600">{{ activity.subject_name }}</div>
                </div>
                <div class="text-right">
                  <div class="font-semibold" :class="activity.score >= 70 ? 'text-green-600' : 'text-red-600'">
                    {{ activity.score || 'N/A' }}%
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
import { formatDate } from '@/utils/format'
import { ref, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { usersAPI, educationalStagesAPI, subjectsAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'
import { getLocalizedEducationalStageName } from '@/utils/educationalStageUtils'

const { showToast } = useToast()
const { t } = useI18n()

// Reactive data
const students = ref<any[]>([])
const stages = ref<any[]>([])
const subjects = ref<any[]>([])
const loading = ref(false)
const progressLoading = ref(false)
const searchQuery = ref('')
const stageFilter = ref('')
const subjectFilter = ref('')
const showProgressModal = ref(false)
const selectedStudent = ref<any>(null)
const overallProgress = ref<any>({})
const subjectProgress = ref<any[]>([])
const recentActivity = ref<any[]>([])

// Computed
const filteredStudents = computed(() => {
  let filtered = students.value

  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(student => 
      student.name.toLowerCase().includes(query) ||
      student.email.toLowerCase().includes(query)
    )
  }

  if (stageFilter.value) {
    filtered = filtered.filter(student => student.educational_stage_id == stageFilter.value)
  }

  if (subjectFilter.value) {
    // This would need to be implemented based on student-subject relationships
    // For now, we'll show all students
  }

  return filtered
})

// Methods
const loadStudents = async () => {
  loading.value = true
  try {
    const response = await (await import('@/services/api')).default.get('/dashboard/teacher-students')
    const studentsData = response.data?.data?.data || response.data?.data || []
    students.value = Array.isArray(studentsData) ? studentsData : []
  } catch (error: any) {
    showToast(t('students.error_loading_students'), 'error')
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

const loadSubjects = async () => {
  try {
    const response = await subjectsAPI.getAll()
    // Handle paginated response structure
    const subjectsData = response.data?.data?.data || response.data?.data || []
    subjects.value = Array.isArray(subjectsData) ? subjectsData : []
  } catch (error: any) {
    showToast(t('subjects.error_loading_subjects'), 'error')
  }
}

const debounceSearch = () => {
  setTimeout(() => {
    // Search is handled by computed property
  }, 300)
}


const viewProgress = async (student: any) => {
  selectedStudent.value = student
  showProgressModal.value = true
  progressLoading.value = true
  
  try {
    // Load student progress data
    // This would need to be implemented in the backend
    // For now, we'll simulate the data
    await new Promise(resolve => setTimeout(resolve, 1000))
    
    overallProgress.value = {
      total_content: 25,
      completed_content: 18,
      average_score: 85
    }
    
    subjectProgress.value = [
      { id: 1, name: 'Mathematics', completed_content: 8, total_content: 10, average_score: 92 },
      { id: 2, name: 'Science', completed_content: 6, total_content: 8, average_score: 78 },
      { id: 3, name: 'English', completed_content: 4, total_content: 7, average_score: 85 }
    ]
    
    recentActivity.value = [
      { id: 1, content_title: 'Algebra Basics', subject_name: 'Mathematics', score: 95, completed_at: new Date().toISOString() },
      { id: 2, content_title: 'Chemical Reactions', subject_name: 'Science', score: 88, completed_at: new Date(Date.now() - 86400000).toISOString() },
      { id: 3, content_title: 'Grammar Review', subject_name: 'English', score: 92, completed_at: new Date(Date.now() - 172800000).toISOString() }
    ]
  } catch (error: any) {
    showToast(t('students.error_loading_progress'), 'error')
  } finally {
    progressLoading.value = false
  }
}

const sendMessage = (student: any) => {
  // This would open a messaging interface
  showToast(t('students.messaging_coming_soon', { name: student.name }), 'info')
}

const closeProgressModal = () => {
  showProgressModal.value = false
  selectedStudent.value = null
  overallProgress.value = {}
  subjectProgress.value = []
  recentActivity.value = []
}

// Lifecycle
onMounted(() => {
  loadStudents()
  loadStages()
  loadSubjects()
})
</script> 