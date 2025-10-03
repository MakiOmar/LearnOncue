<template>
  <div>
    <!-- Header -->
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-secondary-900 mb-2">{{ $t('school_types.title') }}</h1>
      <p class="text-secondary-600">{{ $t('school_types.manage_school_types') }}</p>
    </div>

    <!-- Search and Filter Bar -->
    <div class="bg-white rounded-lg shadow-sm border border-secondary-200 p-6 mb-6">
      <div class="flex flex-col sm:flex-row gap-4" :class="{ 'sm:flex-row-reverse': isRTL }">
        <!-- Search -->
        <div class="flex-1">
          <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none" :class="{ 'left-auto right-0 pr-3': isRTL }">
              <svg class="h-5 w-5 text-secondary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
              </svg>
            </div>
            <input
              v-model="searchQuery"
              type="text"
              :placeholder="$t('school_types.search_school_types_placeholder')"
              class="block w-full pl-10 pr-3 py-2 border border-secondary-300 rounded-md leading-5 bg-white placeholder-secondary-500 focus:outline-none focus:placeholder-secondary-400 focus:ring-1 focus:ring-primary-500 focus:border-primary-500"
              :class="{ 'pr-10 pl-3': isRTL }"
            />
          </div>
        </div>

        <!-- Add Button -->
        <div class="flex-shrink-0">
          <button
            @click="openCreateModal"
            class="btn-primary"
          >
            <svg class="h-5 w-5" :class="{ 'ml-2 mr-0': isRTL, 'mr-2': !isRTL }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
            </svg>
            {{ $t('school_types.add_school_type') }}
          </button>
        </div>
      </div>
    </div>

    <!-- School Types Table -->
    <div class="bg-white rounded-lg shadow-sm border border-secondary-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-secondary-200">
          <thead class="bg-secondary-50">
            <tr>
              <th class="px-6 py-3 text-xs font-medium text-secondary-500 uppercase tracking-wider" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                {{ $t('common.name') }}
              </th>
              <th class="px-6 py-3 text-xs font-medium text-secondary-500 uppercase tracking-wider" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                {{ $t('common.description') }}
              </th>
              <th class="px-6 py-3 text-xs font-medium text-secondary-500 uppercase tracking-wider" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                {{ $t('common.status') }}
              </th>
              <th class="px-6 py-3 text-xs font-medium text-secondary-500 uppercase tracking-wider" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                {{ $t('school_types.stages') }}
              </th>
              <th class="px-6 py-3 text-xs font-medium text-secondary-500 uppercase tracking-wider" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                {{ $t('common.actions') }}
              </th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-secondary-200">
            <tr v-if="loading" class="animate-pulse">
              <td colspan="5" class="px-6 py-4 text-center text-secondary-500">
                {{ $t('school_types.loading_school_types') }}
              </td>
            </tr>
            <tr v-else-if="filteredSchoolTypes.length === 0" class="hover:bg-secondary-50">
              <td colspan="5" class="px-6 py-4 text-center text-secondary-500">
                {{ $t('school_types.no_school_types_found') }}
              </td>
            </tr>
            <tr
              v-for="schoolType in filteredSchoolTypes"
              :key="schoolType.id"
              class="hover:bg-secondary-50"
            >
              <td class="px-6 py-4 whitespace-nowrap" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                <div class="flex items-center">
                  <div class="flex-shrink-0 h-10 w-10">
                    <div class="h-10 w-10 rounded-lg bg-primary-100 flex items-center justify-center">
                      <svg class="h-6 w-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                      </svg>
                    </div>
                  </div>
                  <div :class="{ 'mr-4 ml-0': isRTL, 'ml-4': !isRTL }">
                    <div class="text-sm font-medium text-secondary-900">
                      {{ getLocalizedSchoolTypeName(schoolType) || $t('common.no_name') }}
                    </div>
                    <div class="text-sm text-secondary-500">
                      {{ getAlternateSchoolTypeName(schoolType) || $t('common.no_name') }}
                    </div>
                  </div>
                </div>
              </td>
              <td class="px-6 py-4" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                <div class="text-sm text-secondary-900">
                  {{ getLocalizedContent(schoolType, 'description') || $t('school_types.no_description') }}
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                <span
                  class="inline-flex px-2 py-1 text-xs font-semibold rounded-full"
                  :class="[
                    schoolType.is_active
                      ? 'bg-green-100 text-green-800'
                      : 'bg-red-100 text-red-800'
                  ]"
                >
                  {{ schoolType.is_active ? $t('school_types.active') : $t('school_types.inactive') }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-secondary-500" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                {{ schoolType.stages_count || 0 }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                <div class="flex space-x-2" :class="{ 'space-x-reverse': isRTL }">
                  <button
                    @click="openEditModal(schoolType)"
                    class="text-primary-600 hover:text-primary-900"
                    :title="$t('school_types.edit_school_type_title_alt')"
                  >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                  </button>
                  <button
                    @click="openDeleteModal(schoolType)"
                    class="text-red-600 hover:text-red-900"
                    :title="$t('school_types.delete_school_type_title')"
                  >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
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
      class="fixed inset-0 bg-secondary-600 bg-opacity-50 overflow-y-auto h-full w-full z-50"
      @click="closeModal"
    >
      <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white" @click.stop>
        <div class="mt-3">
          <h3 class="text-lg font-medium text-secondary-900 mb-4">
            {{ isEditing ? $t('school_types.edit_school_type_title') : $t('school_types.create_new_school_type') }}
          </h3>
          
          <form @submit.prevent="saveSchoolType" class="space-y-4">
            <!-- Name (Primary Language) -->
            <div>
              <label class="block text-sm font-medium text-secondary-700 mb-1">
                {{ isRTL ? $t('school_types.school_type_name_ar') : $t('school_types.school_type_name_en') }}
              </label>
              <input
                v-model="form.name_en"
                type="text"
                :placeholder="$t('school_types.name_placeholder')"
                class="w-full px-3 py-2 border border-secondary-300 rounded-md focus:outline-none focus:ring-1 focus:ring-primary-500 focus:border-primary-500"
                required
              />
            </div>

            <!-- Name (Secondary Language) -->
            <div>
              <label class="block text-sm font-medium text-secondary-700 mb-1">
                {{ isRTL ? $t('school_types.school_type_name_en') : $t('school_types.school_type_name_ar') }}
              </label>
              <input
                v-model="form.name_ar"
                type="text"
                :placeholder="$t('school_types.name_placeholder')"
                class="w-full px-3 py-2 border border-secondary-300 rounded-md focus:outline-none focus:ring-1 focus:ring-primary-500 focus:border-primary-500"
                required
              />
            </div>

            <!-- Description (Primary Language) -->
            <div>
              <label class="block text-sm font-medium text-secondary-700 mb-1">
                {{ isRTL ? $t('school_types.description_ar') : $t('school_types.description_en') }}
              </label>
              <textarea
                v-model="form.description_en"
                :placeholder="$t('school_types.description_placeholder')"
                rows="3"
                class="w-full px-3 py-2 border border-secondary-300 rounded-md focus:outline-none focus:ring-1 focus:ring-primary-500 focus:border-primary-500"
              ></textarea>
            </div>

            <!-- Description (Secondary Language) -->
            <div>
              <label class="block text-sm font-medium text-secondary-700 mb-1">
                {{ isRTL ? $t('school_types.description_en') : $t('school_types.description_ar') }}
              </label>
              <textarea
                v-model="form.description_ar"
                :placeholder="$t('school_types.description_placeholder')"
                rows="3"
                class="w-full px-3 py-2 border border-secondary-300 rounded-md focus:outline-none focus:ring-1 focus:ring-primary-500 focus:border-primary-500"
              ></textarea>
            </div>

            <!-- Sort Order -->
            <div>
              <label class="block text-sm font-medium text-secondary-700 mb-1">
                {{ $t('school_types.sort_order') }}
              </label>
              <input
                v-model.number="form.sort_order"
                type="number"
                min="0"
                class="w-full px-3 py-2 border border-secondary-300 rounded-md focus:outline-none focus:ring-1 focus:ring-primary-500 focus:border-primary-500"
              />
            </div>

            <!-- Is Active -->
            <div class="flex items-center">
              <input
                v-model="form.is_active"
                type="checkbox"
                class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-secondary-300 rounded"
              />
              <label class="mr-2 text-sm text-secondary-700" :class="{ 'mr-0 ml-2': isRTL }">
                {{ $t('school_types.is_active') }}
              </label>
            </div>

            <!-- Form Actions -->
            <div class="flex justify-end space-x-3" :class="{ 'space-x-reverse': isRTL }">
              <button
                type="button"
                @click="closeModal"
                class="btn-outline"
              >
                {{ $t('common.cancel') }}
              </button>
              <button
                type="submit"
                class="btn-primary"
                :disabled="saving"
              >
                <span v-if="saving">{{ $t('common.loading') }}</span>
                <span v-else>{{ isEditing ? $t('common.update') : $t('common.create') }}</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div
      v-if="showDeleteModal"
      class="fixed inset-0 bg-secondary-600 bg-opacity-50 overflow-y-auto h-full w-full z-50"
      @click="closeDeleteModal"
    >
      <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white" @click.stop>
        <div class="mt-3">
          <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
            <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
            </svg>
          </div>
          <h3 class="text-lg font-medium text-secondary-900 mt-4 mb-2">
            {{ $t('school_types.delete_school_type') }}
          </h3>
          <p class="text-sm text-secondary-500 mb-4">
            {{ $t('school_types.delete_school_type_confirm', { name: getLocalizedContent(schoolTypeToDelete.value, 'name') }) }}
          </p>
          <div class="flex justify-end space-x-3" :class="{ 'space-x-reverse': isRTL }">
            <button
              @click="closeDeleteModal"
              class="btn-outline"
            >
              {{ $t('common.cancel') }}
            </button>
            <button
              @click="deleteSchoolType"
              class="btn-danger"
              :disabled="deleting"
            >
              <span v-if="deleting">{{ $t('common.loading') }}</span>
              <span v-else>{{ $t('common.delete') }}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { useLanguage } from '@/composables/useLanguage'
import { schoolTypesAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'
import { getLocalizedSchoolTypeName, getAlternateSchoolTypeName } from '@/utils/schoolTypeUtils'

const { t } = useI18n()
const { isRTL } = useLanguage()
const { showToast } = useToast()

// Reactive data
const schoolTypes = ref<any[]>([])
const loading = ref(false)
const saving = ref(false)
const deleting = ref(false)
const searchQuery = ref('')
const showModal = ref(false)
const showDeleteModal = ref(false)
const isEditing = ref(false)
const schoolTypeToDelete = ref<any>(null)

// Form data
const form = ref<{
  name_en: string
  name_ar: string
  description_en: string
  description_ar: string
  sort_order: number
  is_active: boolean
}>({
  name_en: '',
  name_ar: '',
  description_en: '',
  description_ar: '',
  sort_order: 0,
  is_active: true
})

// Helper function to get localized content
const getLocalizedContent = (item: any, field: string) => {
  if (!item) return ''
  const primaryField = isRTL.value ? `${field}_ar` : `${field}_en`
  const fallbackField = isRTL.value ? `${field}_en` : `${field}_ar`
  return item[primaryField] || item[fallbackField] || item[field] || ''
}

// Computed
const filteredSchoolTypes = computed(() => {
  if (!searchQuery.value) return schoolTypes.value
  
  const query = searchQuery.value.toLowerCase()
  return schoolTypes.value.filter(schoolType => 
    (schoolType.name_en && schoolType.name_en.toLowerCase().includes(query)) ||
    (schoolType.name_ar && schoolType.name_ar.toLowerCase().includes(query)) ||
    (schoolType.description_en && schoolType.description_en.toLowerCase().includes(query)) ||
    (schoolType.description_ar && schoolType.description_ar.toLowerCase().includes(query))
  )
})

// Methods
const loadSchoolTypes = async () => {
  loading.value = true
  try {
    const response = await schoolTypesAPI.getAll()
    console.log('API Response:', response)
    schoolTypes.value = response.data.data || response.data
    console.log('School Types:', schoolTypes.value)
  } catch (error) {
    console.error('Error loading school types:', error)
    showToast(t('school_types.error_loading_school_types'), 'error')
  } finally {
    loading.value = false
  }
}

const openCreateModal = () => {
  isEditing.value = false
  resetForm()
  showModal.value = true
}

const openEditModal = (schoolType: any) => {
  isEditing.value = true
  form.value = {
    name_en: schoolType.name_en || '',
    name_ar: schoolType.name_ar || '',
    description_en: schoolType.description_en || '',
    description_ar: schoolType.description_ar || '',
    sort_order: schoolType.sort_order || 0,
    is_active: schoolType.is_active
  }
  showModal.value = true
}

const openDeleteModal = (schoolType: any) => {
  schoolTypeToDelete.value = schoolType
  showDeleteModal.value = true
}

const closeModal = () => {
  showModal.value = false
  resetForm()
}

const closeDeleteModal = () => {
  showDeleteModal.value = false
  schoolTypeToDelete.value = null
}

const resetForm = () => {
  form.value = {
    name_en: '',
    name_ar: '',
    description_en: '',
    description_ar: '',
    sort_order: 0,
    is_active: true
  }
}

const saveSchoolType = async () => {
  saving.value = true
  try {
    if (isEditing.value) {
      await schoolTypesAPI.update(schoolTypeToDelete.value.id, form.value)
      showToast(t('school_types.school_type_updated_success'), 'success')
    } else {
      await schoolTypesAPI.create(form.value)
      showToast(t('school_types.school_type_created_success'), 'success')
    }
    
    closeModal()
    await loadSchoolTypes()
  } catch (error) {
    console.error('Error saving school type:', error)
    const message = isEditing.value 
      ? t('school_types.error_updating_school_type')
      : t('school_types.error_creating_school_type')
    showToast(message, 'error')
  } finally {
    saving.value = false
  }
}

const deleteSchoolType = async () => {
  if (!schoolTypeToDelete.value) return
  
  deleting.value = true
  try {
    await schoolTypesAPI.delete(schoolTypeToDelete.value.id)
    showToast(t('school_types.school_type_deleted_success'), 'success')
    closeDeleteModal()
    await loadSchoolTypes()
  } catch (error) {
    console.error('Error deleting school type:', error)
    showToast(t('school_types.error_deleting_school_type'), 'error')
  } finally {
    deleting.value = false
  }
}

// Lifecycle
onMounted(() => {
  loadSchoolTypes()
})
</script> 