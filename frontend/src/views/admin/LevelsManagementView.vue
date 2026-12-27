<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
      <div>
        <h1 class="text-3xl font-bold text-secondary-900">{{ $t('navigation.levels_management') }}</h1>
        <p class="mt-2 text-secondary-600">{{ $t('levels.description') }}</p>
      </div>
      <button
        @click="openCreateModal"
        class="btn-primary"
      >
        <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
        </svg>
        {{ $t('levels.add_level') }}
      </button>
    </div>

    <!-- Filters -->
    <div class="bg-white p-6 rounded-lg shadow-sm border border-secondary-200">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
          <label class="block text-sm font-medium text-secondary-700 mb-2">
            {{ $t('levels.filter_by_stage') }}
          </label>
          <select
            v-model="filters.educational_stage_id"
            @change="loadLevels"
            class="form-select"
          >
            <option value="">{{ $t('levels.all_stages') }}</option>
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
            {{ $t('levels.filter_by_status') }}
          </label>
          <select
            v-model="filters.is_active"
            @change="loadLevels"
            class="form-select"
          >
            <option value="">{{ $t('levels.all_levels') }}</option>
            <option value="true">{{ $t('levels.active_only') }}</option>
            <option value="false">{{ $t('levels.inactive_only') }}</option>
          </select>
        </div>

        <div class="flex items-end">
          <button
            type="button"
            :disabled="!hasActiveFilters"
            @click="clearFilters"
            class="btn-outline w-full disabled:opacity-50 disabled:cursor-not-allowed"
          >
            {{ $t('common.clear_filters') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Levels Table -->
    <div class="bg-white rounded-lg shadow-sm border border-secondary-200">
      <div class="px-6 py-4 border-b border-secondary-200">
        <h3 class="text-lg font-medium text-secondary-900">
          {{ $t('levels.levels_list') }}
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

      <div v-else-if="levels.length === 0">
        <EmptyState :title="$t('levels.no_levels_found')" />
      </div>

      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-secondary-200">
          <thead class="bg-secondary-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-secondary-500 uppercase tracking-wider">
                {{ $t('levels.name') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-secondary-500 uppercase tracking-wider">
                {{ $t('levels.educational_stage') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-secondary-500 uppercase tracking-wider">
                {{ $t('levels.level_number') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-secondary-500 uppercase tracking-wider">
                {{ $t('levels.sort_order') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-secondary-500 uppercase tracking-wider">
                {{ $t('levels.status') }}
              </th>
              <th class="px-6 py-3 text-right text-xs font-medium text-secondary-500 uppercase tracking-wider">
                {{ $t('common.actions') }}
              </th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-secondary-200">
            <tr v-for="level in levels" :key="level.id" class="hover:bg-secondary-50">
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm font-medium text-secondary-900">
                  {{ getLocalizedLevelName(level) }}
                </div>
                <div v-if="getAlternateLevelName(level)" class="text-sm text-secondary-500">
                  {{ getAlternateLevelName(level) }}
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-secondary-900">
                  {{ level.educational_stage?.name || '-' }}
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-secondary-900">
                {{ level.level_number }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-secondary-900">
                {{ level.sort_order }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span
                  :class="level.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'"
                  class="inline-flex px-2 py-1 text-xs font-semibold rounded-full"
                >
                  {{ level.is_active ? $t('levels.active') : $t('levels.inactive') }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                <div class="flex justify-end space-x-2">
                  <button
                    @click="openEditModal(level)"
                    class="text-primary-600 hover:text-primary-900"
                  >
                    {{ $t('common.edit') }}
                  </button>
                  <button
                    @click="deleteLevel(level)"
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
            {{ isEditing ? $t('levels.edit_level') : $t('levels.add_level') }}
          </h3>
        </div>

        <form @submit.prevent="saveLevel" class="p-6 space-y-4">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-secondary-700 mb-2">
                {{ $t('levels.name') }} <span class="text-red-500">*</span>
              </label>
              <input
                v-model="form.name"
                type="text"
                required
                class="form-input"
                :class="{ 'border-red-500': errors.name }"
                :placeholder="$t('levels.name_placeholder')"
              />
              <p v-if="errors.name" class="mt-1 text-sm text-red-600">{{ errors.name }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-secondary-700 mb-2">
                {{ $t('levels.educational_stage') }} <span class="text-red-500">*</span>
              </label>
              <select
                v-model="form.educational_stage_id"
                required
                class="form-select"
                :class="{ 'border-red-500': errors.educational_stage_id }"
              >
                <option value="">{{ $t('levels.select_stage') }}</option>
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
                {{ $t('levels.name_ar') }}
              </label>
              <input
                v-model="form.name_ar"
                type="text"
                class="form-input"
                :class="{ 'border-red-500': errors.name_ar }"
                :placeholder="$t('levels.name_ar_placeholder')"
              />
              <p v-if="errors.name_ar" class="mt-1 text-sm text-red-600">{{ errors.name_ar }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-secondary-700 mb-2">
                {{ $t('levels.name_en') }}
              </label>
              <input
                v-model="form.name_en"
                type="text"
                class="form-input"
                :class="{ 'border-red-500': errors.name_en }"
                :placeholder="$t('levels.name_en_placeholder')"
              />
              <p v-if="errors.name_en" class="mt-1 text-sm text-red-600">{{ errors.name_en }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-secondary-700 mb-2">
                {{ $t('levels.level_number') }} <span class="text-red-500">*</span>
              </label>
              <input
                v-model.number="form.level_number"
                type="number"
                min="1"
                required
                class="form-input"
                :class="{ 'border-red-500': errors.level_number }"
              />
              <p v-if="errors.level_number" class="mt-1 text-sm text-red-600">{{ errors.level_number }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-secondary-700 mb-2">
                {{ $t('levels.sort_order') }}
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
                v-model="form.is_active"
                type="checkbox"
                class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-secondary-300 rounded"
              />
              <label class="ml-2 block text-sm text-secondary-900">
                {{ $t('levels.active') }}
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
import { ref, onMounted, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from '@/composables/useToast'
import { apiService } from '@/services/api'
import { getLocalizedLevelName } from '@/utils/levelUtils'
import { getCurrentLocale } from '@/i18n'
import EmptyState from '@/components/EmptyState.vue'

const { t } = useI18n()
const { showToast } = useToast()

// Utility functions for localized level names
const getAlternateLevelName = (level: any): string => {
  if (!level) return ''
  
  const locale = getCurrentLocale()
  
  // For Arabic locale, show English name as alternate
  if (locale === 'ar') {
    return level.name_en || level.name || ''
  }
  
  // For English locale, show Arabic name as alternate
  return level.name_ar || ''
}

// Reactive data
const loading = ref(false)
const saving = ref(false)
const showModal = ref(false)
const isEditing = ref(false)
const levels = ref([])
const educationalStages = ref([])

// Filters
const filters = ref({
  educational_stage_id: '',
  is_active: ''
})

const hasActiveFilters = computed(
  () => Boolean(filters.value.educational_stage_id || filters.value.is_active !== '')
)

// Form data
const form = ref({
  id: null,
  name: '',
  name_ar: '',
  name_en: '',
  educational_stage_id: '',
  level_number: 1,
  sort_order: 0,
  is_active: true
})

// Form errors
const errors = ref({})

// Computed
const currentLevel = computed(() => isEditing.value ? levels.value.find(l => l.id === form.value.id) : null)

// Methods
const loadLevels = async () => {
  loading.value = true
  try {
    const params = new URLSearchParams()
    if (filters.value.educational_stage_id) {
      params.append('educational_stage_id', filters.value.educational_stage_id)
    }
    if (filters.value.is_active !== '') {
      params.append('is_active', filters.value.is_active)
    }

    const response = await apiService.get(`/levels?${params.toString()}`)
    levels.value = response.data.data || []
  } catch (error) {
    showToast(t('common.error_loading_data'), 'error')
  } finally {
    loading.value = false
  }
}

const loadEducationalStages = async () => {
  try {
    const response = await apiService.get('/educational-stages')
    educationalStages.value = response.data.data || []
  } catch (error) {
    showToast(t('common.error_loading_data'), 'error')
  }
}

const openCreateModal = () => {
  isEditing.value = false
  showModal.value = true
  resetForm()
}

const openEditModal = (level: any) => {
  isEditing.value = true
  showModal.value = true
  form.value = {
    id: level.id,
    name: level.name,
    name_ar: level.name_ar || '',
    name_en: level.name_en || '',
    educational_stage_id: level.educational_stage_id,
    level_number: level.level_number,
    sort_order: level.sort_order,
    is_active: level.is_active
  }
}

const closeModal = () => {
  showModal.value = false
  resetForm()
  errors.value = {}
}

const resetForm = () => {
  form.value = {
    id: null,
    name: '',
    name_ar: '',
    name_en: '',
    educational_stage_id: '',
    level_number: 1,
    sort_order: 0,
    is_active: true
  }
}

const saveLevel = async () => {
  saving.value = true
  errors.value = {}

  try {
    const data = {
      name: form.value.name,
      name_ar: form.value.name_ar || null,
      name_en: form.value.name_en || null,
      educational_stage_id: form.value.educational_stage_id,
      level_number: form.value.level_number,
      sort_order: form.value.sort_order,
      is_active: form.value.is_active
    }

    if (isEditing.value) {
      await apiService.put(`/levels/${form.value.id}`, data)
      showToast(t('levels.level_updated_successfully'), 'success')
    } else {
      await apiService.post('/levels', data)
      showToast(t('levels.level_created_successfully'), 'success')
    }

    closeModal()
    loadLevels()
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

const deleteLevel = async (level: any) => {
  if (!confirm(t('levels.confirm_delete'))) return

  try {
    await apiService.delete(`/levels/${level.id}`)
    showToast(t('levels.level_deleted_successfully'), 'success')
    loadLevels()
  } catch (error) {
    showToast(t('common.error_deleting_data'), 'error')
  }
}

const clearFilters = () => {
  filters.value = {
    educational_stage_id: '',
    is_active: ''
  }
  loadLevels()
}

// Lifecycle
onMounted(() => {
  loadLevels()
  loadEducationalStages()
})
</script>
