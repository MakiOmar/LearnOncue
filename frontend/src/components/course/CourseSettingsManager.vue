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
            v-model="localCertificateAvailable"
            type="checkbox"
            id="certificate_available"
            class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
          />
          <label for="certificate_available" class="ml-3 text-sm text-gray-900">
            {{ $t('courses.enable_certificate') }}
          </label>
        </div>

        <div v-if="localCertificateAvailable">
          <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ $t('courses.certificate_template') }}
          </label>
          <select
            v-model="localCertificateTemplate"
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
            v-model.number="localSettings.max_students"
            type="number"
            min="0"
            class="w-full px-4 py-3 border border-gray-300 rounded-lg"
            :placeholder="$t('courses.unlimited')"
          />
          <p class="mt-1 text-xs text-gray-500">{{ $t('courses.max_students_help') }}</p>
        </div>

        <div class="flex items-center">
          <input
            v-model="localSettings.auto_enroll"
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
            v-model="localSettings.require_approval"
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
              v-model.number="localSettings.access_duration"
              type="number"
              min="0"
              class="w-32 px-4 py-3 border border-gray-300 rounded-lg"
              :placeholder="$t('courses.unlimited')"
            />
            <select
              v-model="localSettings.access_duration_unit"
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
            v-model="localSettings.drip_content"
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
            v-model.number="localSettings.completion_percentage"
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
            v-model="localSettings.require_quiz_pass"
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
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'

interface CourseSettings {
  max_students: number | null
  auto_enroll: boolean
  require_approval: boolean
  access_duration: number | null
  access_duration_unit: string
  drip_content: boolean
  completion_percentage: number
  require_quiz_pass: boolean
}

const props = defineProps<{
  settings: CourseSettings
  isCertificateAvailable: boolean
  certificateTemplate: string
  courseId: string | number
}>()

const emit = defineEmits<{
  'update:settings': [value: CourseSettings]
  'update:isCertificateAvailable': [value: boolean]
  'update:certificateTemplate': [value: string]
}>()

const { t } = useI18n()

const localSettings = ref<CourseSettings>({ ...props.settings })
const localCertificateAvailable = ref(props.isCertificateAvailable)
const localCertificateTemplate = ref(props.certificateTemplate)

watch(
  () => props.settings,
  (newVal) => {
    localSettings.value = { ...newVal }
  },
  { deep: true }
)

watch(
  () => props.isCertificateAvailable,
  (newVal) => {
    localCertificateAvailable.value = newVal
  }
)

watch(
  () => props.certificateTemplate,
  (newVal) => {
    localCertificateTemplate.value = newVal
  }
)

watch(localSettings, (newVal) => {
  emit('update:settings', { ...newVal })
}, { deep: true })

watch(localCertificateAvailable, (newVal) => {
  emit('update:isCertificateAvailable', newVal)
})

watch(localCertificateTemplate, (newVal) => {
  emit('update:certificateTemplate', newVal)
})
</script>
