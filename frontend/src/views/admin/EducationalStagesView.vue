<template>
  <div>
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-secondary-900">{{ $t('educational_stages.title') }}</h1>
      <p class="mt-2 text-secondary-600">{{ $t('educational_stages.manage_stages_levels') }}</p>
    </div>

    <!-- Search and Filters -->
    <div class="card mb-6">
      <div class="flex flex-col md:flex-row gap-4">
        <div class="flex-1">
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="$t('educational_stages.search_stages_placeholder')"
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
            @input="debounceSearch"
          />
        </div>
        <div class="flex gap-2">
          <select
            v-model="schoolTypeFilter"
            class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
          >
            <option value="">{{ $t('educational_stages.all_school_types') }}</option>
            <option v-for="type in schoolTypes" :key="type.id" :value="type.id">
              {{ type.name }}
            </option>
          </select>
          <button
            @click="showCreateModal = true"
            class="btn btn-primary"
          >
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
            {{ $t('educational_stages.add_stage') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Stages Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div v-if="loading" class="col-span-full">
        <div class="card text-center py-8">
          <div class="flex items-center justify-center">
            <svg class="animate-spin h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ $t('educational_stages.loading_stages') }}
          </div>
        </div>
      </div>
      
      <div v-else-if="filteredStages.length === 0" class="col-span-full">
        <div class="card">
          <EmptyState :title="$t('educational_stages.no_stages_found')" />
        </div>
      </div>
      
      <div
        v-for="stage in filteredStages"
        :key="stage.id"
        class="card hover:shadow-lg transition-shadow"
      >
        <div class="flex justify-between items-start mb-4">
          <div class="flex-1">
            <h3 class="text-lg font-semibold text-gray-900">{{ getLocalizedEducationalStageName(stage) }}</h3>
            <div class="flex flex-wrap gap-1 mt-1">
              <span
                v-for="schoolType in stage.school_types"
                :key="schoolType.id"
                class="text-xs px-2 py-1 bg-blue-100 text-blue-700 rounded-full"
              >
                {{ getLocalizedSchoolTypeName(schoolType) }}
              </span>
              <span v-if="!stage.school_types || stage.school_types.length === 0" class="text-xs text-gray-400">
                {{ $t('educational_stages.no_school_types') }}
              </span>
            </div>
          </div>
          <div class="flex space-x-2">
            <button
              @click="listSubjects(stage)"
              class="text-green-600 hover:text-green-800 p-1"
              :title="$t('educational_stages.list_subjects')"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
              </svg>
            </button>
            <button
              @click="editStage(stage)"
              class="text-blue-600 hover:text-blue-800 p-1"
              :title="$t('educational_stages.edit_stage_title')"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
              </svg>
            </button>
            <button
              @click="deleteStage(stage)"
              class="text-red-600 hover:text-red-800 p-1"
              :title="$t('educational_stages.delete_stage_title')"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
              </svg>
            </button>
          </div>
        </div>
        
        <div class="space-y-2">
          <div class="flex justify-between text-sm">
            <span class="text-gray-600">{{ $t('educational_stages.description') }}:</span>
            <span class="text-gray-900">{{ stage.description || $t('educational_stages.no_description') }}</span>
          </div>
          <div class="flex justify-between text-sm">
            <span class="text-gray-600">{{ $t('educational_stages.order') }}:</span>
            <span class="text-gray-900">{{ stage.order }}</span>
          </div>
          <div class="flex justify-between text-sm">
            <span class="text-gray-600">{{ $t('educational_stages.status') }}:</span>
            <span
              :class="stage.is_active ? 'text-green-600' : 'text-red-600'"
              class="font-medium"
            >
              {{ stage.is_active ? $t('educational_stages.active') : $t('educational_stages.inactive') }}
            </span>
          </div>
        </div>
        
        <div class="mt-4 pt-4 border-t border-gray-200">
          <div class="flex justify-between text-sm text-gray-600">
            <span>{{ $t('educational_stages.subjects') }}: {{ stage.subjects_count || 0 }}</span>
            <span>{{ $t('educational_stages.students') }}: {{ stage.students_count || 0 }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Create/Edit Stage Modal -->
    <div v-if="showCreateModal || showEditModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
        <h3 class="text-lg font-semibold mb-4">
          {{ showEditModal ? $t('educational_stages.edit_educational_stage') : $t('educational_stages.create_new_stage') }}
        </h3>
        
        <form @submit.prevent="showEditModal ? updateStage() : createStage()">
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('educational_stages.stage_name') }}</label>
              <input
                v-model="stageForm.name"
                type="text"
                required
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
              />
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('educational_stages.description') }}</label>
              <textarea
                v-model="stageForm.description"
                rows="3"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
              ></textarea>
            </div>
            
            <!-- School Types Checklist -->
            <div v-if="schoolTypes.length > 0" class="col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-2">{{ $t('educational_stages.available_school_types') }}</label>
              <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-lg p-4 bg-gray-50">
                <div class="space-y-3">
                  <div 
                    v-for="schoolType in schoolTypes" 
                    :key="schoolType.id" 
                    class="flex items-center justify-between p-2 hover:bg-gray-100 rounded transition-colors"
                  >
                    <div class="flex items-center flex-1">
                      <input
                        :id="`school_type_${schoolType.id}`"
                        v-model="stageForm.school_type_ids"
                        :value="schoolType.id"
                        type="checkbox"
                        class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                      />
                      <label :for="`school_type_${schoolType.id}`" class="ml-3 flex-1 text-sm font-medium text-gray-900 cursor-pointer">
                        {{ getLocalizedSchoolTypeName(schoolType) }}
                      </label>
                    </div>
                    <div v-if="stageForm.school_type_ids.includes(schoolType.id)" class="flex items-center space-x-2">
                      <input
                        :id="`required_school_type_${schoolType.id}`"
                        v-model="stageForm.required_school_types"
                        :value="schoolType.id"
                        type="checkbox"
                        class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 rounded"
                        :title="$t('educational_stages.mark_required')"
                      />
                      <label :for="`required_school_type_${schoolType.id}`" class="text-xs text-green-600 font-medium cursor-pointer">
                        {{ $t('educational_stages.required') }}
                      </label>
                    </div>
                  </div>
                </div>
              </div>
              <p class="mt-1 text-xs text-gray-500">{{ $t('educational_stages.school_types_help_text') }}</p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('educational_stages.order') }}</label>
              <input
                v-model="stageForm.order"
                type="number"
                min="1"
                required
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
              />
            </div>
            
            <div class="flex items-center">
              <input
                v-model="stageForm.is_active"
                type="checkbox"
                id="is_active"
                class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
              />
              <label for="is_active" class="ml-2 block text-sm text-gray-900">
                {{ $t('educational_stages.active') }}
              </label>
            </div>
          </div>
          
          <div class="flex justify-end space-x-3 mt-6">
            <button
              @click="closeModal"
              class="px-4 py-2 text-gray-600 border border-gray-300 rounded-md hover:bg-gray-50"
            >
              {{ $t('common.cancel') }}
            </button>
            <button
              type="submit"
              :disabled="submitting"
              class="btn btn-primary"
            >
              {{ submitting ? $t('common.loading') : (showEditModal ? $t('common.update') : $t('common.create')) }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Subjects Management Modal -->
    <div v-if="showSubjectsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-lg font-semibold">
            Subjects for {{ selectedStage?.name }}
          </h3>
          <button
            @click="closeSubjectsModal"
            class="text-gray-500 hover:text-gray-700"
          >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <!-- Subjects Search and Actions -->
        <div class="flex flex-col md:flex-row gap-4 mb-4">
          <div class="flex-1">
            <input
              v-model="subjectsSearchQuery"
              type="text"
                              :placeholder="$t('subjects.search_subjects_placeholder')"
              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
            />
          </div>
          <div class="flex gap-2">
            <button
              @click="selectAllSubjects"
              class="px-4 py-2 text-sm border border-gray-300 rounded-lg hover:bg-gray-50"
            >
              {{ $t('common.select_all') }}
            </button>
            <button
              @click="deselectAllSubjects"
              class="px-4 py-2 text-sm border border-gray-300 rounded-lg hover:bg-gray-50"
            >
              {{ $t('common.deselect_all') }}
            </button>
            <button
              @click="deleteSelectedSubjects"
              :disabled="selectedSubjects.length === 0"
              class="px-4 py-2 text-sm bg-red-600 text-white rounded-lg hover:bg-red-700 disabled:opacity-50 disabled:cursor-not-allowed"
            >
              {{ $t('common.delete_selected') }} ({{ selectedSubjects.length }})
            </button>
          </div>
        </div>

        <!-- Subjects List -->
        <div v-if="subjectsLoading" class="text-center py-8">
          <div class="flex items-center justify-center">
            <svg class="animate-spin h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ $t('subjects.loading_subjects') }}
          </div>
        </div>

        <div v-else-if="filteredSubjects.length === 0" class="text-center py-8">
          <p class="text-gray-500">No subjects found for this stage</p>
        </div>

        <div v-else class="space-y-2 max-h-96 overflow-y-auto">
          <div
            v-for="subject in filteredSubjects"
            :key="subject.id"
            class="flex items-center p-3 border border-gray-200 rounded-lg hover:bg-gray-50"
          >
            <input
              :id="'subject-' + subject.id"
              v-model="selectedSubjects"
              :value="subject.id"
              type="checkbox"
              class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded mr-3"
            />
            <div class="flex-1">
              <div class="flex justify-between items-start">
                <div>
                  <h4 class="font-medium text-gray-900">{{ subject.name }}</h4>
                  <p class="text-sm text-gray-600">{{ subject.code }}</p>
                  <p v-if="subject.description" class="text-sm text-gray-500 mt-1">{{ subject.description }}</p>
                </div>
                <div class="text-right">
                  <span
                    :class="subject.is_active ? 'text-green-600' : 'text-red-600'"
                    class="text-sm font-medium"
                  >
                    {{ subject.is_active ? 'Active' : 'Inactive' }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="flex justify-end mt-6">
          <button
            @click="closeSubjectsModal"
            class="px-4 py-2 text-gray-600 border border-gray-300 rounded-md hover:bg-gray-50"
          >
            {{ $t('common.close') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { educationalStagesAPI, subjectsAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'
import { getLocalizedEducationalStageName } from '@/utils/educationalStageUtils'
import { getLocalizedSchoolTypeName } from '@/utils/schoolTypeUtils'
import api from '@/services/api'
import EmptyState from '@/components/EmptyState.vue'

const { t } = useI18n()

const { showToast } = useToast()

// Reactive data
const stages = ref<any[]>([])
const schoolTypes = ref<any[]>([])
const loading = ref(false)
const submitting = ref(false)
const searchQuery = ref('')
const schoolTypeFilter = ref('')
const showCreateModal = ref(false)
const showEditModal = ref(false)
const editingStage = ref<any>(null)

// Subjects management
const showSubjectsModal = ref(false)
const selectedStage = ref<any>(null)
const subjects = ref<any[]>([])
const subjectsLoading = ref(false)
const subjectsSearchQuery = ref('')
const selectedSubjects = ref<number[]>([])

// Form data
const stageForm = ref({
  name: '',
  description: '',
  school_type_ids: [],
  required_school_types: [],
  order: 1,
  is_active: true
})

// Computed
const filteredStages = computed(() => {
  let filtered = stages.value

  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(stage => 
      stage.name.toLowerCase().includes(query) ||
      stage.description?.toLowerCase().includes(query)
    )
  }

  if (schoolTypeFilter.value) {
    filtered = filtered.filter(stage => 
      stage.school_types?.some((st: any) => st.id == schoolTypeFilter.value)
    )
  }

  return filtered.sort((a, b) => a.order - b.order)
})

const filteredSubjects = computed(() => {
  let filtered = subjects.value

  if (subjectsSearchQuery.value) {
    const query = subjectsSearchQuery.value.toLowerCase()
    filtered = filtered.filter(subject => 
      subject.name.toLowerCase().includes(query) ||
      subject.code.toLowerCase().includes(query) ||
      subject.description?.toLowerCase().includes(query)
    )
  }

  return filtered
})

// Methods
const loadStages = async () => {
  loading.value = true
  try {
    const response = await educationalStagesAPI.getAll()
    // Handle paginated response structure
    const stagesData = response.data?.data?.data || response.data?.data || []
    stages.value = Array.isArray(stagesData) ? stagesData : []
  } catch (error: any) {
    showToast(t('educational_stages.error_loading_stages'), 'error')
  } finally {
    loading.value = false
  }
}

const loadSchoolTypes = async () => {
  try {
    // This would need to be added to the API service
    const response = await api.get('/school-types')
    // Handle paginated response structure
    const typesData = response.data?.data?.data || response.data?.data || []
    schoolTypes.value = Array.isArray(typesData) ? typesData : []
  } catch (error: any) {
    // Fallback to hardcoded types for now
    schoolTypes.value = [
      { id: 1, name: 'Primary School' },
      { id: 2, name: 'Secondary School' },
      { id: 3, name: 'High School' }
    ]
  }
}

const debounceSearch = () => {
  setTimeout(() => {
    // Search is handled by computed property
  }, 300)
}

const createStage = async () => {
  submitting.value = true
  try {
    await educationalStagesAPI.create(stageForm.value)
    showToast('Educational stage created successfully', 'success')
    closeModal()
    loadStages()
  } catch (error: any) {
    showToast(error.response?.data?.message || 'Error creating stage', 'error')
  } finally {
    submitting.value = false
  }
}

const editStage = (stage: any) => {
  editingStage.value = stage
  // Extract school type IDs from the stage's schoolTypes relationship
  const schoolTypeIds = stage.school_types?.map((st: any) => st.id) || []
  const requiredSchoolTypes = stage.school_types?.filter((st: any) => st.pivot?.is_required).map((st: any) => st.id) || []
  
  stageForm.value = {
    name: stage.name,
    description: stage.description || '',
    school_type_ids: schoolTypeIds,
    required_school_types: requiredSchoolTypes,
    order: stage.order,
    is_active: stage.is_active
  }
  showEditModal.value = true
}

const updateStage = async () => {
  submitting.value = true
  try {
    if (editingStage.value) {
      await educationalStagesAPI.update(editingStage.value.id, stageForm.value)
      showToast('Educational stage updated successfully', 'success')
      closeModal()
      loadStages()
    }
  } catch (error: any) {
    showToast(error.response?.data?.message || 'Error updating stage', 'error')
  } finally {
    submitting.value = false
  }
}

const deleteStage = async (stage: any) => {
  if (!confirm(`Are you sure you want to delete "${stage.name}"? This will also delete all associated subjects, content, and other related data.`)) return
  
  try {
    const response = await educationalStagesAPI.delete(stage.id)
    const responseData = response.data?.data
    
    // Show detailed success message
    let message = `Educational stage "${stage.name}" deleted successfully`
    if (responseData?.deleted_related_data && responseData.deleted_related_data.length > 0) {
      message += `. Also deleted: ${responseData.deleted_related_data.join(', ')}`
    }
    
    showToast(message, 'success')
    loadStages()
  } catch (error: any) {
    showToast(error.response?.data?.message || 'Error deleting stage', 'error')
  }
}

const closeModal = () => {
  showCreateModal.value = false
  showEditModal.value = false
  editingStage.value = null
  // Reset form and check all school types by default
  stageForm.value = {
    name: '',
    description: '',
    school_type_ids: schoolTypes.value.map(st => st.id),
    required_school_types: [],
    order: 1,
    is_active: true
  }
}

const listSubjects = async (stage: any) => {
  selectedStage.value = stage
  showSubjectsModal.value = true
  await loadSubjects()
}

const loadSubjects = async () => {
  subjectsLoading.value = true
  try {
    const response = await subjectsAPI.getByStage(selectedStage.value.id)
    // Handle paginated response structure
    const subjectsData = response.data?.data?.data || response.data?.data || []
    subjects.value = Array.isArray(subjectsData) ? subjectsData : []
  } catch (error: any) {
    showToast('Error loading subjects', 'error')
  } finally {
    subjectsLoading.value = false
  }
}

const selectAllSubjects = () => {
  selectedSubjects.value = filteredSubjects.value.map(subject => subject.id)
}

const deselectAllSubjects = () => {
  selectedSubjects.value = []
}

const deleteSelectedSubjects = async () => {
  if (!confirm(`Are you sure you want to delete ${selectedSubjects.value.length} selected subjects?`)) return
  
  try {
    await subjectsAPI.deleteMultiple(selectedSubjects.value)
    showToast('Subjects deleted successfully', 'success')
    loadSubjects()
    selectedSubjects.value = []
  } catch (error: any) {
    showToast(error.response?.data?.message || 'Error deleting subjects', 'error')
  }
}

const closeSubjectsModal = () => {
  showSubjectsModal.value = false
  selectedStage.value = null
  subjects.value = []
  subjectsSearchQuery.value = ''
  selectedSubjects.value = []
}

// Lifecycle
onMounted(() => {
  loadStages()
  loadSchoolTypes()
})
</script> 