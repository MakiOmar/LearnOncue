<template>
  <div class="p-6">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-900">{{ $t('admin.language_settings') }}</h1>
      <p class="mt-2 text-gray-600">{{ $t('admin.language_settings_description') }}</p>
    </div>

    <!-- Add Language Form -->
    <div class="bg-white rounded-lg shadow mb-6">
      <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-lg font-medium text-gray-900">{{ $t('admin.add_language') }}</h2>
      </div>
      <form @submit.prevent="addLanguage" class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              {{ $t('admin.language_code') }} *
            </label>
            <input
              v-model="newLanguage.code"
              type="text"
              maxlength="5"
              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary-500"
              :placeholder="$t('admin.language_code_placeholder')"
              required
            />
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              {{ $t('admin.language_name') }} *
            </label>
            <input
              v-model="newLanguage.name"
              type="text"
              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary-500"
              :placeholder="$t('admin.language_name_placeholder')"
              required
            />
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              {{ $t('admin.native_name') }} *
            </label>
            <input
              v-model="newLanguage.native_name"
              type="text"
              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary-500"
              :placeholder="$t('admin.native_name_placeholder')"
              required
            />
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              {{ $t('admin.flag') }}
            </label>
            <input
              v-model="newLanguage.flag"
              type="text"
              maxlength="10"
              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary-500"
              :placeholder="$t('admin.flag_placeholder')"
            />
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              {{ $t('admin.sort_order') }}
            </label>
            <input
              v-model.number="newLanguage.sort_order"
              type="number"
              min="0"
              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary-500"
            />
          </div>
        </div>
        
        <div class="flex items-center space-x-4 mt-4">
          <label class="flex items-center">
            <input
              v-model="newLanguage.is_rtl"
              type="checkbox"
              class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
            />
            <span class="ml-2 text-sm text-gray-700">{{ $t('admin.right_to_left') }}</span>
          </label>
          
          <label class="flex items-center">
            <input
              v-model="newLanguage.is_active"
              type="checkbox"
              class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
            />
            <span class="ml-2 text-sm text-gray-700">{{ $t('admin.active') }}</span>
          </label>
          
          <label class="flex items-center">
            <input
              v-model="newLanguage.is_default"
              type="checkbox"
              class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
            />
            <span class="ml-2 text-sm text-gray-700">{{ $t('admin.default_language') }}</span>
          </label>
        </div>
        
        <div class="mt-6">
          <button
            type="submit"
            :disabled="isAdding"
            class="bg-primary-600 text-white px-4 py-2 rounded-md hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 disabled:opacity-50"
          >
            <span v-if="isAdding">{{ $t('common.adding') }}...</span>
            <span v-else>{{ $t('admin.add_language') }}</span>
          </button>
        </div>
      </form>
    </div>

    <!-- Languages List -->
    <div class="bg-white rounded-lg shadow">
      <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-lg font-medium text-gray-900">{{ $t('admin.languages_list') }}</h2>
      </div>
      
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('admin.language') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('admin.code') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('admin.direction') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('admin.status') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('admin.sort_order') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('common.actions') }}
              </th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="language in languages" :key="language.id">
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="flex items-center">
                  <span class="text-lg mr-3">{{ language.flag }}</span>
                  <div>
                    <div class="text-sm font-medium text-gray-900">{{ language.native_name }}</div>
                    <div class="text-sm text-gray-500">{{ language.name }}</div>
                  </div>
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ language.code }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span
                  class="inline-flex px-2 py-1 text-xs font-semibold rounded-full"
                  :class="language.is_rtl ? 'bg-orange-100 text-orange-800' : 'bg-blue-100 text-blue-800'"
                >
                  {{ language.is_rtl ? $t('admin.rtl') : $t('admin.ltr') }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="flex flex-col space-y-1">
                  <span
                    class="inline-flex px-2 py-1 text-xs font-semibold rounded-full"
                    :class="language.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                  >
                    {{ language.is_active ? $t('admin.active') : $t('admin.inactive') }}
                  </span>
                  <span
                    v-if="language.is_default"
                    class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-purple-100 text-purple-800"
                  >
                    {{ $t('admin.default') }}
                  </span>
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ language.sort_order }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                <button
                  @click="setAsCurrentLanguage(language)"
                  class="text-blue-600 hover:text-blue-900 mr-3"
                  :disabled="language.code === currentLanguageCode"
                >
                  {{ language.code === currentLanguageCode ? $t('admin.current') : $t('admin.set_as_current') }}
                </button>
                <button
                  @click="editLanguage(language)"
                  class="text-primary-600 hover:text-primary-900 mr-3"
                >
                  {{ $t('common.edit') }}
                </button>
                <button
                  @click="deleteLanguage(language)"
                  :disabled="language.is_default || language.courses_count > 0"
                  class="text-red-600 hover:text-red-900 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  {{ $t('common.delete') }}
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Edit Language Modal -->
    <div
      v-if="editingLanguage"
      class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50"
    >
      <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
          <h3 class="text-lg font-medium text-gray-900 mb-4">{{ $t('admin.edit_language') }}</h3>
          
          <form @submit.prevent="updateLanguage">
            <div class="space-y-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('admin.language_name') }}
                </label>
                <input
                  v-model="editingLanguage.name"
                  type="text"
                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary-500"
                  required
                />
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('admin.native_name') }}
                </label>
                <input
                  v-model="editingLanguage.native_name"
                  type="text"
                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary-500"
                  required
                />
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('admin.flag') }}
                </label>
                <input
                  v-model="editingLanguage.flag"
                  type="text"
                  maxlength="10"
                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary-500"
                />
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('admin.sort_order') }}
                </label>
                <input
                  v-model.number="editingLanguage.sort_order"
                  type="number"
                  min="0"
                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary-500"
                />
              </div>
              
              <div class="flex items-center space-x-4">
                <label class="flex items-center">
                  <input
                    v-model="editingLanguage.is_rtl"
                    type="checkbox"
                    class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                  />
                  <span class="ml-2 text-sm text-gray-700">{{ $t('admin.right_to_left') }}</span>
                </label>
                
                <label class="flex items-center">
                  <input
                    v-model="editingLanguage.is_active"
                    type="checkbox"
                    class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                  />
                  <span class="ml-2 text-sm text-gray-700">{{ $t('admin.active') }}</span>
                </label>
                
                <label class="flex items-center">
                  <input
                    v-model="editingLanguage.is_default"
                    type="checkbox"
                    class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                  />
                  <span class="ml-2 text-sm text-gray-700">{{ $t('admin.default_language') }}</span>
                </label>
              </div>
            </div>
            
            <div class="flex justify-end space-x-3 mt-6">
              <button
                type="button"
                @click="cancelEdit"
                class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-md hover:bg-gray-200"
              >
                {{ $t('common.cancel') }}
              </button>
              <button
                type="submit"
                :disabled="isUpdating"
                class="px-4 py-2 text-sm font-medium text-white bg-primary-600 border border-transparent rounded-md hover:bg-primary-700 disabled:opacity-50"
              >
                <span v-if="isUpdating">{{ $t('common.updating') }}...</span>
                <span v-else>{{ $t('common.update') }}</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useSwal } from '@/composables/useSwal'
