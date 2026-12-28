<template>
  <div class="min-h-screen bg-gray-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
      <div class="flex justify-center">
        <NuxtLink :to="localePath('/')" class="flex items-center space-x-2">
          <div class="w-10 h-10 bg-primary-600 rounded-lg flex items-center justify-center">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
            </svg>
          </div>
          <span class="text-2xl font-bold text-gray-900">LearnOnCue</span>
        </NuxtLink>
      </div>
      <h2 class="mt-6 text-center text-3xl font-bold text-gray-900">
        {{ $t('auth.forgot_password') }}
      </h2>
      <p class="mt-2 text-center text-sm text-gray-600">
        {{ $t('auth.forgot_password_description') }}
      </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
      <div class="bg-white py-8 px-4 shadow sm:rounded-lg sm:px-10">
        <!-- Success Message -->
        <div v-if="success" class="mb-6 p-4 bg-green-50 border border-green-200 rounded-md">
          <div class="flex">
            <div class="flex-shrink-0">
              <svg class="h-5 w-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
              </svg>
            </div>
            <div class="ml-3">
              <p class="text-sm text-green-800">
                {{ $t('auth.reset_link_sent') }}
              </p>
            </div>
          </div>
        </div>

        <!-- Error Message -->
        <div v-if="errors.general" class="mb-6 p-4 bg-red-50 border border-red-200 rounded-md">
          <div class="flex">
            <div class="flex-shrink-0">
              <svg class="h-5 w-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </div>
            <div class="ml-3">
              <p class="text-sm text-red-800">
                {{ errors.general }}
              </p>
            </div>
          </div>
        </div>

        <form v-if="!success" @submit.prevent="handleForgotPassword" class="space-y-6">
          <!-- Email -->
          <div>
            <label for="email" class="block text-sm font-medium text-gray-700">
              {{ $t('auth.email') }}
            </label>
            <div class="mt-1">
              <input
                id="email"
                v-model="form.email"
                name="email"
                type="email"
                autocomplete="email"
                required
                class="form-input"
                :class="{ 'border-error-500': errors.email }"
                :placeholder="$t('auth.email_placeholder')"
              />
            </div>
            <p v-if="errors.email" class="mt-1 text-sm text-error-600">
              {{ errors.email }}
            </p>
          </div>

          <!-- Submit Button -->
          <div>
            <button
              type="submit"
              :disabled="loading"
              class="btn-primary w-full flex justify-center"
            >
              <span v-if="loading" class="flex items-center">
                <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                {{ $t('auth.sending') }}...
              </span>
              <span v-else>{{ $t('auth.send_reset_link') }}</span>
            </button>
          </div>
        </form>

        <!-- Back to Login -->
        <div class="mt-6 text-center">
          <NuxtLink :to="localePath('/login')" class="font-medium text-primary-600 hover:text-primary-500">
            {{ $t('auth.back_to_login') }}
          </NuxtLink>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
const { localePath } = useLocalizedRoute()
const { t } = useLocale()

// SEO Meta
useHead({
  title: () => t('auth.forgot_password'),
  meta: [
    { name: 'description', content: 'Reset your LearnOnCue account password.' },
    { robots: 'noindex, nofollow' }
  ]
})

// Redirect if already authenticated
const { isAuthenticated } = useAuth()
if (isAuthenticated.value) {
  await navigateTo('/')
}

// Reactive data
const loading = ref(false)
const success = ref(false)
const errors = ref({})

const form = ref({
  email: ''
})

// Methods
const handleForgotPassword = async () => {
  loading.value = true
  errors.value = {}
  success.value = false

  try {
    const { forgotPassword } = useAuth()
    await forgotPassword(form.value.email)
    success.value = true
  } catch (error: any) {
    if (error.response?.status === 422) {
      errors.value = error.response.data.errors
    } else {
      errors.value = { general: error.message }
    }
  } finally {
    loading.value = false
  }
}
</script>
