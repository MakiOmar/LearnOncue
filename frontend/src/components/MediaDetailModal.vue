<template>
  <FormDialog
    :model-value="true"
    size="lg"
    :title="$t('media.attachment_details')"
    :saving="saving"
    :submit-label="$t('media.save_changes')"
    :errors="errors"
    @update:model-value="$emit('close')"
    @submit="saveChanges"
    @clear="clearError"
  >
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="min-w-0 space-y-4">
        <div class="flex min-h-40 items-center justify-center overflow-hidden rounded-container bg-slate-100">
          <img v-if="media.type === 'image'" :src="media.url" :alt="media.alt_text || media.title" class="max-h-72 w-full object-contain" />
          <video v-else-if="media.type === 'video'" :src="media.url" controls class="w-full" />
          <audio v-else-if="media.type === 'audio'" :src="media.url" controls class="m-4 w-full" />
          <DocumentIcon v-else class="h-16 w-16 text-slate-500" aria-hidden="true" />
        </div>
        <dl class="space-y-2 rounded-container bg-slate-50 p-4 text-sm">
          <div v-for="[label, value] in details" :key="label" class="flex justify-between gap-4">
            <dt class="shrink-0 text-slate-600">{{ label }}</dt>
            <dd class="min-w-0 break-words text-end font-medium text-slate-900"><bdi>{{ value }}</bdi></dd>
          </div>
        </dl>
        <FormField v-slot="{ attrs }" name="url" :label="$t('media.file_url')">
          <div class="flex gap-2">
            <input v-bind="attrs" :value="media.url" readonly dir="ltr" class="input-field flex-1 bg-slate-50" />
            <button type="button" class="btn-secondary" @click="copyUrl">{{ $t('media.copy_url') }}</button>
          </div>
        </FormField>
      </div>
      <div class="min-w-0 space-y-4">
        <FormField v-slot="{ attrs }" name="title" :label="$t('media.title')" :error="errors.title">
          <input v-model="form.title" v-bind="attrs" class="input-field" />
        </FormField>
        <FormField v-if="media.type === 'image'" v-slot="{ attrs }" name="alt_text" :label="$t('media.alt_text')" :error="errors.alt_text">
          <input v-model="form.alt_text" v-bind="attrs" class="input-field" />
        </FormField>
        <FormField v-slot="{ attrs }" name="caption" :label="$t('media.caption')" :error="errors.caption">
          <input v-model="form.caption" v-bind="attrs" class="input-field" />
        </FormField>
        <FormField v-slot="{ attrs }" name="description" :label="$t('media.description')" :error="errors.description">
          <textarea v-model="form.description" v-bind="attrs" rows="4" class="form-textarea" />
        </FormField>
      </div>
    </div>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { DocumentIcon } from '@heroicons/vue/24/outline'
import FormDialog from '@/components/base/FormDialog.vue'
import FormField from '@/components/base/FormField.vue'
import { apiErrorMessage, rules, useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { mediaAPI } from '@/services/api'
import { formatBytes, formatDate } from '@/utils/format'
import { mediaFileName, mediaTypeLabel } from '@/utils/media'

const props = defineProps<{ media: any }>()
const emit = defineEmits<{ close: []; updated: [] }>()
const { t } = useI18n()
const { showToast } = useToast()
const { errors, validate, clearError, applyServerErrors } = useFormErrors()
const saving = ref(false)
const form = ref({
  title: props.media.title || '',
  alt_text: props.media.alt_text || '',
  caption: props.media.caption || '',
  description: props.media.description || '',
})

const details = computed(() => [
  [t('media.file_name'), mediaFileName(props.media)],
  [t('media.file_type'), mediaTypeLabel(props.media)],
  [t('media.file_size'), formatBytes(props.media.file_size)],
  ...(props.media.width && props.media.height ? [[t('media.dimensions'), `${props.media.width} × ${props.media.height}`]] : []),
  [t('media.uploaded_on'), formatDate(props.media.created_at)],
])

const saveChanges = async () => {
  if (saving.value || !validate(form.value, { title: [rules.maxLength(255)] })) return
  saving.value = true
  try {
    await mediaAPI.updateMedia(props.media.id, form.value)
    showToast(t('media.media_updated'), 'success')
    emit('updated')
  } catch (error) {
    if (!applyServerErrors(error)) showToast(apiErrorMessage(error), 'error')
  } finally {
    saving.value = false
  }
}

const copyUrl = async () => {
  try {
    await navigator.clipboard.writeText(props.media.url)
    showToast(t('media.url_copied'), 'success')
  } catch {
    showToast(t('ui.generic_error'), 'error')
  }
}
</script>
