<template>
  <div class="p-6">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">{{ $t('educational_paths.title') }}</h1>
        <p class="text-gray-600">{{ $t('educational_paths.subtitle') }}</p>
      </div>
      <button
        @click="openCreateModal"
        class="btn btn-primary"
      >
        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
        </svg>
        {{ $t('educational_paths.add_path') }}
      </button>
    </div>

    <!-- Filters -->
    <div class="card mb-6">
      <div class="flex flex-wrap gap-4">
        <div class="flex-1 min-w-64">
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="$t('educational_paths.search_placeholder')"
            class="input-field"
          />
        </div>
        <div class="w-48">
          <select v-model="stageFilter" class="form-select">
            <option value="">{{ $t('educational_paths.all_stages') }}</option>
            <option v-for="stage in stages" :key="stage.id" :value="stage.id">
              {{ getLocalizedEducationalStageName(stage) }}
            </option>
          </select>
        </div>
      </div>
    </div>

    <!-- Educational Paths Grid -->
    <div v-if="loading" class="flex justify-center py-12">
      <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary-600"></div>
    </div>

    <div v-else-if="filteredPaths.length === 0" class="text-center py-12">
      <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
      </svg>
      <h3 class="mt-2 text-sm font-medium text-gray-900">{{ $t('educational_paths.no_paths_found') }}</h3>
      <p class="mt-1 text-sm text-gray-500">{{ $t('educational_paths.no_paths_description') }}</p>
    </div>

    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div
        v-for="path in filteredPaths"
        :key="path.id"
        class="card hover:shadow-lg transition-shadow"
      >
        <div class="flex justify-between items-start mb-4">
          <div>
            <h3 class="text-lg font-semibold text-gray-900">{{ getLocalizedEducationalPathName(path) }}</h3>
            <p class="text-sm text-gray-600">{{ getLocalizedEducationalStageName(path.educational_stage) }}</p>
          </div>
          <div class="flex space-x-2">
            <button
              @click="editPath(path)"
              class="text-blue-600 hover:text-blue-800 p-1"
              :title="$t('educational_paths.edit_path_title')"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
              </svg>
            </button>
            <button
              @click="deletePath(path)"
              class="text-red-600 hover:text-red-800 p-1"
              :title="$t('educational_paths.delete_path_title')"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
              </svg>
            </button>
          </div>
        </div>
        
        <div class="space-y-2">
          <div class="flex justify-between text-sm">
            <span class="text-gray-600">{{ $t('educational_paths.path_type') }}:</span>
            <span class="text-gray-900">{{ path.path_type || $t('educational_paths.no_type') }}</span>
          </div>
          <div class="flex justify-between text-sm">
            <span class="text-gray-600">{{ $t('educational_paths.status') }}:</span>
            <span
              :class="path.is_active ? 'text-green-600' : 'text-red-600'"
              class="font-medium"
            >
              {{ path.is_active ? $t('educational_paths.active') : $t('educational_paths.inactive') }}
            </span>
          </div>
        </div>
        
        <div class="mt-4 pt-4 border-t border-gray-200">
          <div class="flex justify-between text-sm text-gray-600">
            <span>{{ $t('educational_paths.subjects') }}: {{ path.subjects_count || 0 }}</span>
            <span>{{ $t('educational_paths.school_types') }}: {{ path.school_types_count || 0 }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Create/Edit Path Modal -->
    <div v-if="showCreateModal || showEditModal" class="modal-backdrop">
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl mx-4 form-modal">
        <form @submit.prevent="showCreateModal ? createPath() : updatePath()">
          <div class="form-modal-header">
            <h2 class="text-xl font-semibold text-gray-900">
              {{ showCreateModal ? $t('educational_paths.create_new_path') : $t('educational_paths.edit_educational_path') }}
            </h2>
            <button
              type="button"
              @click="closeModal"
              class="text-gray-400 hover:text-gray-600"
            >
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <div class="form-modal-body">
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label-required">{{ $t('educational_paths.path_name_ar') }}</label>
                <input
                  v-model="pathForm.name_ar"
                  type="text"
                  required
                  class="input-field"
                  :placeholder="$t('educational_paths.path_name_ar_placeholder')"
                />
              </div>

              <div class="form-group">
                <label class="form-label-required">{{ $t('educational_paths.path_name_en') }}</label>
                <input
                  v-model="pathForm.name_en"
                  type="text"
                  required
                  class="input-field"
                  :placeholder="$t('educational_paths.path_name_en_placeholder')"
                />
              </div>

              <div class="form-group">
                <label class="form-label-required">{{ $t('educational_paths.educational_stage') }}</label>
                <select
                  v-model="pathForm.educational_stage_id"
                  required
                  class="form-select"
                >
                  <option value="">{{ $t('educational_paths.select_stage') }}</option>
                  <option v-for="stage in stages" :key="stage.id" :value="stage.id">
                    {{ getLocalizedEducationalStageName(stage) }}
                  </option>
                </select>
              </div>

              <div class="form-group">
                <label class="form-label">{{ $t('educational_paths.path_type') }}</label>
                <input
                  v-model="pathForm.path_type"
                  type="text"
                  class="input-field"
                  :placeholder="$t('educational_paths.path_type_placeholder')"
                />
              </div>
            </div>

            <!-- School Types Checklist -->
            <div v-if="schoolTypes.length > 0" class="form-grid-full form-group">
              <label class="form-label">{{ $t('educational_paths.available_school_types') }}</label>
              <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-lg p-4 bg-gray-50">
                <div class="space-y-3">
                  <div 
                    v-for="schoolType in schoolTypes" 
                    :key="schoolType.id" 
                    class="checkbox-container"
                    :class="{ checked: pathForm.school_type_ids.includes(schoolType.id) }"
                  >
                    <input
                      :id="`school_type_${schoolType.id}`"
                      v-model="pathForm.school_type_ids"
                      :value="schoolType.id"
                      type="checkbox"
                      class="form-checkbox"
                    />
                    <label :for="`school_type_${schoolType.id}`" class="flex-1 text-sm font-medium text-gray-900 cursor-pointer">
                      {{ getLocalizedSchoolTypeName(schoolType) }}
                    </label>
                    <div v-if="pathForm.school_type_ids.includes(schoolType.id)" class="flex items-center space-x-2">
                      <input
                        :id="`required_school_type_${schoolType.id}`"
                        v-model="pathForm.required_school_types"
                        :value="schoolType.id"
                        type="checkbox"
                        class="form-checkbox text-green-600"
                        :title="$t('educational_paths.mark_required')"
                      />
                      <label :for="`required_school_type_${schoolType.id}`" class="text-xs text-green-600 font-medium cursor-pointer">
                        {{ $t('educational_paths.required') }}
                      </label>
                    </div>
                  </div>
                </div>
              </div>
              <p class="form-help">{{ $t('educational_paths.school_types_help_text') }}</p>
            </div>

            <!-- Levels Checklist -->
            <div v-if="availableLevels.length > 0" class="form-grid-full form-group">
              <label class="form-label">{{ $t('educational_paths.available_levels') }}</label>
              <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-lg p-4 bg-gray-50">
                <div class="space-y-3">
                  <div 
                    v-for="level in availableLevels" 
                    :key="level.id" 
                    class="checkbox-container"
                    :class="{ checked: pathForm.level_ids.includes(level.id) }"
                  >
                    <input
                      :id="`level_${level.id}`"
                      v-model="pathForm.level_ids"
                      :value="level.id"
                      type="checkbox"
                      class="form-checkbox"
                    />
                    <label :for="`level_${level.id}`" class="flex-1 text-sm font-medium text-gray-900 cursor-pointer">
                      {{ getLocalizedLevelName(level) }}
                    </label>
                    <div v-if="pathForm.level_ids.includes(level.id)" class="flex items-center space-x-2">
                      <input
                        :id="`required_level_${level.id}`"
                        v-model="pathForm.required_levels"
                        :value="level.id"
                        type="checkbox"
                        class="form-checkbox text-green-600"
                        :title="$t('educational_paths.mark_required')"
                      />
                      <label :for="`required_level_${level.id}`" class="text-xs text-green-600 font-medium cursor-pointer">
                        {{ $t('educational_paths.required') }}
                      </label>
                    </div>
                  </div>
                </div>
              </div>
              <p class="form-help">{{ $t('educational_paths.levels_help_text') }}</p>
            </div>
            
            <div class="form-grid-full form-group">
              <div class="checkbox-container">
                <input
                  v-model="pathForm.is_active"
                  type="checkbox"
                  id="is_active"
                  class="form-checkbox"
                />
                <label for="is_active" class="form-label cursor-pointer">
                  {{ $t('educational_paths.is_active') }}
                </label>
              </div>
            </div>
          </div>

          <div class="form-modal-footer">
            <button
              type="button"
              @click="closeModal"
              class="btn btn-secondary"
            >
              {{ $t('common.cancel') }}
            </button>
            <button
              type="submit"
              :disabled="submitting"
              class="btn btn-primary"
            >
              <div v-if="submitting" class="animate-spin rounded-full h-4 w-4 border-b-2 border-white mr-2"></div>
              {{ showCreateModal ? $t('educational_paths.create_path') : $t('educational_paths.update_path') }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div v-if="showDeleteModal" class="modal-backdrop">
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 p-6">
        <div class="flex items-center mb-4">
          <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
            <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 19.5c-.77.833.192 2.5 1.732 2.5z" />
            </svg>
          </div>
        </div>
        <div class="text-center">
          <h3 class="text-lg font-medium text-gray-900 mb-2">
            {{ $t('educational_paths.delete_path') }}
          </h3>
          <p class="text-sm text-gray-500 mb-4">
            {{ $t('educational_paths.delete_path_confirm', { name: pathToDelete?.name }) }}
          </p>
          <div class="flex space-x-3 justify-center">
            <button
              @click="closeDeleteModal"
              class="btn btn-secondary"
            >
              {{ $t('common.cancel') }}
            </button>
            <button
              @click="confirmDelete"
              :disabled="deleting"
              class="btn btn-danger"
            >
              <div v-if="deleting" class="animate-spin rounded-full h-4 w-4 border-b-2 border-white mr-2"></div>
              {{ $t('educational_paths.delete_path') }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useLanguage } from '@/composables/useLanguage'
import { educationalPathsAPI, educationalStagesAPI, schoolTypesAPI, levelsAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'
import { getLocalizedEducationalStageName } from '@/utils/educationalStageUtils'
import { getLocalizedEducationalPathName } from '@/utils/educationalPathUtils'
import { getLocalizedSchoolTypeName } from '@/utils/schoolTypeUtils'
import { getLocalizedLevelName } from '@/utils/levelUtils'

const { showToast } = useToast()
const { t } = useI18n()
const { isRTL } = useLanguage()

// Reactive data
const paths = ref<any[]>([])
const stages = ref<any[]>([])
const schoolTypes = ref<any[]>([])
const availableLevels = ref<any[]>([])
const loading = ref(false)
const submitting = ref(false)
const deleting = ref(false)
const searchQuery = ref('')
const stageFilter = ref('')
const showCreateModal = ref(false)
const showEditModal = ref(false)
const showDeleteModal = ref(false)
const editingPath = ref<any>(null)
const pathToDelete = ref<any>(null)

// Form data
const pathForm = ref({
  name_ar: '',
  name_en: '',
  educational_stage_id: '',
  path_type: '',
  school_type_ids: [] as number[],
  required_school_types: [] as number[],
  level_ids: [] as number[],
  required_levels: [] as number[],
  is_active: true
})

// Computed
const filteredPaths = computed(() => {
  let filtered = paths.value

  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(path => 
      path.name_ar?.toLowerCase().includes(query) ||
      path.name_en?.toLowerCase().includes(query) ||
      path.name?.toLowerCase().includes(query)
    )
  }

  if (stageFilter.value) {
    filtered = filtered.filter(path => path.educational_stage_id == stageFilter.value)
  }

  return filtered
})

// Methods
const loadPaths = async () => {
  loading.value = true
  try {
    const response = await educationalPathsAPI.getAll()
    const pathsData = response.data?.data?.data || response.data?.data || []
    paths.value = Array.isArray(pathsData) ? pathsData : []
  } catch (error: any) {
    showToast(t('educational_paths.error_loading_paths'), 'error')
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
    showToast(t('educational_paths.error_loading_stages'), 'error')
  }
}

const loadSchoolTypes = async () => {
  try {
    const response = await schoolTypesAPI.getAll()
    const schoolTypesData = response.data?.data?.data || response.data?.data || []
    schoolTypes.value = Array.isArray(schoolTypesData) ? schoolTypesData : []
  } catch (error: any) {
    showToast(t('educational_paths.error_loading_school_types'), 'error')
  }
}

const loadLevelsForStage = async () => {
  if (!pathForm.value.educational_stage_id) {
    availableLevels.value = []
    return
  }
  
  try {
    console.log('Loading levels for stage:', pathForm.value.educational_stage_id)
    const response = await levelsAPI.getByStage(Number(pathForm.value.educational_stage_id))
    console.log('Levels API response:', response)
    const levelsData = response.data?.data?.data || response.data?.data || []
    console.log('Levels data:', levelsData)
    availableLevels.value = Array.isArray(levelsData) ? levelsData : []
    console.log('Available levels set to:', availableLevels.value)
  } catch (error: any) {
    console.error('Error loading levels:', error)
    showToast(t('educational_paths.error_loading_levels'), 'error')
    availableLevels.value = []
  }
}

const openCreateModal = () => {
  showCreateModal.value = true
  // Set all school types as selected by default
  pathForm.value.school_type_ids = schoolTypes.value.map(schoolType => schoolType.id)
  // Load all levels and select them by default
  loadAllLevels()
}

const loadAllLevels = async () => {
  try {
    const response = await levelsAPI.getAll()
    const levelsData = response.data?.data?.data || response.data?.data || []
    availableLevels.value = Array.isArray(levelsData) ? levelsData : []
    // Select all levels by default
    pathForm.value.level_ids = availableLevels.value.map(level => level.id)
  } catch (error: any) {
    showToast(t('educational_paths.error_loading_levels'), 'error')
  }
}

const createPath = async () => {
  submitting.value = true
  try {
    await educationalPathsAPI.create(pathForm.value)
    showToast(t('educational_paths.path_created_success'), 'success')
    closeModal()
    loadPaths()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('educational_paths.error_creating_path'), 'error')
  } finally {
    submitting.value = false
  }
}

const editPath = (path: any) => {
  editingPath.value = path
  pathForm.value = {
    name_ar: path.name_ar || '',
    name_en: path.name_en || '',
    educational_stage_id: path.educational_stage_id,
    path_type: path.path_type || '',
    school_type_ids: path.school_types ? path.school_types.map((schoolType: any) => schoolType.id) : [],
    required_school_types: path.school_types ? path.school_types.filter((schoolType: any) => schoolType.pivot.is_required).map((schoolType: any) => schoolType.id) : [],
    level_ids: path.levels ? path.levels.map((level: any) => level.id) : [],
    required_levels: path.levels ? path.levels.filter((level: any) => level.pivot.is_required).map((level: any) => level.id) : [],
    is_active: path.is_active
  }
  // Load levels for the selected stage
  loadLevelsForStage()
  showEditModal.value = true
}

const updatePath = async () => {
  submitting.value = true
  try {
    await educationalPathsAPI.update(editingPath.value.id, pathForm.value)
    showToast(t('educational_paths.path_updated_success'), 'success')
    closeModal()
    loadPaths()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('educational_paths.error_updating_path'), 'error')
  } finally {
    submitting.value = false
  }
}

