<template>
  <div>
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-secondary-900">{{ $t('subjects.title') }}</h1>
      <p class="mt-2 text-secondary-600">{{ $t('subjects.manage_subjects_courses') }}</p>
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
          <button
            @click="openCreateModal"
            class="btn btn-primary"
          >
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
            {{ $t('subjects.add_subject') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Bulk Actions -->
    <div v-if="selectedSubjects.length > 0" class="bg-blue-50 p-4 rounded-lg border border-blue-200 mb-6">
      <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <span class="text-sm text-blue-700">
          {{ $t('subjects.selected_subjects', { count: selectedSubjects.length }) }}
        </span>
        <div class="flex flex-wrap gap-2">
          <select
            v-model="bulkAction"
            class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent text-sm"
          >
            <option value="">{{ $t('subjects.select_bulk_action') }}</option>
            <option value="activate">{{ $t('subjects.bulk_activate') }}</option>
            <option value="deactivate">{{ $t('subjects.bulk_deactivate') }}</option>
            <option value="delete">{{ $t('subjects.bulk_delete') }}</option>
          </select>
          <button
            @click="executeBulkAction"
            :disabled="!bulkAction || bulkSubmitting"
            class="btn btn-primary text-sm"
            :class="{ 'btn-loading': bulkSubmitting }"
          >
            {{ $t('common.execute') }}
          </button>
          <button
            @click="clearSelection"
            class="btn btn-secondary text-sm"
          >
            {{ $t('common.clear_selection') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Subjects Table -->
    <div class="card">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead>
            <tr class="border-b border-gray-200">
              <th class="py-3 px-4 w-10">
                <input
                  type="checkbox"
                  :checked="selectedSubjects.length === filteredSubjects.length && filteredSubjects.length > 0"
                  :indeterminate="selectedSubjects.length > 0 && selectedSubjects.length < filteredSubjects.length"
                  @change="toggleSelectAll"
                  class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                />
              </th>
              <th class="py-3 px-4 font-semibold text-gray-700" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">{{ $t('subjects.subject_name') }}</th>
              <th class="py-3 px-4 font-semibold text-gray-700" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">{{ $t('subjects.subject_code') }}</th>
              <th class="py-3 px-4 font-semibold text-gray-700" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">{{ $t('subjects.status') }}</th>
              <th class="py-3 px-4 font-semibold text-gray-700" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">{{ $t('subjects.content_count') }}</th>
              <th class="py-3 px-4 font-semibold text-gray-700" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">{{ $t('subjects.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading" class="border-b border-gray-100">
              <td colspan="6" class="py-8 text-center text-gray-500">
                <div class="flex items-center justify-center">
                  <svg class="animate-spin h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                  </svg>
                  {{ $t('subjects.loading_subjects') }}
                </div>
              </td>
            </tr>
            <tr v-else-if="filteredSubjects.length === 0" class="border-b border-gray-100">
              <td colspan="6">
                <EmptyState :title="$t('subjects.no_subjects_found')" />
              </td>
            </tr>
            <tr
              v-for="subject in filteredSubjects"
              :key="subject.id"
              class="border-b border-gray-100 hover:bg-gray-50"
            >
              <td class="py-4 px-4">
                <input
                  type="checkbox"
                  :value="subject.id"
                  v-model="selectedSubjects"
                  class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                />
              </td>
              <td class="py-4 px-4" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                <div>
                  <div class="font-medium text-gray-900">{{ getLocalizedSubjectName(subject) }}</div>
                  <div class="text-sm text-gray-500">{{ subject.description || $t('subjects.no_description') }}</div>
                </div>
              </td>
              <td class="py-4 px-4 text-gray-900 font-mono" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">{{ subject.code }}</td>
              <td class="py-4 px-4" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                <span
                  :class="subject.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                  class="px-2 py-1 rounded-full text-xs font-medium"
                >
                  {{ subject.is_active ? $t('subjects.active') : $t('subjects.inactive') }}
                </span>
              </td>
              <td class="py-4 px-4 text-gray-900" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">{{ subject.content_count || 0 }}</td>
              <td class="py-4 px-4" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                <div class="flex items-center space-x-2">
                  <button
                    @click="viewContent(subject)"
                    class="text-green-600 hover:text-green-800 p-1"
                    :title="$t('subjects.view_content')"
                  >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                  </button>
                  <button
                    @click="editSubject(subject)"
                    class="text-blue-600 hover:text-blue-800 p-1"
                    :title="$t('subjects.edit_subject_title_alt')"
                  >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                  </button>
                  <button
                    @click="deleteSubject(subject)"
                    class="text-red-600 hover:text-red-800 p-1"
                    :title="$t('subjects.delete_subject_title')"
                  >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Create/Edit Subject Modal -->
    <div v-if="showCreateModal || showEditModal" class="modal-backdrop">
      <div class="form-modal">
        <div class="form-modal-header">
          <h3 class="form-modal-title">
            {{ showEditModal ? $t('subjects.edit_subject_title') : $t('subjects.create_new_subject') }}
          </h3>
        </div>
        
        <form @submit.prevent="showEditModal ? updateSubject() : createSubject()" class="form-modal-body">
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label-required">{{ $t('subjects.subject_name_ar') }}</label>
              <input
                v-model="subjectForm.name_ar"
                type="text"
                required
                class="input-field"
                :class="{ error: nameErrors.name_ar }"
                :placeholder="$t('subjects.subject_name_ar_placeholder')"
                @input="clearNameError('name_ar')"
                @blur="checkSubjectName('name_ar')"
              />
              <p v-if="nameErrors.name_ar" class="form-error">{{ nameErrors.name_ar }}</p>
            </div>
            
            <div class="form-group">
              <label class="form-label-required">{{ $t('subjects.subject_name_en') }}</label>
              <input
                v-model="subjectForm.name_en"
                type="text"
                required
                class="input-field"
                :class="{ error: nameErrors.name_en }"
                :placeholder="$t('subjects.subject_name_en_placeholder')"
                @input="clearNameError('name_en')"
                @blur="checkSubjectName('name_en')"
              />
              <p v-if="nameErrors.name_en" class="form-error">{{ nameErrors.name_en }}</p>
            </div>
            
            <div class="form-group">
              <label class="form-label">{{ $t('subjects.subject_code') }}</label>
              <input
                v-model="subjectForm.code"
                type="text"
                class="input-field"
                :placeholder="$t('subjects.subject_code_placeholder')"
              />
            </div>
            
            <div class="form-grid-full form-group">
              <label class="form-label">{{ $t('subjects.subject_description') }}</label>
              <textarea
                v-model="subjectForm.description"
                rows="3"
                class="form-textarea"
                :placeholder="$t('subjects.subject_description_placeholder')"
              ></textarea>
            </div>
            


            <!-- Educational Stages Checklist -->
            <div v-if="stages.length > 0" class="form-grid-full form-group">
              <label class="form-label">{{ $t('subjects.available_educational_stages') }}</label>
              <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-lg p-4 bg-gray-50">
                <div class="space-y-3">
                  <div 
                    v-for="stage in stages" 
                    :key="stage.id" 
                    class="checkbox-container"
                    :class="{ checked: subjectForm.educational_stage_ids.includes(stage.id) }"
                  >
                    <input
                      :id="`stage_${stage.id}`"
                      v-model="subjectForm.educational_stage_ids"
                      :value="stage.id"
                      type="checkbox"
                      class="form-checkbox"
                    />
                    <label :for="`stage_${stage.id}`" class="flex-1 text-sm font-medium text-gray-900 cursor-pointer">
                      {{ getLocalizedEducationalStageName(stage) }}
                    </label>
                    <div v-if="subjectForm.educational_stage_ids.includes(stage.id)" class="flex items-center space-x-2">
                      <input
                        :id="`required_stage_${stage.id}`"
                        v-model="subjectForm.required_stages"
                        :value="stage.id"
                        type="checkbox"
                        class="form-checkbox text-green-600"
                        :title="$t('subjects.mark_required')"
                      />
                      <label :for="`required_stage_${stage.id}`" class="text-xs text-green-600 font-medium cursor-pointer">
                        {{ $t('subjects.required') }}
                      </label>
                    </div>
                  </div>
                </div>
              </div>
              <p class="form-help">{{ $t('subjects.stages_help_text') }}</p>
            </div>

            <!-- Levels Checklist -->
            <div v-if="availableLevels.length > 0" class="form-grid-full form-group">
              <label class="form-label">{{ $t('subjects.available_levels') }}</label>
              <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-lg p-4 bg-gray-50">
                <div class="space-y-3">
                  <div 
                    v-for="level in availableLevels" 
                    :key="level.id" 
                    class="checkbox-container"
                    :class="{ checked: subjectForm.level_ids.includes(level.id) }"
                  >
                    <input
                      :id="`level_${level.id}`"
                      v-model="subjectForm.level_ids"
                      :value="level.id"
                      type="checkbox"
                      class="form-checkbox"
                    />
                    <label :for="`level_${level.id}`" class="flex-1 text-sm font-medium text-gray-900 cursor-pointer">
                      {{ getLocalizedLevelName(level) }}
                      <span class="text-xs text-gray-500 font-normal">({{ level.level_number }})</span>
                    </label>
                    <div v-if="subjectForm.level_ids.includes(level.id)" class="flex items-center space-x-2">
                      <input
                        :id="`required_${level.id}`"
                        v-model="subjectForm.required_levels"
                        :value="level.id"
                        type="checkbox"
                        class="form-checkbox text-green-600"
                        :title="$t('subjects.mark_required')"
                      />
                      <label :for="`required_${level.id}`" class="text-xs text-green-600 font-medium cursor-pointer">
                        {{ $t('subjects.required') }}
                      </label>
                    </div>
                  </div>
                </div>
              </div>
              <p class="form-help">{{ $t('subjects.levels_help_text') }}</p>
            </div>

            <!-- School Types Checklist -->
            <div v-if="schoolTypes.length > 0" class="form-grid-full form-group">
              <label class="form-label">{{ $t('subjects.available_school_types') }}</label>
              <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-lg p-4 bg-gray-50">
                <div class="space-y-3">
                  <div 
                    v-for="schoolType in schoolTypes" 
                    :key="schoolType.id" 
                    class="checkbox-container"
                    :class="{ checked: subjectForm.school_type_ids.includes(schoolType.id) }"
                  >
                    <input
                      :id="`school_type_${schoolType.id}`"
                      v-model="subjectForm.school_type_ids"
                      :value="schoolType.id"
                      type="checkbox"
                      class="form-checkbox"
                    />
                    <label :for="`school_type_${schoolType.id}`" class="flex-1 text-sm font-medium text-gray-900 cursor-pointer">
                      {{ getLocalizedSchoolTypeName(schoolType) }}
                    </label>
                    <div v-if="subjectForm.school_type_ids.includes(schoolType.id)" class="flex items-center space-x-2">
                      <input
                        :id="`required_school_type_${schoolType.id}`"
                        v-model="subjectForm.required_school_types"
                        :value="schoolType.id"
                        type="checkbox"
                        class="form-checkbox text-green-600"
                        :title="$t('subjects.mark_required')"
                      />
                      <label :for="`required_school_type_${schoolType.id}`" class="text-xs text-green-600 font-medium cursor-pointer">
                        {{ $t('subjects.required') }}
                      </label>
                    </div>
                  </div>
                </div>
              </div>
              <p class="form-help">{{ $t('subjects.school_types_help_text') }}</p>
            </div>

            <!-- Educational Paths Checklist -->
            <div v-if="educationalPaths.length > 0" class="form-grid-full form-group">
              <label class="form-label">{{ $t('subjects.available_educational_paths') }}</label>
              <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-lg p-4 bg-gray-50">
                <div class="space-y-3">
                  <div 
                    v-for="path in educationalPaths" 
                    :key="path.id" 
                    class="checkbox-container"
                    :class="{ checked: subjectForm.educational_path_ids.includes(path.id) }"
                  >
                    <input
                      :id="`path_${path.id}`"
                      v-model="subjectForm.educational_path_ids"
                      :value="path.id"
                      type="checkbox"
                      class="form-checkbox"
                    />
                    <label :for="`path_${path.id}`" class="flex-1 text-sm font-medium text-gray-900 cursor-pointer">
                      {{ getLocalizedEducationalPathName(path) }}
                    </label>
                    <div v-if="subjectForm.educational_path_ids.includes(path.id)" class="flex items-center space-x-2">
                      <input
                        :id="`required_path_${path.id}`"
                        v-model="subjectForm.required_paths"
                        :value="path.id"
                        type="checkbox"
                        class="form-checkbox text-green-600"
                        :title="$t('subjects.mark_required')"
                      />
                      <label :for="`required_path_${path.id}`" class="text-xs text-green-600 font-medium cursor-pointer">
                        {{ $t('subjects.required') }}
                      </label>
                    </div>
                  </div>
                </div>
              </div>
              <p class="form-help">{{ $t('subjects.educational_paths_help_text') }}</p>
            </div>
            
            <div class="form-grid-full form-group">
              <div class="checkbox-container">
                <input
                  v-model="subjectForm.is_active"
                  type="checkbox"
                  id="is_active"
                  class="form-checkbox"
                />
                <label for="is_active" class="text-sm font-medium text-gray-900 cursor-pointer">
                  {{ $t('subjects.active') }}
                </label>
              </div>
            </div>
          </div>
        </form>
        
        <div class="form-modal-footer">
          <div class="form-footer">
            <button
              @click="closeModal"
              type="button"
              class="btn-secondary"
            >
              {{ $t('common.cancel') }}
            </button>
            <button
              @click="showEditModal ? updateSubject() : createSubject()"
              type="button"
              :disabled="submitting || hasNameErrors"
              class="btn-primary"
              :class="{ 'btn-loading': submitting }"
            >
              {{ submitting ? $t('common.loading') : (showEditModal ? $t('common.update') : $t('common.create')) }}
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
import Swal from 'sweetalert2'
import { useLanguage } from '@/composables/useLanguage'
import { subjectsAPI, educationalStagesAPI, levelsAPI, schoolTypesAPI, educationalPathsAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'
import { getLocalizedLevelName } from '@/utils/levelUtils'
import { getLocalizedSubjectName } from '@/utils/subjectUtils'
import { getLocalizedEducationalStageName } from '@/utils/educationalStageUtils'
import { getLocalizedSchoolTypeName } from '@/utils/schoolTypeUtils'
import { getLocalizedEducationalPathName } from '@/utils/educationalPathUtils'
import EmptyState from '@/components/EmptyState.vue'

const { showToast } = useToast()
const { t } = useI18n()
const { isRTL } = useLanguage()

// Reactive data
const subjects = ref<any[]>([])
const stages = ref<any[]>([])
const schoolTypes = ref<any[]>([])
const educationalPaths = ref<any[]>([])
const availableLevels = ref<any[]>([])
const loading = ref(false)
const submitting = ref(false)
const searchQuery = ref('')
const stageFilter = ref('')
const showCreateModal = ref(false)
const showEditModal = ref(false)
const editingSubject = ref<any>(null)
const selectedSubjects = ref<number[]>([])
const bulkAction = ref('')
const bulkSubmitting = ref(false)
const nameErrors = ref<{ name_ar: string; name_en: string }>({
  name_ar: '',
  name_en: '',
})
const checkingName = ref(false)

// Form data
const subjectForm = ref({
  name: '',
  name_ar: '',
  name_en: '',
  code: '',
  description: '',
  level_ids: [] as number[],
  required_levels: [] as number[],
  educational_stage_ids: [] as number[],
  required_stages: [] as number[],
  school_type_ids: [] as number[],
  required_school_types: [] as number[],
  educational_path_ids: [] as number[],
  required_paths: [] as number[],
  is_active: true
})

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

const hasNameErrors = computed(() => Boolean(nameErrors.value.name_ar || nameErrors.value.name_en))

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

const loadSchoolTypes = async () => {
  try {
    const response = await schoolTypesAPI.getAll()
    // Handle paginated response structure
    const schoolTypesData = response.data?.data?.data || response.data?.data || []
    schoolTypes.value = Array.isArray(schoolTypesData) ? schoolTypesData : []
  } catch (error: any) {
    showToast(t('subjects.error_loading_school_types'), 'error')
  }
}

const loadEducationalPaths = async () => {
  try {
    const response = await educationalPathsAPI.getAll()
    // Handle paginated response structure
    const pathsData = response.data?.data?.data || response.data?.data || []
    educationalPaths.value = Array.isArray(pathsData) ? pathsData : []
  } catch (error: any) {
    showToast(t('subjects.error_loading_educational_paths'), 'error')
  }
}


const debounceSearch = () => {
  setTimeout(() => {
    // Search is handled by computed property
  }, 300)
}

const openCreateModal = async () => {
  showCreateModal.value = true
  
  // Step 1: Select all school types by default
  subjectForm.value.school_type_ids = schoolTypes.value.map(schoolType => schoolType.id)
  
  // Step 2: Select all educational stages by default
  subjectForm.value.educational_stage_ids = stages.value.map(stage => stage.id)
  
  // Step 3: Load levels for selected stages (this will trigger the watcher)
  await getLevelsForSelectedStages()
  
  // Step 4: Select all available levels by default
  subjectForm.value.level_ids = availableLevels.value.map((level: any) => level.id)
  
  // Step 5: Load paths for selected levels (this will trigger the watcher)
  await getPathsForSelectedLevels()
}

const loadAllLevels = async () => {
  try {
    const response = await levelsAPI.getAll()
    const levelsData = response.data?.data?.data || response.data?.data || []
    availableLevels.value = Array.isArray(levelsData) ? levelsData : []
    // Select all levels by default
    subjectForm.value.level_ids = availableLevels.value.map(level => level.id)
  } catch (error: any) {
    showToast(t('subjects.error_loading_levels'), 'error')
  }
}

const clearNameError = (field: 'name_ar' | 'name_en') => {
  nameErrors.value[field] = ''
}

const clearNameErrors = () => {
  nameErrors.value = { name_ar: '', name_en: '' }
}

const checkSubjectName = async (field: 'name_ar' | 'name_en') => {
  const value = subjectForm.value[field]?.trim()
  if (!value) {
    nameErrors.value[field] = ''
    return
  }

  checkingName.value = true
  try {
    const payload: { name_ar?: string; name_en?: string; exclude_id?: number } = {
      [field]: value,
    }

    if (showEditModal.value && editingSubject.value?.id) {
      payload.exclude_id = editingSubject.value.id
    }

    const response = await subjectsAPI.checkDuplicate(payload)
    const duplicates = response.data?.data?.duplicates || {}

    if (duplicates[field]) {
      const message = field === 'name_ar'
        ? t('subjects.name_ar_exists')
        : t('subjects.name_en_exists')
      nameErrors.value[field] = message
      showToast(message, 'warning')
    } else {
      nameErrors.value[field] = ''
    }
  } catch (error: any) {
    showToast(error.response?.data?.message || t('subjects.error_checking_duplicate'), 'error')
  } finally {
    checkingName.value = false
  }
}

const createSubject = async () => {
  if (hasNameErrors.value) return

  await Promise.all([
    checkSubjectName('name_ar'),
    checkSubjectName('name_en'),
  ])
  if (hasNameErrors.value) return

  submitting.value = true
  try {
    await subjectsAPI.create(subjectForm.value)
    showToast(t('subjects.subject_created_success'), 'success')
    closeModal()
    loadSubjects()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('subjects.error_creating_subject'), 'error')
  } finally {
    submitting.value = false
  }
}

const editSubject = async (subject: any) => {
  editingSubject.value = subject
  
  // Step 1: Set school types first
  subjectForm.value.school_type_ids = subject.school_types ? subject.school_types.map((schoolType: any) => schoolType.id) : []
  
  // Step 2: Set educational stages
  subjectForm.value.educational_stage_ids = subject.educational_stages ? subject.educational_stages.map((stage: any) => stage.id) : []
  
  // Step 3: Load levels for selected stages
  await getLevelsForSelectedStages()
  
  // Step 4: Set levels (only those that are available for the selected stages)
  const subjectLevelIds = subject.levels ? subject.levels.map((level: any) => level.id) : []
  subjectForm.value.level_ids = subjectLevelIds.filter((levelId: number) => 
    availableLevels.value.some((level: any) => level.id === levelId)
  )
  
  // Step 5: Load paths for selected levels
  await getPathsForSelectedLevels()
  
  // Step 6: Set paths (only those that are valid for the selected levels)
  const subjectPathIds = subject.educational_paths ? subject.educational_paths.map((path: any) => path.id) : []
  subjectForm.value.educational_path_ids = subjectPathIds.filter((pathId: number) => 
    educationalPaths.value.some((path: any) => path.id === pathId)
  )
  
  // Set other form fields
  subjectForm.value.name = subject.name || ''
  subjectForm.value.name_ar = subject.name_ar || ''
  subjectForm.value.name_en = subject.name_en || ''
  subjectForm.value.code = subject.code || ''
  subjectForm.value.description = subject.description || ''
  subjectForm.value.required_levels = subject.levels ? subject.levels.filter((level: any) => level.pivot.is_required).map((level: any) => level.id) : []
  subjectForm.value.required_stages = subject.educational_stages ? subject.educational_stages.filter((stage: any) => stage.pivot.is_required).map((stage: any) => stage.id) : []
  subjectForm.value.required_school_types = subject.school_types ? subject.school_types.filter((schoolType: any) => schoolType.pivot.is_required).map((schoolType: any) => schoolType.id) : []
  subjectForm.value.required_paths = subject.educational_paths ? subject.educational_paths.filter((path: any) => path.pivot.is_required).map((path: any) => path.id) : []
  subjectForm.value.is_active = subject.is_active
  
  showEditModal.value = true
}

const updateSubject = async () => {
  if (hasNameErrors.value) return

  await Promise.all([
    checkSubjectName('name_ar'),
    checkSubjectName('name_en'),
  ])
  if (hasNameErrors.value) return

  submitting.value = true
  try {
    if (editingSubject.value) {
      await subjectsAPI.update(editingSubject.value.id, subjectForm.value)
      showToast(t('subjects.subject_updated_success'), 'success')
      closeModal()
      loadSubjects()
    }
  } catch (error: any) {
    showToast(error.response?.data?.message || t('subjects.error_updating_subject'), 'error')
  } finally {
    submitting.value = false
  }
}

const deleteSubject = async (subject: any) => {
  const result = await Swal.fire({
    title: t('subjects.delete_subject_confirm', { name: subject.name }),
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc2626',
    cancelButtonColor: '#6b7280',
    confirmButtonText: t('common.yes_delete'),
    cancelButtonText: t('common.cancel'),
  })

  if (!result.isConfirmed) return

  try {
    await subjectsAPI.delete(subject.id)
    showToast(t('subjects.subject_deleted_success'), 'success')
    loadSubjects()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('subjects.error_deleting_subject'), 'error')
  }
}

const toggleSelectAll = () => {
  if (selectedSubjects.value.length === filteredSubjects.value.length) {
    selectedSubjects.value = []
  } else {
    selectedSubjects.value = filteredSubjects.value.map(subject => subject.id)
  }
}

const clearSelection = () => {
  selectedSubjects.value = []
  bulkAction.value = ''
}

const executeBulkAction = async () => {
  if (!bulkAction.value || selectedSubjects.value.length === 0) return

  if (bulkAction.value === 'delete') {
    const result = await Swal.fire({
      title: t('subjects.delete_selected_confirm', { count: selectedSubjects.value.length }),
      text: t('subjects.delete_selected_warning'),
      icon: 'error',
      showCancelButton: true,
      confirmButtonColor: '#dc2626',
      cancelButtonColor: '#6b7280',
      confirmButtonText: t('common.yes_delete'),
      cancelButtonText: t('common.cancel'),
    })

    if (!result.isConfirmed) return
  }

  bulkSubmitting.value = true
  try {
    await subjectsAPI.bulkOperations({
      action: bulkAction.value,
      subject_ids: selectedSubjects.value,
    })

    const successMessages: Record<string, string> = {
      activate: t('subjects.bulk_activate_success', { count: selectedSubjects.value.length }),
      deactivate: t('subjects.bulk_deactivate_success', { count: selectedSubjects.value.length }),
      delete: t('subjects.bulk_delete_success', { count: selectedSubjects.value.length }),
    }

    showToast(successMessages[bulkAction.value] || t('subjects.bulk_action_success'), 'success')
    clearSelection()
    loadSubjects()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('subjects.bulk_action_error'), 'error')
  } finally {
    bulkSubmitting.value = false
  }
}

const viewContent = (subject: any) => {
  showToast(t('subjects.viewing_content_for', { name: subject.name }), 'info')
}

const closeModal = () => {
  showCreateModal.value = false
  showEditModal.value = false
  editingSubject.value = null
  availableLevels.value = []
  clearNameErrors()
  subjectForm.value = {
    name: '',
    name_ar: '',
    name_en: '',
    code: '',
    description: '',
    level_ids: [],
    required_levels: [],
    educational_stage_ids: [],
    required_stages: [],
    school_type_ids: [],
    required_school_types: [],
    educational_path_ids: [],
    required_paths: [],
    is_active: true
  }
}

// Helper function to get levels for selected educational stages
const getLevelsForSelectedStages = async () => {
  if (subjectForm.value.educational_stage_ids.length === 0) {
    availableLevels.value = []
    return
  }

  try {
    const allLevels = []
    for (const stageId of subjectForm.value.educational_stage_ids) {
      const response = await levelsAPI.getByStage(Number(stageId))
      const levelsData = response.data?.data || []
      allLevels.push(...levelsData)
    }
    
    // Remove duplicates based on id
    const uniqueLevels = allLevels.filter((level, index, self) => 
      index === self.findIndex(l => l.id === level.id)
    )
    
    availableLevels.value = uniqueLevels
  } catch (error: any) {
    console.error('Error loading levels for stages:', error)
    availableLevels.value = []
  }

}

// Helper function to get educational paths for selected levels
const getPathsForSelectedLevels = async () => {
  if (subjectForm.value.level_ids.length === 0) {
    // Remove all paths if no levels selected
    subjectForm.value.educational_path_ids = []
    subjectForm.value.required_paths = []
    return
  }

  try {
    const allPaths = []
    for (const levelId of subjectForm.value.level_ids) {
      // Get paths that have this level
      const pathsForLevel = educationalPaths.value.filter((path: any) => 
        path.levels && path.levels.some((level: any) => level.id === levelId)
      )
      allPaths.push(...pathsForLevel)
    }
    
    // Remove duplicates based on id
    const uniquePaths = allPaths.filter((path, index, self) => 
      index === self.findIndex(p => p.id === path.id)
    )
    
    // Auto-select paths that have the selected levels
    const newPathIds = uniquePaths.map(path => path.id)
    
    // Add new paths to selection (don't remove existing ones)
    const currentPathIds = subjectForm.value.educational_path_ids
    const combinedPathIds = [...new Set([...currentPathIds, ...newPathIds])]
    
    subjectForm.value.educational_path_ids = combinedPathIds
    
    // Remove paths that are no longer valid (don't have any selected levels)
    const validPathIds = educationalPaths.value.filter((path: any) => {
      if (!path.levels) return false
      return path.levels.some((level: any) => subjectForm.value.level_ids.includes(level.id))
    }).map((path: any) => path.id)
    
    subjectForm.value.educational_path_ids = subjectForm.value.educational_path_ids.filter(
      pathId => validPathIds.includes(pathId)
    )
    
    // Clean up required paths as well
    subjectForm.value.required_paths = subjectForm.value.required_paths.filter(
      pathId => subjectForm.value.educational_path_ids.includes(pathId)
    )
    
  } catch (error: any) {
    console.error('Error loading paths for levels:', error)
  }
}

// Watchers for cascading selection
watch(() => subjectForm.value.school_type_ids, (newSchoolTypeIds) => {
  console.log('School types changed:', newSchoolTypeIds)
  // When school types change, we could filter educational stages
  // For now, we'll keep all stages available
})

watch(() => subjectForm.value.educational_stage_ids, async (newStageIds, oldStageIds) => {
  console.log('Educational stages changed:', newStageIds)
  if (newStageIds.length !== oldStageIds?.length) {
    await getLevelsForSelectedStages()
  }
})

watch(() => subjectForm.value.level_ids, async (newLevelIds, oldLevelIds) => {
  console.log('Levels changed:', newLevelIds)
  if (newLevelIds.length !== oldLevelIds?.length) {
    await getPathsForSelectedLevels()
  }
})

// Lifecycle
onMounted(() => {
  loadSubjects()
  loadStages()
  loadSchoolTypes()
  loadEducationalPaths()
})
</script> 