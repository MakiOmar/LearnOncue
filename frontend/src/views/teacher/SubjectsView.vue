<template>
  <div>
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-secondary-900">{{ $t('subjects.my_subjects') }}</h1>
      <p class="mt-2 text-secondary-600">{{ $t('subjects.manage_taught_subjects') }}</p>
    </div>

    <!-- Search and Filters -->
    <div class="card mb-6">
      <div class="flex flex-col md:flex-row gap-4">
        <div class="flex-1">
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="$t('subjects.search_placeholder')"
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
            <h3 class="text-lg font-semibold text-gray-900 mb-1">{{ subject.name }}</h3>
            <p class="text-sm text-gray-600">{{ subject.educational_stage?.name }}</p>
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
              @click="viewStudents(subject)"
              class="text-green-600 hover:text-green-800 p-1"
              :title="$t('subjects.view_students')"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z" />
              </svg>
            </button>
            <button
              @click="viewProgress(subject)"
              class="text-purple-600 hover:text-purple-800 p-1"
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
            <span class="text-gray-600">{{ $t('common.status') }}:</span>
            <span
              :class="subject.is_active ? 'text-green-600' : 'text-red-600'"
              class="font-medium"
            >
              {{ subject.is_active ? $t('common.active') : $t('common.inactive') }}
            </span>
          </div>
          
          <p class="text-sm text-gray-600 line-clamp-2">{{ subject.description || $t('subjects.no_description') }}</p>
        </div>
        
        <div class="border-t border-gray-200 pt-4">
          <div class="grid grid-cols-2 gap-4 text-sm">
            <div class="text-center">
              <div class="text-lg font-semibold text-primary-600">{{ subject.content_count || 0 }}</div>
              <div class="text-gray-600">{{ $t('subjects.content_count') }}</div>
            </div>
            <div class="text-center">
              <div class="text-lg font-semibold text-green-600">{{ subject.students_count || 0 }}</div>
              <div class="text-gray-600">{{ $t('subjects.students_count') }}</div>
            </div>
          </div>
        </div>
        
        <div class="mt-4 pt-4 border-t border-gray-200">
          <div class="flex justify-between text-sm text-gray-600">
            <span>{{ $t('subjects.avg_score') }}: {{ subject.average_score || 0 }}%</span>
            <span>{{ $t('subjects.completion') }}: {{ subject.completion_rate || 0 }}%</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Students Modal -->
    <div v-if="showStudentsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-lg font-semibold">{{ $t('subjects.students_for', { name: selectedSubject?.name }) }}</h3>
          <button
            @click="closeStudentsModal"
            class="text-gray-400 hover:text-gray-600"
          >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
        
        <div v-if="studentsLoading" class="text-center py-8">
          <div class="flex items-center justify-center">
            <svg class="animate-spin h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ $t('subjects.loading_students') }}
          </div>
        </div>
        
        <div v-else class="space-y-3">
          <div
            v-for="student in subjectStudents"
            :key="student.id"
            class="flex items-center justify-between p-3 bg-gray-50 rounded-lg"
          >
            <div class="flex items-center">
              <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center mr-3">
                <span class="text-primary-600 font-semibold text-sm">{{ student.name.charAt(0).toUpperCase() }}</span>
              </div>
              <div>
                <div class="font-medium">{{ student.name }}</div>
                <div class="text-sm text-gray-600">{{ student.email }}</div>
              </div>
            </div>
            <div class="text-right">
              <div class="font-semibold text-green-600">{{ student.progress_score || 0 }}%</div>
              <div class="text-sm text-gray-600">{{ student.completed_content || 0 }} / {{ student.total_content || 0 }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { subjectsAPI, educationalStagesAPI, usersAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'

const { showToast } = useToast()
const { t } = useI18n()

// Reactive data
const subjects = ref<any[]>([])
const stages = ref<any[]>([])
const loading = ref(false)
const studentsLoading = ref(false)
const searchQuery = ref('')
const stageFilter = ref('')
const showStudentsModal = ref(false)
const selectedSubject = ref<any>(null)
const subjectStudents = ref<any[]>([])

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
    const response = await subjectsAPI.getAll({ mine: 1 })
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

const loadSubjectStudents = async (subjectId: number) => {
  try {
    const response = await usersAPI.getStudentsBySubject(subjectId)
    // Handle paginated response structure
    const studentsData = response.data?.data?.data || response.data?.data || []
    subjectStudents.value = Array.isArray(studentsData) ? studentsData : []
  } catch (error: any) {
    showToast(t('subjects.error_loading_students'), 'error')
  }
}

const debounceSearch = () => {
  setTimeout(() => {
    // Search is handled by computed property
  }, 300)
}

const viewContent = (subject: any) => {
  // Navigate to content view with subject filter
  showToast(t('subjects.viewing_content', { name: subject.name }), 'info')
}

const viewStudents = async (subject: any) => {
  selectedSubject.value = subject
  showStudentsModal.value = true
  studentsLoading.value = true
  
  try {
    // Load students enrolled in this subject
    await loadSubjectStudents(subject.id)
  } catch (error: any) {
    showToast(t('subjects.error_loading_students'), 'error')
  } finally {
    studentsLoading.value = false
  }
}

const viewProgress = (subject: any) => {
  // This would show overall progress for the subject
  showToast(t('subjects.progress_coming_soon', { name: subject.name }), 'info')
}

const closeStudentsModal = () => {
  showStudentsModal.value = false
  selectedSubject.value = null
  subjectStudents.value = []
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