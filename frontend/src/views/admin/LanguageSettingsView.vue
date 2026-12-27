<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
      <div>
        <h1 class="text-3xl font-bold text-slate-900">{{ $t('admin.language_settings') }}</h1>
        <p class="mt-2 text-slate-600">{{ $t('admin.language_settings_description') }}</p>
      </div>
      <button type="button" class="btn-primary min-h-10" @click="showAddForm = !showAddForm">
        {{ showAddForm ? $t('admin.close_add_language') : $t('admin.add_language') }}
      </button>
    </div>

    <SettingsSection v-if="showAddForm" :title="$t('admin.add_language')">
      <form class="space-y-4" @submit.prevent="addLanguage">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <SettingsField id="language_code" :label="$t('admin.language_code')" required>
            <input id="language_code" v-model="newLanguage.code" type="text" maxlength="5" required class="input-field w-full" :placeholder="$t('admin.language_code_placeholder')" />
          </SettingsField>
          <SettingsField id="language_name" :label="$t('admin.language_name')" required>
            <input id="language_name" v-model="newLanguage.name" type="text" required class="input-field w-full" :placeholder="$t('admin.language_name_placeholder')" />
          </SettingsField>
          <SettingsField id="native_name" :label="$t('admin.native_name')" required>
            <input id="native_name" v-model="newLanguage.native_name" type="text" required class="input-field w-full" :placeholder="$t('admin.native_name_placeholder')" />
          </SettingsField>
          <SettingsField id="language_flag" :label="$t('admin.flag')" :help="$t('admin.flag_help')">
            <input id="language_flag" v-model="newLanguage.flag" type="text" maxlength="10" class="input-field w-full" :placeholder="$t('admin.flag_placeholder')" />
          </SettingsField>
          <SettingsField id="language_sort" :label="$t('admin.sort_order')">
            <input id="language_sort" v-model.number="newLanguage.sort_order" type="number" min="0" class="input-field w-full" />
          </SettingsField>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <SettingsToggle v-model="newLanguage.is_rtl" :label="$t('admin.right_to_left')" />
          <SettingsToggle v-model="newLanguage.is_active" :label="$t('admin.active')" />
          <SettingsToggle v-model="newLanguage.is_default" :label="$t('admin.default_language')" />
        </div>
        <button type="submit" class="btn-primary min-h-10" :disabled="isAdding">
          {{ isAdding ? $t('common.saving') : $t('admin.add_language') }}
        </button>
      </form>
    </SettingsSection>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
      <div class="px-5 py-4 border-b border-slate-100">
        <h2 class="text-lg font-bold text-slate-900">{{ $t('admin.languages_list') }}</h2>
      </div>

      <div v-if="loading" class="p-8 text-center text-slate-600">{{ $t('common.loading') }}</div>

      <div v-else-if="loadError" class="p-8 text-center space-y-4">
        <p class="text-red-700">{{ $t('admin.failed_to_load_languages') }}</p>
        <button type="button" class="btn-primary" @click="loadLanguages">{{ $t('common.retry') }}</button>
      </div>

      <div v-else-if="languages.length === 0" class="p-8 text-center space-y-3">
        <p class="text-slate-700">{{ $t('admin.languages_empty') }}</p>
        <p class="text-sm text-slate-500">{{ $t('admin.languages_empty_action') }}</p>
        <button type="button" class="btn-primary" @click="showAddForm = true">{{ $t('admin.add_language') }}</button>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
          <thead class="bg-slate-50">
            <tr>
              <th class="px-4 py-3 text-start text-xs font-medium text-slate-500 uppercase">{{ $t('admin.language') }}</th>
              <th class="px-4 py-3 text-start text-xs font-medium text-slate-500 uppercase">{{ $t('admin.code') }}</th>
              <th class="px-4 py-3 text-start text-xs font-medium text-slate-500 uppercase">{{ $t('admin.direction') }}</th>
              <th class="px-4 py-3 text-start text-xs font-medium text-slate-500 uppercase">{{ $t('admin.status') }}</th>
              <th class="px-4 py-3 text-start text-xs font-medium text-slate-500 uppercase">{{ $t('admin.sort_order') }}</th>
              <th class="px-4 py-3 text-end text-xs font-medium text-slate-500 uppercase">{{ $t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="language in languages" :key="language.id">
              <td class="px-4 py-4">
                <div class="flex items-center gap-3">
                  <span class="text-lg">{{ language.flag }}</span>
                  <div>
                    <div class="text-sm font-medium text-slate-900">{{ language.native_name }}</div>
                    <div class="text-sm text-slate-500">{{ language.name }}</div>
                  </div>
                </div>
              </td>
              <td class="px-4 py-4 text-sm text-slate-900">{{ language.code }}</td>
              <td class="px-4 py-4">
                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="language.is_rtl ? 'bg-orange-100 text-orange-800' : 'bg-blue-100 text-blue-800'">
                  {{ language.is_rtl ? $t('admin.rtl') : $t('admin.ltr') }}
                </span>
              </td>
              <td class="px-4 py-4">
                <div class="flex flex-col gap-1">
                  <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="language.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                    {{ language.is_active ? $t('admin.active') : $t('admin.inactive') }}
                  </span>
                  <span v-if="language.is_default" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-purple-100 text-purple-800">
                    {{ $t('admin.default') }}
                  </span>
                </div>
              </td>
              <td class="px-4 py-4 text-sm text-slate-900">{{ language.sort_order }}</td>
              <td class="px-4 py-4">
                <div class="flex flex-wrap justify-end gap-2">
                  <button type="button" class="text-sm text-blue-700 min-h-10 px-2" :disabled="language.code === currentLanguageCode" @click="setAsCurrentLanguage(language)">
                    {{ language.code === currentLanguageCode ? $t('admin.current') : $t('admin.set_as_current') }}
                  </button>
                  <button type="button" class="text-sm text-primary-700 min-h-10 px-2" @click="editLanguage(language)">
                    {{ $t('common.edit') }}
                  </button>
                  <button
                    type="button"
                    class="text-sm text-red-700 min-h-10 px-2 disabled:opacity-50"
                    :disabled="language.is_default || (language.courses_count || 0) > 0"
                    @click="deleteLanguage(language)"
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

    <div v-if="editingLanguage" class="fixed inset-0 bg-slate-900/50 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
      <div class="bg-white w-full sm:max-w-lg sm:rounded-2xl rounded-t-2xl shadow-xl max-h-[90vh] overflow-y-auto">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="text-lg font-bold text-slate-900">{{ $t('admin.edit_language') }}</h3>
          <button type="button" class="min-h-10 px-2 text-slate-500" @click="cancelEdit">{{ $t('common.close') }}</button>
        </div>
        <form class="p-5 space-y-4" @submit.prevent="updateLanguage">
          <SettingsField id="edit_language_name" :label="$t('admin.language_name')" required>
            <input id="edit_language_name" v-model="editingLanguage.name" type="text" required class="input-field w-full" />
          </SettingsField>
          <SettingsField id="edit_native_name" :label="$t('admin.native_name')" required>
            <input id="edit_native_name" v-model="editingLanguage.native_name" type="text" required class="input-field w-full" />
          </SettingsField>
          <SettingsField id="edit_flag" :label="$t('admin.flag')" :help="$t('admin.flag_help')">
            <input id="edit_flag" v-model="editingLanguage.flag" type="text" maxlength="10" class="input-field w-full" />
          </SettingsField>
          <SettingsField id="edit_sort" :label="$t('admin.sort_order')">
            <input id="edit_sort" v-model.number="editingLanguage.sort_order" type="number" min="0" class="input-field w-full" />
          </SettingsField>
          <div class="grid grid-cols-1 gap-3">
            <SettingsToggle v-model="editingLanguage.is_rtl" :label="$t('admin.right_to_left')" />
            <SettingsToggle v-model="editingLanguage.is_active" :label="$t('admin.active')" />
            <SettingsToggle v-model="editingLanguage.is_default" :label="$t('admin.default_language')" />
          </div>
          <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" class="btn-secondary min-h-10" @click="cancelEdit">{{ $t('common.cancel') }}</button>
            <button type="submit" class="btn-primary min-h-10" :disabled="isUpdating">
              {{ isUpdating ? $t('common.saving') : $t('common.update') }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useSwal } from '@/composables/useSwal'
import { useLanguage } from '@/composables/useLanguage'
import { optimizedApiService } from '@/services/optimizedApi'
import SettingsSection from '@/components/settings/SettingsSection.vue'
import SettingsField from '@/components/settings/SettingsField.vue'
import SettingsToggle from '@/components/settings/SettingsToggle.vue'

const { t } = useI18n()
const { showToast, showConfirm } = useSwal()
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
const loading = ref(true)
const loadError = ref(false)
const isAdding = ref(false)
const isUpdating = ref(false)
const showAddForm = ref(false)
const editingLanguage = ref<Language | null>(null)

const blankLanguage = () => ({
  code: '',
  name: '',
  native_name: '',
  flag: '',
  is_rtl: false,
  is_active: true,
  is_default: false,
  sort_order: 0
})

const newLanguage = ref(blankLanguage())

const setAsCurrentLanguage = async (language: Language) => {
  setLanguage(language.code)
  showToast(t('admin.language_set_successfully'))
}

const loadLanguages = async () => {
  loading.value = true
  loadError.value = false
  try {
    const response = await optimizedApiService.languages.getLanguages()
    const data = response.data || response || []
    languages.value = Array.isArray(data) ? data : []
  } catch {
    loadError.value = true
    showToast(t('admin.failed_to_load_languages'), 'error')
  } finally {
    loading.value = false
  }
}

const addLanguage = async () => {
  isAdding.value = true
  try {
    await optimizedApiService.languages.create(newLanguage.value)
    await loadLanguages()
    newLanguage.value = blankLanguage()
    showAddForm.value = false
    showToast(t('admin.language_added_successfully'))
  } catch (error: any) {
    showToast(error.response?.data?.message || t('admin.failed_to_add_language'), 'error')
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
    showToast(t('admin.language_updated_successfully'))
  } catch (error: any) {
    showToast(error.response?.data?.message || t('admin.failed_to_update_language'), 'error')
  } finally {
    isUpdating.value = false
  }
}

const cancelEdit = () => {
  editingLanguage.value = null
}

const deleteLanguage = async (language: Language) => {
  const result = await showConfirm({
    title: t('common.delete_named', { name: language.native_name }),
    text: t('admin.delete_language_confirmation', { name: language.native_name }),
    confirmColor: 'red'
  })
  if (!result.isConfirmed) return

  try {
    await optimizedApiService.languages.delete(language.id)
    await loadLanguages()
    showToast(t('admin.language_deleted_successfully'))
  } catch (error: any) {
    showToast(error.response?.data?.message || t('admin.failed_to_delete_language'), 'error')
  }
}

onMounted(() => {
  loadLanguages()
})
</script>
