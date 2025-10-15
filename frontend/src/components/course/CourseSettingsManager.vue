<template>
  <div class="space-y-8">
    <div>
      <h3 class="text-lg font-medium text-gray-900 mb-4">{{ $t('courses.course_settings') }}</h3>
      <p class="text-sm text-gray-600 mb-6">{{ $t('courses.course_settings_description') }}</p>
    </div>

    <!-- Certificate Settings -->
    <div class="border border-gray-200 rounded-lg p-6">
      <h4 class="text-md font-medium text-gray-900 mb-4">{{ $t('courses.certificate_settings') }}</h4>
      
      <div class="space-y-4">
        <div class="flex items-center">
          <input
            v-model="settings.is_certificate_available"
            type="checkbox"
            id="certificate_available"
            class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
          />
          <label for="certificate_available" class="ml-3 text-sm text-gray-900">
            {{ $t('courses.enable_certificate') }}
          </label>
        </div>

        <div v-if="settings.is_certificate_available">
          <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ $t('courses.certificate_template') }}
          </label>
          <select
            v-model="settings.certificate_template"
            class="w-full px-4 py-3 border border-gray-300 rounded-lg"
          >
            <option value="">{{ $t('courses.select_certificate_template') }}</option>
            <option value="default">{{ $t('courses.default_template') }}</option>
            <option value="professional">{{ $t('courses.professional_template') }}</option>
            <option value="modern">{{ $t('courses.modern_template') }}</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Enrollment Settings -->
    <div class="border border-gray-200 rounded-lg p-6">
      <h4 class="text-md font-medium text-gray-900 mb-4">{{ $t('courses.enrollment_settings') }}</h4>
      
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ $t('courses.max_students') }}
          </label>
          <input
            v-model="settings.max_students"
            type="number"
            min="0"
            class="w-full px-4 py-3 border border-gray-300 rounded-lg"
            :placeholder="$t('courses.unlimited')"
          />
          <p class="mt-1 text-xs text-gray-500">{{ $t('courses.max_students_help') }}</p>
        </div>

        <div class="flex items-center">
          <input
            v-model="settings.auto_enroll"
            type="checkbox"
            id="auto_enroll"
            class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
          />
          <label for="auto_enroll" class="ml-3 text-sm text-gray-900">
            {{ $t('courses.auto_enroll_on_purchase') }}
          </label>
        </div>

        <div class="flex items-center">
          <input
            v-model="settings.require_approval"
            type="checkbox"
            id="require_approval"
            class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
          />
          <label for="require_approval" class="ml-3 text-sm text-gray-900">
            {{ $t('courses.require_enrollment_approval') }}
          </label>
        </div>
      </div>
    </div>

    <!-- Access Settings -->
    <div class="border border-gray-200 rounded-lg p-6">
      <h4 class="text-md font-medium text-gray-900 mb-4">{{ $t('courses.access_settings') }}</h4>
      
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ $t('courses.access_duration') }}
          </label>
          <div class="flex items-center space-x-3">
            <input
              v-model="settings.access_duration"
              type="number"
              min="0"
              class="w-32 px-4 py-3 border border-gray-300 rounded-lg"
              :placeholder="$t('courses.unlimited')"
            />
            <select
              v-model="settings.access_duration_unit"
              class="px-4 py-3 border border-gray-300 rounded-lg"
            >
              <option value="days">{{ $t('courses.days') }}</option>
              <option value="months">{{ $t('courses.months') }}</option>
              <option value="years">{{ $t('courses.years') }}</option>
            </select>
          </div>
          <p class="mt-1 text-xs text-gray-500">{{ $t('courses.access_duration_help') }}</p>
        </div>

        <div class="flex items-center">
          <input
            v-model="settings.drip_content"
            type="checkbox"
            id="drip_content"
            class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
          />
          <label for="drip_content" class="ml-3 text-sm text-gray-900">
            {{ $t('courses.enable_drip_content') }}
          </label>
        </div>
      </div>
    </div>

    <!-- Completion Settings -->
    <div class="border border-gray-200 rounded-lg p-6">
      <h4 class="text-md font-medium text-gray-900 mb-4">{{ $t('courses.completion_settings') }}</h4>
      
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ $t('courses.completion_percentage') }}
          </label>
          <input
            v-model="settings.completion_percentage"
            type="number"
            min="0"
            max="100"
            class="w-full px-4 py-3 border border-gray-300 rounded-lg"
            placeholder="100"
          />
          <p class="mt-1 text-xs text-gray-500">{{ $t('courses.completion_percentage_help') }}</p>
        </div>

        <div class="flex items-center">
          <input
            v-model="settings.require_quiz_pass"
            type="checkbox"
            id="require_quiz_pass"
            class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
          />
          <label for="require_quiz_pass" class="ml-3 text-sm text-gray-900">
            {{ $t('courses.require_quiz_pass_for_completion') }}
          </label>
        </div>
      </div>
    </div>

    <!-- Save Button -->
    <div class="flex justify-end pt-4 border-t border-gray-200">
      <button
        @click="saveSettings"
        :disabled="saving"
        class="px-6 py-3 bg-primary-600 text-white rounded-lg hover:bg-primary-700 disabled:opacity-50 flex items-center"
      >
        <svg v-if="saving" class="animate-spin h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        {{ $t('common.save_changes') }}
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from '@/composables/useToast'

const props = defineProps<{
  courseId: string | number
}>()

const { t } = useI18n()
const { showToast } = useToast()
const saving = ref(false)

const settings = ref({
  is_certificate_available: false,
  certificate_template: '',
  max_students: null,
  auto_enroll: true,
  require_approval: false,
  access_duration: null,
  access_duration_unit: 'months',
  drip_content: false,
  completion_percentage: 100,
  require_quiz_pass: false
})

const saveSettings = async () => {
  saving.value = true
  try {
    // TODO: Save settings to API
    showToast(t('courses.settings_saved_successfully'), 'success')
  } catch (error) {
    showToast(t('courses.error_saving_settings'), 'error')
  } finally {
    saving.value = false
  }
}
</script>

