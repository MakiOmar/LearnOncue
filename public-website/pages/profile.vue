<template>
  <div class="min-h-screen bg-slate-50">
    <div v-if="pageLoading" class="flex justify-center items-center min-h-[60vh]">
      <div class="text-center">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600 mx-auto mb-4"></div>
        <p class="text-gray-600">{{ $t('profile.loading_profile') }}</p>
      </div>
    </div>

    <template v-else>
      <div class="bg-indigo-950 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
          <h1 class="text-3xl font-extrabold">{{ $t('profile.title') }}</h1>
          <p class="mt-2 text-slate-200">{{ $t('profile.subtitle') }}</p>
        </div>
      </div>

      <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <!-- Profile form -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-6">{{ $t('profile.personal_info') }}</h2>

          <p v-if="needsStageLevel" class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
            {{ $t('profile.choose_stage_level') }}
          </p>
          <p v-if="profileMessage" class="mb-4 text-sm text-green-600">{{ profileMessage }}</p>
          <p v-if="profileError" class="mb-4 text-sm text-error-600">{{ profileError }}</p>

          <form @submit.prevent="handleUpdateProfile" class="space-y-6">
            <div>
              <label for="name" class="block text-sm font-medium text-gray-700">{{ $t('auth.name') }}</label>
              <input
                id="name"
                v-model="profileForm.name"
                type="text"
                required
                class="form-input mt-1"
                :placeholder="$t('auth.name_placeholder')"
              />
            </div>

            <div>
              <label for="email" class="block text-sm font-medium text-gray-700">{{ $t('auth.email') }}</label>
              <input
                id="email"
                :value="user?.email"
                type="email"
                disabled
                class="form-input mt-1 bg-gray-50 cursor-not-allowed"
              />
              <p class="mt-1 text-xs text-gray-500">{{ $t('profile.email_readonly') }}</p>
            </div>

            <div v-if="isStudent">
              <label class="block text-sm font-medium text-gray-700">{{ $t('courses.educational_stage') }}</label>
              <select v-model="profileForm.educational_stage_id" class="form-select mt-1" :disabled="levelLocked" @change="loadLevels">
                <option value="">{{ $t('courses.all_stages') }}</option>
                <option v-for="stage in stages" :key="stage.id" :value="stage.id">{{ stage.name }}</option>
              </select>
            </div>
            <div v-if="isStudent">
              <label class="block text-sm font-medium text-gray-700">{{ $t('courses.level') }}</label>
              <select v-model="profileForm.level_id" class="form-select mt-1" :disabled="levelLocked">
                <option value="">{{ $t('courses.all_levels') }}</option>
                <option v-for="level in levels" :key="level.id" :value="level.id">{{ level.name }}</option>
              </select>
              <p v-if="needsYearConfirm" class="mt-1 text-xs text-amber-700">{{ $t('profile.confirm_year_level') }}</p>
              <p v-else-if="levelLocked" class="mt-1 text-xs text-gray-500">{{ $t('profile.level_locked') }}</p>
            </div>

            <div>
              <label for="phone" class="block text-sm font-medium text-gray-700">{{ $t('auth.phone') }}</label>
              <input
                id="phone"
                v-model="profileForm.phone"
                type="tel"
                class="form-input mt-1"
                :placeholder="$t('auth.phone_placeholder')"
              />
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
              <button type="submit" :disabled="profileSaving" class="btn-primary px-6 py-2">
                {{ profileSaving ? $t('common.loading') : $t('profile.save_changes') }}
              </button>
              <NuxtLink
                v-if="isStudent"
                :to="localePath('/student')"
                class="btn-outline px-6 py-2 text-center"
              >
                {{ $t('profile.back_to_dashboard') }}
              </NuxtLink>
            </div>
          </form>
        </div>

        <!-- Password form -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-6">{{ $t('profile.change_password') }}</h2>

          <p v-if="passwordMessage" class="mb-4 text-sm text-green-600">{{ passwordMessage }}</p>
          <p v-if="passwordError" class="mb-4 text-sm text-error-600">{{ passwordError }}</p>

          <form @submit.prevent="handleChangePassword" class="space-y-6">
            <div>
              <label for="current_password" class="block text-sm font-medium text-gray-700">
                {{ $t('profile.current_password') }}
              </label>
              <input
                id="current_password"
                v-model="passwordForm.current_password"
                type="password"
                required
                class="form-input mt-1"
                :placeholder="$t('auth.password_placeholder')"
              />
            </div>

            <div>
              <label for="new_password" class="block text-sm font-medium text-gray-700">
                {{ $t('profile.new_password') }}
              </label>
              <input
                id="new_password"
                v-model="passwordForm.new_password"
                type="password"
                required
                minlength="8"
                class="form-input mt-1"
                :placeholder="$t('auth.password_placeholder')"
              />
            </div>

            <div>
              <label for="new_password_confirmation" class="block text-sm font-medium text-gray-700">
                {{ $t('auth.confirm_password') }}
              </label>
              <input
                id="new_password_confirmation"
                v-model="passwordForm.new_password_confirmation"
                type="password"
                required
                minlength="8"
                class="form-input mt-1"
                :placeholder="$t('auth.confirm_password_placeholder')"
              />
            </div>

            <button type="submit" :disabled="passwordSaving" class="btn-primary px-6 py-2">
              {{ passwordSaving ? $t('common.loading') : $t('profile.update_password') }}
            </button>
          </form>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'default'
})