const deletePath = (path: any) => {
  pathToDelete.value = path
  showDeleteModal.value = true
}

const confirmDelete = async () => {
  deleting.value = true
  try {
    await educationalPathsAPI.delete(pathToDelete.value.id)
    showToast(t('educational_paths.path_deleted_success'), 'success')
    closeDeleteModal()
    loadPaths()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('educational_paths.error_deleting_path'), 'error')
  } finally {
    deleting.value = false
  }
}

const closeModal = () => {
  showCreateModal.value = false
  showEditModal.value = false
  editingPath.value = null
  pathForm.value = {
    name_ar: '',
    name_en: '',
    educational_stage_id: '',
    path_type: '',
    school_type_ids: [],
    required_school_types: [],
    level_ids: [],
    required_levels: [],
    is_active: true
  }
}

const closeDeleteModal = () => {
  showDeleteModal.value = false
  pathToDelete.value = null
}

// Watchers
watch(() => pathForm.value.educational_stage_id, (newStageId) => {
  console.log('Educational stage changed to:', newStageId)
  if (newStageId) {
    console.log('Loading levels for new stage...')
    loadLevelsForStage()
  } else {
    console.log('Clearing levels...')
    availableLevels.value = []
    pathForm.value.level_ids = []
    pathForm.value.required_levels = []
  }
})

// Lifecycle
onMounted(() => {
  loadPaths()
  loadStages()
  loadSchoolTypes()
})
</script>
