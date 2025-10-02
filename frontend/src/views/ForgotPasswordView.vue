<template>
  <div class="min-h-screen bg-gradient-to-br from-primary-50 to-secondary-50 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
      <!-- Header -->
      <div class="text-center">
        <div class="mx-auto h-16 w-16 bg-primary-600 rounded-full flex items-center justify-center">
          <svg class="h-8 w-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
          </svg>
        </div>
        <h2 class="mt-6 text-3xl font-bold text-secondary-900">
          {{ $t('auth.forgot_password_title') }}
        </h2>
        <p class="mt-2 text-sm text-secondary-600">
          {{ $t('auth.forgot_password_subtitle') }}
        </p>
      </div>

      <!-- Form -->
      <form class="mt-8 space-y-6" @submit.prevent="handleSubmit">
        <div>
          <label for="email" class="block text-sm font-medium text-secondary-700">
            {{ $t('auth.email_address') }}
          </label>
          <input
            id="email"
            v-model="form.email"
            type="email"
            required
            class="input-field mt-1"
            :placeholder="$t('auth.email_placeholder')"
          />
        </div>

        <!-- Success/Error Messages -->
        <div v-if="message" :class="messageClass">
          <p class="text-sm">{{ message }}</p>
        </div>

        <!-- Submit Button -->
        <button
          type="submit"
          :disabled="authStore.loading"
          class="btn-primary w-full flex justify-center items-center"
        >
          <svg
            v-if="authStore.loading"
            class="animate-spin -ml-1 mr-3 h-5 w-5 text-white"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
          >
            <circle
              class="opacity-25"
              cx="12"
              cy="12"
              r="10"
              stroke="currentColor"
              stroke-width="4"
            ></circle>
            <path
              class="opacity-75"
              fill="currentColor"
              d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
            ></path>
          </svg>
          {{ authStore.loading ? $t('auth.sending') : $t('auth.send_reset_link') }}
        </button>

        <!-- Back to Login -->
        <div class="text-center">
          <router-link
            to="/login"
            class="text-sm text-primary-600 hover:text-primary-500"
          >
            {{ $t('auth.back_to_login') }}
          </router-link>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/stores/auth'

const { t } = useI18n()
const authStore = useAuthStore()

const form = reactive({
  email: ''
})

const message = ref('')
const isSuccess = ref(false)

const messageClass = computed(() => {
  return isSuccess.value
    ? 'bg-green-50 border border-green-200 rounded-lg p-4'
    : 'bg-red-50 border border-red-200 rounded-lg p-4'
})

const handleSubmit = async () => {
  if (!form.email) return

  const result = await authStore.forgotPassword(form.email)
  
  if (result.success) {
    message.value = t('auth.password_reset_link_sent')
    isSuccess.value = true
    form.email = ''
  } else {
    message.value = result.error || t('auth.failed_to_send_reset_link')
    isSuccess.value = false
  }
}
</script> 