const { localePath } = useLocalizedRoute()
const { t: translate } = useLocale()

useHead({
  title: () => translate('navigation.profile'),
  meta: [
    { name: 'robots', content: 'noindex, nofollow' }
  ]
})

const { t } = useLocale()
const { user, isStudent, init, updateProfile, changePassword } = useAuth()

const pageLoading = ref(true)
const profileSaving = ref(false)
const passwordSaving = ref(false)
const profileMessage = ref('')
const profileError = ref('')
const passwordMessage = ref('')
const passwordError = ref('')

const profileForm = ref({
  name: '',
  phone: '',
  educational_stage_id: '' as string | number,
  level_id: '' as string | number
})
const stages = ref<any[]>([])
const levels = ref<any[]>([])
const academicYear = ref('')
const levelLocked = computed(() => {
  return !!(user.value?.educational_stage_id && user.value?.level_id && user.value?.level_confirmed_year === academicYear.value)
})
const needsYearConfirm = computed(() => {
  return !!(isStudent.value && user.value?.educational_stage_id && user.value?.level_id && user.value?.level_confirmed_year !== academicYear.value)
})
const needsStageLevel = computed(() => {
  return !!(isStudent.value && (!user.value?.educational_stage_id || !user.value?.level_id))
})

const loadLevels = async () => {
  if (!profileForm.value.educational_stage_id) {
    levels.value = []
    return
  }
  const api = useApi()
  const response = await api.get(`/levels/by-stage/${profileForm.value.educational_stage_id}`)
  levels.value = response.data.data || response.data || []
}

const passwordForm = ref({
  current_password: '',
  new_password: '',
  new_password_confirmation: ''
})

const syncProfileForm = () => {
  if (!user.value) return
  profileForm.value = {
    name: user.value.name || '',
    phone: user.value.phone || '',
    educational_stage_id: user.value.educational_stage_id || '',
    level_id: user.value.level_id || ''
  }
}

const handleUpdateProfile = async () => {
  profileSaving.value = true
  profileMessage.value = ''
  profileError.value = ''

  try {
    await updateProfile({
      name: profileForm.value.name,
      phone: profileForm.value.phone || undefined,
      ...(isStudent.value && (!levelLocked.value || needsYearConfirm.value)
        ? {
            educational_stage_id: profileForm.value.educational_stage_id || undefined,
            level_id: profileForm.value.level_id || undefined,
            confirm_level: needsYearConfirm.value
          }
        : {})
    })
    profileMessage.value = t('profile.profile_updated')
  } catch (error: any) {
    profileError.value = error.message || t('profile.update_failed')
  } finally {
    profileSaving.value = false
  }
}

const handleChangePassword = async () => {
  passwordSaving.value = true
  passwordMessage.value = ''
  passwordError.value = ''

  try {
    await changePassword(passwordForm.value)
    passwordMessage.value = t('profile.password_updated')
    passwordForm.value = {
      current_password: '',
      new_password: '',
      new_password_confirmation: ''
    }
  } catch (error: any) {
    passwordError.value = error.message || t('profile.password_update_failed')
  } finally {
    passwordSaving.value = false
  }
}

onMounted(async () => {
  await init()

  if (!user.value) {
    const sessionReplaced = useState('auth.sessionReplaced', () => false)
    const replaced = sessionReplaced.value ? '&session=replaced' : ''
    await navigateTo(`/login?redirect=/profile${replaced}`)
    return
  }

  syncProfileForm()
  try {
    const api = useApi()
    const [stagesRes, settingsRes] = await Promise.all([
      api.get('/educational-stages'),
      api.get('/settings')
    ])
    stages.value = stagesRes.data.data?.data || stagesRes.data.data || []
    academicYear.value = settingsRes.data.data?.current_academic_year || ''
    await loadLevels()
  } catch (error) {
    console.error(error)
  }
  pageLoading.value = false
})
</script>
