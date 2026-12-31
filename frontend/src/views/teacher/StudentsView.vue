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
        </div>
        
        <div class="space-y-3">
          <div class="flex justify-between text-sm">
            <span class="text-gray-600">{{ $t('students.stage') }}:</span>
            <span class="text-gray-900 font-medium">{{ getLocalizedEducationalStageName(student.educational_stage) || $t('users.not_assigned') }}</span>
          </div>
          
          <div class="flex justify-between text-sm">
            <span class="text-gray-600">{{ $t('common.status') }}:</span>
            <span
              :class="student.enrollment_status === 'completed' ? 'text-green-600' : 'text-green-700'"
              class="font-medium"
            >
              {{ student.enrollment_status === 'completed' ? $t('students.completed') : $t('common.active') }}
            </span>
          </div>
        </div>

        <div class="mt-4 space-y-3">
          <div
            v-for="enrollment in student.enrollments || []"
            :key="enrollment.id"
            class="rounded-lg border border-gray-200 p-3"
          >
            <p class="text-sm font-medium text-gray-900">{{ enrollment.course_title }}</p>
            <p class="mt-1 text-xs text-gray-600">
              {{ $t('students.completed_of', { completed: enrollment.lessons_completed || 0, total: enrollment.total_lessons || 0 }) }}
              · {{ Math.round(enrollment.progress_percentage || 0) }}%
            </p>
          </div>
        </div>
        
        <div class="mt-4 pt-4 border-t border-gray-200">
          <div class="grid grid-cols-2 gap-4 text-sm">
            <div class="text-center">
              <div class="text-lg font-semibold text-primary-600">{{ student.lessons_completed || 0 }}</div>
              <div class="text-gray-600">{{ $t('students.completed') }}</div>
            </div>
            <div class="text-center">
              <div class="text-lg font-semibold text-green-600">{{ Math.round(student.progress_percentage || 0) }}%</div>
              <div class="text-gray-600">{{ $t('students.progress_percentage') }}</div>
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

  </div>
</template>

<script setup lang="ts">
import { formatDate } from '@/utils/format'
import { ref, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { educationalStagesAPI, subjectsAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'
import { getLocalizedEducationalStageName } from '@/utils/educationalStageUtils'

const { showToast } = useToast()
const { t } = useI18n()

const students = ref<any[]>([])
const stages = ref<any[]>([])
const subjects = ref<any[]>([])
const loading = ref(false)
const searchQuery = ref('')
const stageFilter = ref('')
const subjectFilter = ref('')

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
    filtered = filtered.filter(student =>
      (student.enrollments || []).some((enrollment: any) => enrollment.subject_id == subjectFilter.value)
    )
  }

  return filtered
})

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
    const stagesData = response.data?.data?.data || response.data?.data || []
    stages.value = Array.isArray(stagesData) ? stagesData : []
  } catch (error: any) {
    showToast(t('subjects.error_loading_stages'), 'error')
  }
}

const loadSubjects = async () => {
  try {
    const response = await subjectsAPI.getAll({ mine: 1 })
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

onMounted(() => {
  loadStudents()
  loadStages()
  loadSubjects()
})
</script>
