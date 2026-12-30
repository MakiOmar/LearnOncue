<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
      <div>
        <h1 class="text-3xl font-bold text-secondary-900">{{ $t('navigation.classes_management') }}</h1>
        <p class="mt-2 text-secondary-600">{{ $t('classes.description') }}</p>
      </div>
      <button
        @click="openCreateModal"
        class="btn-primary"
      >
        <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
        </svg>
        {{ $t('classes.add_class') }}
      </button>
    </div>

    <!-- Filters -->
    <div class="bg-white p-6 rounded-lg shadow-sm border border-secondary-200">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
          <label class="block text-sm font-medium text-secondary-700 mb-2">
            {{ $t('classes.filter_by_stage') }}
          </label>
          <select
            v-model="filters.educational_stage_id"
            @change="loadClasses"
            class="form-select"
          >
            <option value="">{{ $t('classes.all_stages') }}</option>
            <option
              v-for="stage in educationalStages"
              :key="stage.id"
              :value="stage.id"
            >
              {{ stage.name }}
            </option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-secondary-700 mb-2">
            {{ $t('classes.filter_by_semester') }}
          </label>
          <select
            v-model="filters.semester_id"
            @change="loadClasses"
            class="form-select"
          >
            <option value="">{{ $t('classes.all_semesters') }}</option>
            <option
              v-for="semester in semesters"
              :key="semester.id"
              :value="semester.id"
            >
              {{ semester.name }}
            </option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-secondary-700 mb-2">
            {{ $t('classes.filter_by_required') }}
          </label>
          <select
            v-model="filters.is_required"
            @change="loadClasses"
            class="form-select"
          >
            <option value="">{{ $t('classes.all_classes') }}</option>
            <option value="true">{{ $t('classes.required_only') }}</option>
            <option value="false">{{ $t('classes.optional_only') }}</option>
          </select>
        </div>

        <div class="flex items-end">
          <button
            @click="clearFilters"
            class="btn-outline w-full"
          >
            {{ $t('common.clear_filters') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Classes Table -->
    <div class="bg-white rounded-lg shadow-sm border border-secondary-200">
      <div class="px-6 py-4 border-b border-secondary-200">
        <h3 class="text-lg font-medium text-secondary-900">
          {{ $t('classes.classes_list') }}
        </h3>
      </div>

      <div v-if="loading" class="p-6 text-center">
        <div class="inline-flex items-center">
          <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-primary-600" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          {{ $t('common.loading') }}
        </div>
      </div>

      <div v-else-if="classes.length === 0" class="p-6 text-center text-secondary-500">
        {{ $t('classes.no_classes_found') }}
      </div>

      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-secondary-200">
          <thead class="bg-secondary-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-secondary-500 uppercase tracking-wider">
                {{ $t('classes.subject') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-secondary-500 uppercase tracking-wider">
                {{ $t('classes.educational_stage') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-secondary-500 uppercase tracking-wider">
                {{ $t('classes.semester') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-secondary-500 uppercase tracking-wider">
                {{ $t('classes.path') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-secondary-500 uppercase tracking-wider">
                {{ $t('classes.required') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-secondary-500 uppercase tracking-wider">
                {{ $t('classes.sort_order') }}
              </th>
              <th class="px-6 py-3 text-right text-xs font-medium text-secondary-500 uppercase tracking-wider">
                {{ $t('common.actions') }}
              </th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-secondary-200">
            <tr v-for="classItem in classes" :key="classItem.id" class="hover:bg-secondary-50">
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm font-medium text-secondary-900">
                  {{ getLocalizedSubjectName(classItem.subject) || '-' }}
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-secondary-900">
                  {{ getLocalizedEducationalStageName(classItem.educational_stage) || '-' }}
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-secondary-900">
                  {{ classItem.semester?.name || '-' }}
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-secondary-900">
                  {{ classItem.path?.name || '-' }}
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span
                  :class="classItem.is_required ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'"
                  class="inline-flex px-2 py-1 text-xs font-semibold rounded-full"
                >
                  {{ classItem.is_required ? $t('classes.required') : $t('classes.optional') }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-secondary-900">
                {{ classItem.sort_order }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                <div class="flex justify-end space-x-2">
                  <button
                    @click="openEditModal(classItem)"
                    class="text-primary-600 hover:text-primary-900"
                  >
                    {{ $t('common.edit') }}
                  </button>
                  <button
                    @click="deleteClass(classItem)"
                    class="text-red-600 hover:text-red-900"
                  >
                    {{ $t('common.delete') }}
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Create/Edit Modal -->
    <div
      v-if="showModal"
      class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
      @click.self="closeModal"
    >
      <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <div class="px-6 py-4 border-b border-secondary-200">
          <h3 class="text-lg font-medium text-secondary-900">
            {{ isEditing ? $t('classes.edit_class') : $t('classes.add_class') }}
          </h3>
        </div>

        <form @submit.prevent="saveClass" class="p-6 space-y-4">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-secondary-700 mb-2">
                {{ $t('classes.subject') }} <span class="text-red-500">*</span>
              </label>
              <select
                v-model="form.subject_id"
                required
                class="form-select"
                :class="{ 'border-red-500': errors.subject_id }"
              >
                <option value="">{{ $t('classes.select_subject') }}</option>
                <option
                  v-for="subject in availableSubjects"
                  :key="subject.id"
                  :value="subject.id"
                >
                  {{ subject.name }}
                </option>
              </select>
              <p v-if="errors.subject_id" class="mt-1 text-sm text-red-600">{{ errors.subject_id }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-secondary-700 mb-2">
                {{ $t('classes.educational_stage') }} <span class="text-red-500">*</span>
              </label>
              <select
                v-model="form.educational_stage_id"
                required
                @change="loadAvailableOptions"
                class="form-select"
                :class="{ 'border-red-500': errors.educational_stage_id }"
              >
                <option value="">{{ $t('classes.select_stage') }}</option>
                <option
                  v-for="stage in educationalStages"
                  :key="stage.id"
                  :value="stage.id"
                >
                  {{ stage.name }}
                </option>
              </select>
              <p v-if="errors.educational_stage_id" class="mt-1 text-sm text-red-600">{{ errors.educational_stage_id }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-secondary-700 mb-2">
                {{ $t('classes.semester') }}
              </label>
              <select
                v-model="form.semester_id"
                class="form-select"
                :class="{ 'border-red-500': errors.semester_id }"
              >
                <option value="">{{ $t('classes.select_semester') }}</option>
                <option
                  v-for="semester in availableSemesters"
                  :key="semester.id"
                  :value="semester.id"
                >
                  {{ semester.name }}
                </option>
              </select>
              <p v-if="errors.semester_id" class="mt-1 text-sm text-red-600">{{ errors.semester_id }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-secondary-700 mb-2">
                {{ $t('classes.path') }}
              </label>
              <select
                v-model="form.path_id"
                class="form-select"
                :class="{ 'border-red-500': errors.path_id }"
              >
                <option value="">{{ $t('classes.select_path') }}</option>
                <option
                  v-for="path in availablePaths"
                  :key="path.id"
                  :value="path.id"
                >
                  {{ path.name }}
                </option>
              </select>
              <p v-if="errors.path_id" class="mt-1 text-sm text-red-600">{{ errors.path_id }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-secondary-700 mb-2">
                {{ $t('classes.sort_order') }}
              </label>
              <input
                v-model.number="form.sort_order"
                type="number"
                min="0"
                class="form-input"
                :class="{ 'border-red-500': errors.sort_order }"
              />
              <p v-if="errors.sort_order" class="mt-1 text-sm text-red-600">{{ errors.sort_order }}</p>
            </div>

            <div class="flex items-center">
              <input
                v-model="form.is_required"
                type="checkbox"
                class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-secondary-300 rounded"
              />
              <label class="ml-2 block text-sm text-secondary-900">
                {{ $t('classes.required_subject') }}
              </label>
            </div>
          </div>

          <div class="flex justify-end space-x-3 pt-4">
            <button
              type="button"
              @click="closeModal"
              class="btn-outline"
            >
              {{ $t('common.cancel') }}
            </button>
            <button
              type="submit"
              :disabled="saving"
              class="btn-primary"
            >
              <span v-if="saving" class="inline-flex items-center">
                <svg class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                {{ $t('common.saving') }}
              </span>
              <span v-else>
                {{ isEditing ? $t('common.update') : $t('common.create') }}
              </span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { confirmDelete } from '@/composables/useSwal'
import { ref, onMounted, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from '@/composables/useToast'
import { apiService, semestersAPI } from '@/services/api'
import { getLocalizedSubjectName } from '@/utils/subjectUtils'
import { getLocalizedEducationalStageName } from '@/utils/educationalStageUtils'

const { t } = useI18n()
const { showToast } = useToast()

// Reactive data
const loading = ref(false)
const saving = ref(false)
const showModal = ref(false)
const isEditing = ref(false)
const classes = ref([])
const educationalStages = ref([])
const semesters = ref([])
const availableSubjects = ref([])
const availableSemesters = ref([])
const availablePaths = ref([])

// Filters
const filters = ref({
  educational_stage_id: '',
  semester_id: '',
  is_required: ''
})

// Form data
const form = ref({
  id: null,
  subject_id: '',
  educational_stage_id: '',
  semester_id: '',
  path_id: '',
  is_required: false,
  sort_order: 0
})

// Form errors
const errors = ref({})

// Computed
const currentClass = computed(() => isEditing.value ? classes.value.find(c => c.id === form.value.id) : null)

// Methods
const loadClasses = async () => {
  loading.value = true
  try {
    const params = new URLSearchParams()
    if (filters.value.educational_stage_id) {
      params.append('educational_stage_id', filters.value.educational_stage_id)
    }
    if (filters.value.semester_id) {
      params.append('semester_id', filters.value.semester_id)
    }
    if (filters.value.is_required !== '') {
      params.append('is_required', filters.value.is_required)
    }

    const response = await apiService.get(`/subject-classes?${params.toString()}`)
    classes.value = response.data
  } catch (error) {
    showToast(t('common.error_loading_data'), 'error')
  } finally {
    loading.value = false
  }
}

const loadEducationalStages = async () => {
  try {
    const response = await apiService.get('/educational-stages')
    educationalStages.value = response.data
  } catch (error) {
    showToast(t('common.error_loading_data'), 'error')
  }
}

const loadSemesters = async () => {
  try {
    const response = await semestersAPI.getAll()
    semesters.value = response.data
  } catch (error) {
    showToast(t('common.error_loading_data'), 'error')
  }
}

const loadAvailableOptions = async () => {
  if (!form.value.educational_stage_id) return

  try {
    const [subjectsResponse, semestersResponse, pathsResponse] = await Promise.all([
      apiService.get(`/subject-classes/available-subjects/${form.value.educational_stage_id}`),
      apiService.get(`/subject-classes/available-semesters/${form.value.educational_stage_id}`),
      apiService.get(`/subject-classes/available-paths/${form.value.educational_stage_id}`)
    ])

    availableSubjects.value = subjectsResponse.data
    availableSemesters.value = semestersResponse.data
    availablePaths.value = pathsResponse.data
  } catch (error) {
    showToast(t('common.error_loading_data'), 'error')
  }
}

const openCreateModal = () => {
  isEditing.value = false
  showModal.value = true
  resetForm()
}

const openEditModal = (classItem: any) => {
  isEditing.value = true
  showModal.value = true
  form.value = {
    id: classItem.id,
    subject_id: classItem.subject_id,
    educational_stage_id: classItem.educational_stage_id,
    semester_id: classItem.semester_id || '',
    path_id: classItem.path_id || '',
    is_required: classItem.is_required,
    sort_order: classItem.sort_order
  }
  loadAvailableOptions()
}

const closeModal = () => {
  showModal.value = false
  resetForm()
  errors.value = {}
}

const resetForm = () => {
  form.value = {
    id: null,
    subject_id: '',
    educational_stage_id: '',
    semester_id: '',
    path_id: '',
    is_required: false,
    sort_order: 0
  }
  availableSubjects.value = []
  availableSemesters.value = []
  availablePaths.value = []
}

const saveClass = async () => {
  saving.value = true
  errors.value = {}

  try {
    const data = {
      subject_id: form.value.subject_id,
      educational_stage_id: form.value.educational_stage_id,
      semester_id: form.value.semester_id || null,
      path_id: form.value.path_id || null,
      is_required: form.value.is_required,
      sort_order: form.value.sort_order
    }

    if (isEditing.value) {
      await apiService.put(`/subject-classes/${form.value.id}`, data)
      showToast(t('classes.class_updated_successfully'), 'success')
    } else {
      await apiService.post('/subject-classes', data)
      showToast(t('classes.class_created_successfully'), 'success')
    }

    closeModal()
    loadClasses()
  } catch (error) {
    if (error.response?.status === 422) {
      errors.value = error.response.data.errors || {}
    } else {
      showToast(t('common.error_saving_data'), 'error')
    }
  } finally {
    saving.value = false
  }
}

const deleteClass = async (classItem: any) => {
  if (!(await confirmDelete(classItem.name || ''))) return

  try {
    await apiService.delete(`/subject-classes/${classItem.id}`)
    showToast(t('classes.class_deleted_successfully'), 'success')
    loadClasses()
  } catch (error) {
    showToast(t('common.error_deleting_data'), 'error')
  }
}

const clearFilters = () => {
  filters.value = {
    educational_stage_id: '',
    semester_id: '',
    is_required: ''
  }
  loadClasses()
}

// Lifecycle
onMounted(() => {
  loadClasses()
  loadEducationalStages()
  loadSemesters()
})
</script>
