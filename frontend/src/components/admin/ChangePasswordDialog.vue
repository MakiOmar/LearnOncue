<template>
  <FormDialog
    :model-value="!!user"
    :title="$t('users.change_password_title', { name: user?.name || user?.email || '' })"
    :subtitle="self ? $t('users.change_own_password_description') : $t('users.change_password_description')"
    size="sm"
    :saving="saving"
    :submit-label="$t('users.change_password')"
    :errors="errors"
    @update:model-value="$emit('close')"
    @submit="submit"
    @clear="clearError"
  >
    <FormField v-slot="{ attrs }" name="password" :label="$t('users.new_password')" required :hint="$t('users.password_hint')" :error="errors.password">
      <input v-model="form.password" v-bind="attrs" :type="inputType" dir="ltr" class="input-field" autocomplete="new-password" />
    </FormField>
    <FormField v-slot="{ attrs }" name="password_confirmation" :label="$t('users.confirm_new_password')" required :error="errors.password_confirmation">
      <input v-model="form.password_confirmation" v-bind="attrs" :type="inputType" dir="ltr" class="input-field" autocomplete="new-password" />
    </FormField>
    <CheckboxField v-model="visible" :label="$t('users.show_password')" />
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import CheckboxField from '@/components/base/CheckboxField.vue'
import FormDialog from '@/components/base/FormDialog.vue'
import FormField from '@/components/base/FormField.vue'
import { apiErrorMessage, rules, useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { usersAPI } from '@/services/api'

const props = defineProps<{ user: { id: number; name?: string; email?: string } | null; self?: boolean }>()
const emit = defineEmits<{ close: [] }>()

const { t } = useI18n()
const { showToast } = useToast()
const { errors, validate, clearError, applyServerErrors } = useFormErrors()

const blank = () => ({ password: '', password_confirmation: '' })
const form = ref(blank())
const visible = ref(false)
const saving = ref(false)
const inputType = computed(() => (visible.value ? 'text' : 'password'))

watch(
  () => props.user,
  () => {
    form.value = blank()
    visible.value = false
    clearError()
  },
)

const submit = async () => {
  const user = props.user
  if (!user || saving.value) return
  const valid = validate(form.value, {
    password: [rules.required, rules.minLength(8, 'validation.password_min'), rules.maxLength(255)],
    password_confirmation: [rules.required, rules.matches('password')],
  })
  if (!valid) return
  saving.value = true
  try {
    await usersAPI.changePassword(user.id, form.value)
    showToast(t('users.password_changed', { name: user.name || user.email }), 'success')
    emit('close')
  } catch (err) {
    if (!applyServerErrors(err)) showToast(apiErrorMessage(err), 'error')
  } finally {
    saving.value = false
  }
}
</script>
