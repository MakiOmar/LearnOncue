<template>
  <div class="space-y-6">
    <div>
      <h3 class="text-lg font-bold text-slate-900">{{ $t('courses.course_settings') }}</h3>
      <p class="mt-1 text-sm text-slate-600">{{ $t('courses.course_settings_description') }}</p>
    </div>

    <SettingsSection :title="$t('courses.certificate_settings')" :description="$t('courses.certificate_settings_help')">
      <SettingsToggle
        id="certificate_available"
        v-model="isCertificateAvailable"
        :label="$t('courses.enable_certificate')"
      />
      <SettingsField v-if="isCertificateAvailable" id="certificate_template" :label="$t('courses.certificate_template')">
        <select id="certificate_template" v-model="certificateTemplate" class="form-select w-full">
          <option value="">{{ $t('courses.select_certificate_template') }}</option>
          <option value="default">{{ $t('courses.default_template') }}</option>
          <option value="professional">{{ $t('courses.professional_template') }}</option>
          <option value="modern">{{ $t('courses.modern_template') }}</option>
        </select>
      </SettingsField>
    </SettingsSection>

    <SettingsSection :title="$t('courses.enrollment_settings')" :description="$t('courses.enrollment_settings_help')">
      <SettingsField id="max_students" :label="$t('courses.max_students')" :help="$t('courses.max_students_help')">
        <input
          id="max_students"
          v-model.number="settings.max_students"
          type="number"
          min="0"
          class="input-field w-full"
          :placeholder="$t('courses.unlimited')"
        />
      </SettingsField>
      <SettingsToggle id="auto_enroll" v-model="settings.auto_enroll" :label="$t('courses.auto_enroll_on_purchase')" />
      <SettingsToggle id="require_approval" v-model="settings.require_approval" :label="$t('courses.require_enrollment_approval')" />
    </SettingsSection>

    <SettingsSection :title="$t('courses.access_settings')" :description="$t('courses.access_settings_help')">
      <SettingsField id="access_duration" :label="$t('courses.access_duration')" :help="$t('courses.access_duration_help')">
        <div class="flex flex-col sm:flex-row gap-3">
          <input
            id="access_duration"
            v-model.number="settings.access_duration"
            type="number"
            min="0"
            class="input-field sm:w-40"
            :placeholder="$t('courses.unlimited')"
          />
          <select v-model="settings.access_duration_unit" :aria-label="$t('courses.access_duration')" class="form-select sm:w-40">
            <option value="days">{{ $t('courses.days') }}</option>
            <option value="months">{{ $t('courses.months') }}</option>
            <option value="years">{{ $t('courses.years') }}</option>
          </select>
        </div>
      </SettingsField>
      <SettingsToggle id="drip_content" v-model="settings.drip_content" :label="$t('courses.enable_drip_content')" />
    </SettingsSection>

    <SettingsSection :title="$t('courses.completion_settings')" :description="$t('courses.completion_settings_help')">
      <SettingsField id="completion_percentage" :label="$t('courses.completion_percentage')" :help="$t('courses.completion_percentage_help')">
        <input
          id="completion_percentage"
          v-model.number="settings.completion_percentage"
          type="number"
          min="0"
          max="100"
          class="input-field w-full"
          placeholder="100"
        />
      </SettingsField>
      <SettingsToggle id="require_quiz_pass" v-model="settings.require_quiz_pass" :label="$t('courses.require_quiz_pass_for_completion')" />
    </SettingsSection>
  </div>
</template>

<script setup lang="ts">
import SettingsSection from '@/components/settings/SettingsSection.vue'
import SettingsField from '@/components/settings/SettingsField.vue'
import SettingsToggle from '@/components/settings/SettingsToggle.vue'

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

defineProps<{
  courseId: string | number
}>()

const settings = defineModel<CourseSettings>('settings', { required: true })
const isCertificateAvailable = defineModel<boolean>('isCertificateAvailable', { required: true })
const certificateTemplate = defineModel<string>('certificateTemplate', { required: true })
</script>