import { useLanguage } from '@/composables/useLanguage'
import { optimizedApiService } from '@/services/optimizedApi'

const { t } = useI18n()
const swal = useSwal()
const { setLanguage, currentLanguageCode: currentLangCode } = useLanguage()

const currentLanguageCode = computed(() => currentLangCode.value)

interface Language {
  id: number
  code: string
  name: string
  native_name: string
  flag: string
  is_rtl: boolean
  is_active: boolean
  is_default: boolean
  sort_order: number
  courses_count?: number
}

const languages = ref<Language[]>([])
const isAdding = ref(false)
const isUpdating = ref(false)
const editingLanguage = ref<Language | null>(null)

const newLanguage = ref({
  code: '',
  name: '',
  native_name: '',
  flag: '',
  is_rtl: false,
  is_active: true,
  is_default: false,
  sort_order: 0
})

const setAsCurrentLanguage = async (language: Language) => {
  setLanguage(language.code)
  swal.success(t('admin.language_set_successfully'))
}

const loadLanguages = async () => {
  try {
    const response = await optimizedApiService.languages.getLanguages()
    const data = response.data || response || []
    languages.value = Array.isArray(data) ? data : []
  } catch (error) {
    console.error('Failed to load languages:', error)
    swal.error(t('admin.failed_to_load_languages'))
  }
}

const addLanguage = async () => {
  isAdding.value = true
  try {
    await optimizedApiService.languages.create(newLanguage.value)
    await loadLanguages()
    
    // Reset form
    newLanguage.value = {
      code: '',
      name: '',
      native_name: '',
      flag: '',
      is_rtl: false,
      is_active: true,
      is_default: false,
      sort_order: 0
    }
    
    swal.success(t('admin.language_added_successfully'))
  } catch (error: any) {
    console.error('Failed to add language:', error)
    const message = error.response?.data?.message || t('admin.failed_to_add_language')
    swal.error(message)
  } finally {
    isAdding.value = false
  }
}

const editLanguage = (language: Language) => {
  editingLanguage.value = { ...language }
}

const updateLanguage = async () => {
  if (!editingLanguage.value) return
  
  isUpdating.value = true
  try {
    await optimizedApiService.languages.update(editingLanguage.value.id, editingLanguage.value)
    await loadLanguages()
    editingLanguage.value = null
    swal.success(t('admin.language_updated_successfully'))
  } catch (error: any) {
    console.error('Failed to update language:', error)
    const message = error.response?.data?.message || t('admin.failed_to_update_language')
    swal.error(message)
  } finally {
    isUpdating.value = false
  }
}

const cancelEdit = () => {
  editingLanguage.value = null
}

const deleteLanguage = async (language: Language) => {
  const result = await swal.confirm(
    t('admin.delete_language'),
    t('admin.delete_language_confirmation', { name: language.native_name })
  )
  
  if (!result.isConfirmed) return
  
  try {
    await optimizedApiService.languages.delete(language.id)
    await loadLanguages()
    swal.success(t('admin.language_deleted_successfully'))
  } catch (error: any) {
    console.error('Failed to delete language:', error)
    const message = error.response?.data?.message || t('admin.failed_to_delete_language')
    swal.error(message)
  }
}

onMounted(() => {
  loadLanguages()
})
</script>
