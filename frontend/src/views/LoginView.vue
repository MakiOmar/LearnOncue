<template>
  <div class="min-h-screen bg-gradient-to-br from-primary-50 to-secondary-50 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <!-- Language Switcher -->
    <div class="absolute top-4 right-4" :class="{ 'left-4 right-auto': isRTL }">
      <LanguageSwitcher />
    </div>

    <div class="max-w-md w-full space-y-8">
      <!-- Header -->
      <div class="text-center">
        <div class="mx-auto h-16 w-16 bg-primary-600 rounded-full flex items-center justify-center">
          <svg class="h-8 w-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
          </svg>
        </div>
        <h2 class="mt-6 text-3xl font-bold text-secondary-900">
          LearnOnCue
        </h2>
        <p class="mt-2 text-sm text-secondary-600">
          {{ $t('auth.sign_in') }}
        </p>
      </div>

      <!-- Login Form -->
      <form class="mt-8 space-y-6" @submit.prevent="handleLogin">
        <div class="space-y-4">
          <!-- Email -->
          <div>
            <label for="email" class="block text-sm font-medium text-secondary-700">
              {{ $t('common.email') }}
            </label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              required
              class="input-field mt-1"
              :class="{ 'border-red-500': errors.email }"
              :placeholder="$t('auth.email_placeholder')"
            />
            <p v-if="errors.email" class="mt-1 text-sm text-red-600">
              {{ errors.email }}
            </p>
          </div>

          <!-- Password -->
          <div>
            <label for="password" class="block text-sm font-medium text-secondary-700">
              {{ $t('common.password') }}
            </label>
            <input
              id="password"
              v-model="form.password"
              type="password"
              required
              class="input-field mt-1"
              :class="{ 'border-red-500': errors.password }"
              :placeholder="$t('auth.password_placeholder')"
            />
            <p v-if="errors.password" class="mt-1 text-sm text-red-600">
              {{ errors.password }}
            </p>
          </div>
        </div>

        <!-- Error Message -->
        <div v-if="errorMessage" class="bg-red-50 border border-red-200 rounded-lg p-4">
          <p class="text-sm text-red-600">{{ errorMessage }}</p>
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
          {{ authStore.loading ? $t('common.loading') : $t('auth.sign_in') }}
        </button>

        <!-- Links -->
        <div class="flex items-center justify-between" :class="{ 'flex-row-reverse': isRTL }">
          <router-link
            to="/forgot-password"
            class="text-sm text-primary-600 hover:text-primary-500"
          >
            {{ $t('auth.forgot_password') }}
          </router-link>
          <router-link
            to="/register"
            class="text-sm text-primary-600 hover:text-primary-500"
          >
            {{ $t('auth.dont_have_account') }}
          </router-link>
        </div>
      </form>

      <!-- Demo Credentials -->
      <div class="mt-8 bg-secondary-50 rounded-lg p-4">
        <h3 class="text-sm font-medium text-secondary-900 mb-2">Demo Credentials:</h3>
        <div class="text-xs text-secondary-600 space-y-1">
          <p><strong>Admin:</strong> admin@learnoncue.com / password</p>
          <p><strong>Teacher:</strong> teacher@demoschool.edu.eg / password</p>
          <p><strong>Student:</strong> student@demoschool.edu.eg / password</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/stores/auth'
import { useLanguage } from '@/composables/useLanguage'
import LanguageSwitcher from '@/components/LanguageSwitcher.vue'

const router = useRouter()
const authStore = useAuthStore()
const { isRTL } = useLanguage()
const { t } = useI18n()

const form = reactive({
  email: '',
  password: ''
})

const errors = reactive({
  email: '',
  password: ''
})

const errorMessage = ref('')

const handleLogin = async () => {
  // Reset errors
  errors.email = ''
  errors.password = ''
  errorMessage.value = ''

  // Validate form
  if (!form.email) {
    errors.email = t('validation.required')
    return
  }

  if (!form.password) {
    errors.password = t('validation.required')
    return
  }

  // Attempt login
  const result = await authStore.login({
    email: form.email,
    password: form.password
  })

  if (result.success) {
    // Redirect based on user role
    if (authStore.isAdmin) {
      router.push('/admin/dashboard')
    } else if (authStore.isTeacher) {
      router.push(authStore.user?.approval_status === 'pending' ? '/teacher/pending' : '/teacher/dashboard')
    } else if (authStore.isStudent) {
      window.location.href = '/'
    } else {
      router.push('/dashboard')
    }
  } else {
    errorMessage.value = result.error || 'Login failed'
  }
}
</script> 