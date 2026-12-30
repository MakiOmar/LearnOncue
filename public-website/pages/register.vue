<template>
  <div class="min-h-screen bg-slate-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
      <div class="flex justify-center">
        <NuxtLink :to="localePath('/')" class="flex items-center gap-2">
          <div class="w-10 h-10 rounded-xl flex items-center justify-center text-white font-bold" :style="{ background: brandPrimary }">
            {{ brandName.charAt(0) }}
          </div>
          <span class="text-2xl font-extrabold text-slate-900">{{ brandName }}</span>
        </NuxtLink>
      </div>
      <h2 class="mt-6 text-center text-3xl font-bold text-gray-900">
        {{ $t('auth.create_your_account') }}
      </h2>
      <p class="mt-2 text-center text-sm text-gray-600">
        {{ $t('auth.or') }}
        <NuxtLink :to="localePath('/login')" class="font-medium text-primary-600 hover:text-primary-500">
          {{ $t('auth.sign_in_existing') }}
        </NuxtLink>
      </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
      <div class="bg-white py-8 px-4 shadow-sm border border-slate-100 sm:rounded-2xl sm:px-10">
        <form @submit.prevent="handleRegister" class="space-y-6">
          <!-- Name -->
          <div>
            <label for="name" class="block text-sm font-medium text-gray-700">
              {{ $t('auth.name') }}
            </label>
            <div class="mt-1">
              <input
                id="name"
                v-model="form.name"
                name="name"
                type="text"
                autocomplete="name"
                required
                class="form-input"
                :class="{ 'border-error-500': errors.name }"
                :placeholder="$t('auth.name_placeholder')"
              />
            </div>
            <p v-if="errors.name" class="mt-1 text-sm text-error-600">
              {{ errors.name }}
            </p>
          </div>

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

          <!-- Phone -->
          <div>
            <label for="phone" class="block text-sm font-medium text-gray-700">
              {{ $t('auth.phone') }}
            </label>
            <div class="mt-1">
              <input
                id="phone"
                v-model="form.phone"
                name="phone"
                type="tel"
                autocomplete="tel"
                class="form-input"
                :class="{ 'border-error-500': errors.phone }"
                :placeholder="$t('auth.phone_placeholder')"
              />
            </div>
            <p v-if="errors.phone" class="mt-1 text-sm text-error-600">
              {{ errors.phone }}
            </p>
          </div>

          <div v-if="form.role === 'student'">
            <label class="block text-sm font-medium text-gray-700">{{ $t('courses.educational_stage') }}</label>
            <select v-model="form.educational_stage_id" class="form-select mt-1" @change="loadLevels">
              <option value="">{{ $t('courses.all_stages') }}</option>
              <option v-for="stage in stages" :key="stage.id" :value="stage.id">{{ stage.name }}</option>
            </select>
          </div>
          <div v-if="form.role === 'student'">
            <label class="block text-sm font-medium text-gray-700">{{ $t('courses.level') }}</label>
            <select v-model="form.level_id" class="form-select mt-1">
              <option value="">{{ $t('courses.all_levels') }}</option>
              <option v-for="level in levels" :key="level.id" :value="level.id">{{ level.name }}</option>
            </select>
          </div>

          <!-- Role -->
          <div>
            <label for="role" class="block text-sm font-medium text-gray-700">
              {{ $t('auth.i_want_to') }}
            </label>
            <div class="mt-1">
              <select
                id="role"
                v-model="form.role"
                name="role"
                required
                class="form-select"
                :class="{ 'border-error-500': errors.role }"
              >
                <option value="">{{ $t('auth.select_role') }}</option>
                <option value="student">{{ $t('auth.learn_courses') }}</option>
                <option value="teacher">{{ $t('auth.teach_courses') }}</option>
              </select>
            </div>
            <p v-if="errors.role" class="mt-1 text-sm text-error-600">
              {{ errors.role }}
            </p>
          </div>

          <!-- Password -->
          <div>
            <label for="password" class="block text-sm font-medium text-gray-700">
              {{ $t('auth.password') }}
            </label>
            <div class="mt-1 relative">
              <input
                id="password"
                v-model="form.password"
                name="password"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="new-password"
                required
                class="form-input pr-10"
                :class="{ 'border-error-500': errors.password }"
                :placeholder="$t('auth.password_placeholder')"
              />
              <button
                type="button"
                @click="showPassword = !showPassword"
                class="absolute inset-y-0 right-0 pr-3 flex items-center"
              >
                <svg
                  v-if="showPassword"
                  class="h-5 w-5 text-gray-400"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21"></path>
                </svg>
                <svg
                  v-else
                  class="h-5 w-5 text-gray-400"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                </svg>
              </button>
            </div>
            <p v-if="errors.password" class="mt-1 text-sm text-error-600">
              {{ errors.password }}
            </p>
          </div>

          <!-- Confirm Password -->
          <div>
            <label for="password_confirmation" class="block text-sm font-medium text-gray-700">
              {{ $t('auth.confirm_password') }}
            </label>
            <div class="mt-1 relative">
              <input
                id="password_confirmation"
                v-model="form.password_confirmation"
                name="password_confirmation"
                :type="showConfirmPassword ? 'text' : 'password'"
                autocomplete="new-password"
                required
                class="form-input pr-10"
                :class="{ 'border-error-500': errors.password_confirmation }"
                :placeholder="$t('auth.confirm_password_placeholder')"
              />
              <button
                type="button"
                @click="showConfirmPassword = !showConfirmPassword"
                class="absolute inset-y-0 right-0 pr-3 flex items-center"
              >
                <svg
                  v-if="showConfirmPassword"
                  class="h-5 w-5 text-gray-400"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21"></path>
                </svg>
                <svg
                  v-else
                  class="h-5 w-5 text-gray-400"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                </svg>
              </button>
            </div>
            <p v-if="errors.password_confirmation" class="mt-1 text-sm text-error-600">
              {{ errors.password_confirmation }}
            </p>
          </div>

          <!-- Terms and Conditions -->
          <div class="flex items-start">
            <div class="flex items-center h-5">
              <input
                id="terms"
                v-model="form.agree_terms"
                name="terms"
                type="checkbox"
                required
                class="form-checkbox"
                :class="{ 'border-error-500': errors.agree_terms }"
              />
            </div>
            <div class="ml-3 text-sm">
              <label for="terms" class="text-gray-700">
                {{ $t('auth.i_agree_to') }}
                <NuxtLink :to="localePath('/terms')" class="text-primary-600 hover:text-primary-500">
                  {{ $t('auth.terms_of_service') }}
                </NuxtLink>
                {{ $t('auth.and') }}
                <NuxtLink :to="localePath('/privacy')" class="text-primary-600 hover:text-primary-500">
                  {{ $t('auth.privacy_policy') }}
                </NuxtLink>
              </label>
              <p v-if="errors.agree_terms" class="mt-1 text-sm text-error-600">
                {{ errors.agree_terms }}
              </p>
            </div>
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
                {{ $t('auth.creating_account') }}...
              </span>
              <span v-else>{{ $t('auth.create_account') }}</span>
            </button>
          </div>

          <!-- Social Registration -->
          <div class="mt-6">
            <div class="relative">
              <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-gray-300" />
              </div>
              <div class="relative flex justify-center text-sm">
                <span class="px-2 bg-white text-gray-500">{{ $t('auth.or_continue_with') }}</span>
              </div>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-3">
              <button
                type="button"
                @click="registerWithGoogle"
                :disabled="loading"
                class="w-full inline-flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm bg-white text-sm font-medium text-gray-500 hover:bg-gray-50"
              >
                <svg class="w-5 h-5" viewBox="0 0 24 24">
                  <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                  <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                  <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                  <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                </svg>
                <span class="ml-2">Google</span>
              </button>

              <button
                type="button"
                @click="registerWithFacebook"
                :disabled="loading"
                class="w-full inline-flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm bg-white text-sm font-medium text-gray-500 hover:bg-gray-50"
              >
                <svg class="w-5 h-5" fill="#1877F2" viewBox="0 0 24 24">
                  <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                </svg>
                <span class="ml-2">Facebook</span>
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
const { localePath } = useLocalizedRoute()
const { t } = useLocale()

