<template>
  <main class="relative flex min-h-screen items-center justify-center bg-slate-50 px-4 pb-12 pt-20">
    <div class="absolute end-4 top-4">
      <LanguageSwitcher />
    </div>

    <div class="card w-full max-w-md !p-6 sm:!p-8">
      <div v-if="registered" class="space-y-4 text-center" role="status">
        <CheckCircleIcon class="mx-auto h-12 w-12 text-emerald-600" aria-hidden="true" />
        <h1 ref="doneHeading" tabindex="-1" class="text-2xl font-bold text-slate-900 outline-none">{{ $t('auth.account_created') }}</h1>
        <p class="text-sm text-slate-600">{{ $t('auth.account_created_body', { name: form.name }) }}</p>
        <button type="button" class="btn-primary w-full" @click="openStudentArea()">{{ $t('auth.go_to_student_area') }}</button>
      </div>

      <template v-else>
        <h1 class="text-2xl font-bold text-slate-900">{{ $t('auth.create_account') }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ $t('auth.create_account_subtitle') }}</p>

        <form novalidate class="mt-6 space-y-4" @submit.prevent="submit" @input="onInput">
          <FormErrorSummary :errors="errors" />
          <p v-if="failure" role="alert" class="rounded-control border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ failure }}</p>

          <FormField v-slot="{ attrs }" name="name" :label="$t('common.name')" required :error="errors.name">
            <input v-model="form.name" v-bind="attrs" autocomplete="name" class="input-field" />
          </FormField>
          <FormField v-slot="{ attrs }" name="email" :label="$t('common.email')" required :error="errors.email">
            <input v-model="form.email" v-bind="attrs" type="email" dir="ltr" autocomplete="email" class="input-field" />
          </FormField>
          <FormField v-slot="{ attrs }" name="password" :label="$t('common.password')" required :hint="$t('validation.password_min', { min: 8 })" :error="errors.password">
            <input v-model="form.password" v-bind="attrs" type="password" autocomplete="new-password" class="input-field" />
          </FormField>
          <FormField v-slot="{ attrs }" name="password_confirmation" :label="$t('auth.confirm_password')" required :error="errors.password_confirmation">
            <input v-model="form.password_confirmation" v-bind="attrs" type="password" autocomplete="new-password" class="input-field" />
          </FormField>
          <FormField
            v-slot="{ attrs }"
            name="role"
            :label="$t('auth.account_type')"
            required
            :hint="$t(form.role === 'teacher' ? 'auth.teacher_role_hint' : 'auth.student_role_hint')"
            :error="errors.role"
          >
            <select v-model="form.role" v-bind="attrs" class="form-select">
              <option value="student">{{ $t('roles.student') }}</option>
              <option value="teacher">{{ $t('roles.teacher') }}</option>
            </select>
          </FormField>

          <button type="submit" class="btn-primary w-full" :class="{ 'btn-loading': authStore.loading }" :disabled="authStore.loading">
            {{ authStore.loading ? $t('common.loading') : $t('auth.create_account') }}
          </button>
        </form>

        <p class="mt-4 text-center text-sm text-slate-600">
          {{ $t('auth.already_have_account') }}
          <router-link to="/login" class="btn-link inline-flex min-h-10 items-center">{{ $t('auth.sign_in') }}</router-link>
        </p>
      </template>
    </div>
  </main>
</template>

<script setup lang="ts">
import { nextTick, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import { CheckCircleIcon } from '@heroicons/vue/24/outline'
import FormErrorSummary from '@/components/base/FormErrorSummary.vue'
import FormField from '@/components/base/FormField.vue'
import LanguageSwitcher from '@/components/LanguageSwitcher.vue'
import { rules, useFormErrors } from '@/composables/useFormErrors'
import { useAuthStore } from '@/stores/auth'
import { openStudentArea } from '@/utils/publicSite'

const { t } = useI18n()
const authStore = useAuthStore()
const router = useRouter()
const { errors, validate, clearError, setErrors } = useFormErrors()
const failure = ref('')
const registered = ref(false)
const doneHeading = ref<HTMLElement | null>(null)
const form = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  role: 'student',
})

const onInput = (event: Event) => {
  const name = (event.target as HTMLInputElement).name
  if (name && errors.value[name]) clearError(name)
}

const submit = async () => {
  failure.value = ''
  const valid = validate(form, {
    name: [rules.required, rules.maxLength(255)],
    email: [rules.required, rules.email, rules.maxLength(255)],
    password: [rules.required, rules.minLength(8, 'validation.password_min')],
    password_confirmation: [rules.required, rules.matches('password')],
    role: [rules.required],
  })
  if (!valid) return

  const result = await authStore.register({ ...form, name: form.name.trim(), email: form.email.trim() })
  if (!result.success) {
    if (result.errors && Object.keys(result.errors).length) setErrors(result.errors)
    else failure.value = t('auth.register_error')
    return
  }
  if (form.role === 'teacher') {
    router.push('/teacher/pending')
    return
  }
  registered.value = true
  await nextTick()
  doneHeading.value?.focus()
}
</script>
