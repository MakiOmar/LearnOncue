<template>
  <FormDialog
    :model-value="modelValue"
    :title="$t('queues.reject_title', { name: target })"
    size="sm"
    :saving="saving"
    :submit-label="$t('queues.reject')"
    :errors="errors"
    @update:model-value="$emit('update:modelValue', $event)"
    @submit="submit"
    @clear="clearError"
  >
    <FormField v-slot="{ attrs }" name="rejection_reason" :label="$t('queues.rejection_reason')" required :error="errors.rejection_reason">
      <textarea v-model="reason" v-bind="attrs" rows="4" maxlength="500" class="form-textarea" />
    </FormField>
  </FormDialog>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import FormDialog from '@/components/base/FormDialog.vue'
import FormField from '@/components/base/FormField.vue'
import { rules, useFormErrors } from '@/composables/useFormErrors'

const props = defineProps<{ modelValue: boolean; target: string; saving?: boolean }>()
const emit = defineEmits<{ 'update:modelValue': [value: boolean]; submit: [reason: string] }>()

const reason = ref('')
const { errors, validate, clearError } = useFormErrors()

watch(
  () => props.modelValue,
  (open) => {
    if (!open) return
    reason.value = ''
    clearError()
  },
)

const submit = () => {
  if (validate({ rejection_reason: reason.value }, { rejection_reason: [rules.required, rules.maxLength(500)] })) emit('submit', reason.value.trim())
}
</script>
