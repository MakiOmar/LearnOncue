<template>
  <div class="min-h-screen bg-gradient-to-br from-primary-50 to-secondary-50 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
      <!-- Header -->
      <div class="text-center">
        <div class="mx-auto h-16 w-16 bg-primary-600 rounded-full flex items-center justify-center">
          <svg class="h-8 w-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
          </svg>
        </div>
        <h2 class="mt-6 text-3xl font-bold text-secondary-900">
          {{ $t('auth.reset_password_title') }}
        </h2>
        <p class="mt-2 text-sm text-secondary-600">
          {{ $t('auth.new_password_placeholder') }}
        </p>
      </div>

      <!-- Form -->
      <form class="mt-8 space-y-6" @submit.prevent="handleSubmit">
        <div class="space-y-4">
          <!-- Email -->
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

          <!-- Token -->
          <div>
            <label for="token" class="block text-sm font-medium text-secondary-700">
              {{ $t('auth.reset_token') }}
            </label>
            <input
              id="token"
              v-model="form.token"
              type="text"
              required
              class="input-field mt-1"
              :placeholder="$t('auth.reset_token_placeholder')"
            />
          </div>

          <!-- New Password -->
          <div>
            <label for="password" class="block text-sm font-medium text-secondary-700">
              {{ $t('auth.new_password') }}
            </label>
            <input
              id="password"
              v-model="form.password"
              type="password"
              required
              class="input-field mt-1"
              :placeholder="$t('auth.new_password_placeholder')"
            />
          </div>

          <!-- Confirm Password -->
          <div>
            <label for="password_confirmation" class="block text-sm font-medium text-secondary-700">
              {{ $t('auth.confirm_password') }}
            </label>
            <input
              id="password_confirmation"
              v-model="form.password_confirmation"
              type="password"
              required
              class="input-field mt-1"
              :placeholder="$t('auth.confirm_password_placeholder')"
            />
          </div>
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
          {{ authStore.loading ? $t('auth.resetting') : $t('auth.reset_password') }}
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
import { ref, reactive, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const authStore = useAuthStore()

const form = reactive({
  email: '',
  token: '',
  password: '',
  password_confirmation: ''
})

const message = ref('')
const isSuccess = ref(false)

const messageClass = computed(() => {
  return isSuccess.value
    ? 'bg-green-50 border border-green-200 rounded-lg p-4'
    : 'bg-red-50 border border-red-200 rounded-lg p-4'
})

onMounted(() => {
  // Get token and email from URL params
  const token = route.query.token as string
  const email = route.query.email as string
  
  if (token) form.token = token
  if (email) form.email = email
})

const handleSubmit = async () => {
  if (form.password !== form.password_confirmation) {
    message.value = t('auth.passwords_dont_match')
    isSuccess.value = false
    return
  }

  const result = await authStore.resetPassword({
    email: form.email,
    token: form.token,
    password: form.password,
    password_confirmation: form.password_confirmation
  })
  
  if (result.success) {
    message.value = t('auth.password_reset_success_message')
    isSuccess.value = true
    setTimeout(() => {
      router.push('/login')
    }, 2000)
  } else {
    message.value = result.error || t('auth.failed_to_reset_password')
    isSuccess.value = false
  }
}
</script> 