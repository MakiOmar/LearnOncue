<template>
  <div class="min-h-screen bg-gradient-to-br from-primary-50 to-secondary-50 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <!-- Language Switcher -->
    <div class="absolute end-4 top-4">
      <LanguageSwitcher />
    </div>

    <div class="max-w-md w-full space-y-8">
      <!-- Header -->
      <div class="text-center">
        <SiteLogo
          :settings="brand"
          :alt="brandName"
          single-size
          surface="light"
          :tile-background="tileColor"
          img-class="mx-auto shrink-0 object-contain"
          tile-class="mx-auto shrink-0 flex items-center justify-center rounded-2xl text-2xl font-bold text-white"
        />
        <h1
          class="font-bold text-secondary-900"
          :class="showBrandName ? 'mt-6 text-3xl' : 'sr-only'"
        >
          {{ brandName }}
        </h1>
        <p class="mt-2 text-sm text-secondary-600">
          {{ $t('auth.sign_in') }}
        </p>
      </div>

      <!-- Login Form -->
      <form novalidate class="mt-8 space-y-6" @submit.prevent="handleLogin">
        <div class="space-y-4">
          <!-- Email -->
          <div>
            <label for="email" class="block text-sm font-medium text-secondary-700">
              {{ $t('common.email') }}
            </label>
            <input
              id="email"
              v-model="form.email"
              autocomplete="email"
              :aria-invalid="errors.email ? 'true' : undefined"
              :aria-describedby="errors.email ? 'email-error' : undefined"
              type="email"
              required
              class="input-field mt-1"
              :class="{ 'border-red-500': errors.email }"
              :placeholder="$t('auth.email_placeholder')"
            />
            <p v-if="errors.email" id="email-error" class="mt-1 text-sm text-red-700">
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
              autocomplete="current-password"
              :aria-invalid="errors.password ? 'true' : undefined"
              :aria-describedby="errors.password ? 'password-error' : undefined"
              type="password"
              required
              class="input-field mt-1"
              :class="{ 'border-red-500': errors.password }"
              :placeholder="$t('auth.password_placeholder')"
            />
            <p v-if="errors.password" id="password-error" class="mt-1 text-sm text-red-700">
              {{ errors.password }}
            </p>
          </div>
        </div>

        <!-- Error Message -->
        <div v-if="errorMessage" role="alert" class="bg-red-50 border border-red-200 rounded-lg p-4">
          <p class="text-sm text-red-800">{{ errorMessage }}</p>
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
        <div class="flex flex-wrap items-center justify-between gap-2">
          <router-link
            to="/forgot-password"
            class="btn-link inline-flex min-h-10 items-center text-sm"
          >
            {{ $t('auth.forgot_password') }}
          </router-link>
          <router-link
            to="/register"
            class="btn-link inline-flex min-h-10 items-center text-sm"
          >
            {{ $t('auth.dont_have_account') }}
          </router-link>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/stores/auth'
import { openStudentArea } from '@/utils/publicSite'
import { useSiteBrand } from '@/composables/useSiteBrand'
import SiteLogo from '@/components/SiteLogo.vue'
import { shouldShowSiteNameBesideLogo } from '@/lib/siteLogo'
import LanguageSwitcher from '@/components/LanguageSwitcher.vue'

const { brand, brandName, tileColor, load } = useSiteBrand()
const showBrandName = computed(() => shouldShowSiteNameBesideLogo(brand.value) && Boolean(brandName.value))

onMounted(() => {
  void load()
})

const router = useRouter()
const authStore = useAuthStore()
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
  if (!form.email) errors.email = t('validation.required')
  if (!form.password) errors.password = t('validation.required')
  if (errors.email || errors.password) {
    document.getElementById(errors.email ? 'email' : 'password')?.focus()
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
      openStudentArea()
    } else {
      router.push('/login')
    }
  } else {
    errorMessage.value = result.error || t('auth.login_error')
  }
}
</script> 