// SEO Meta
useHead({
  title: () => t('auth.register'),
  meta: [
    { name: 'description', content: 'Create your LearnOnCue account to start learning or teaching courses.' },
    { robots: 'noindex, nofollow' }
  ]
})

const { brandName, settings } = useSiteSettings()
const brandPrimary = computed(() => settings.value.primary_color || '#1E1B4B')

// Redirect if already authenticated (client only — avoids SSR API calls)
const { isAuthenticated, user, getRoleHome, init } = useAuth()

const stages = ref<any[]>([])
const levels = ref<any[]>([])
const loadLevels = async () => {
  if (!form.value.educational_stage_id) {
    levels.value = []
    return
  }
  const api = useApi()
  const response = await api.get(`/levels/by-stage/${form.value.educational_stage_id}`)
  levels.value = response.data.data || response.data || []
}

onMounted(async () => {
  await init()
  if (isAuthenticated.value && user.value) {
    await navigateTo(getRoleHome(user.value.role))
  }
  try {
    const api = useApi()
    const response = await api.get('/educational-stages')
    stages.value = response.data.data?.data || response.data.data || []
  } catch (error) {
    console.error(error)
  }
})

// Reactive data
const loading = ref(false)
const showPassword = ref(false)
const showConfirmPassword = ref(false)
const errors = ref({})

const form = ref({
  name: '',
  email: '',
  phone: '',
  educational_stage_id: '',
  level_id: '',
  role: '',
  password: '',
  password_confirmation: '',
  agree_terms: false
})

// Methods
const handleRegister = async () => {
  loading.value = true
  errors.value = {}

  try {
    const { register } = useAuth()
    await register(form.value)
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

const registerWithGoogle = async () => {
  // Implement Google OAuth registration
  console.log('Google registration not implemented yet')
}

const registerWithFacebook = async () => {
  // Implement Facebook OAuth registration
  console.log('Facebook registration not implemented yet')
}
</script>
