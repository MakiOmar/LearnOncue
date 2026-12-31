<template>
  <div class="min-h-screen bg-slate-50 py-10">
    <div class="max-w-xl mx-auto px-4">
      <h1 class="text-2xl font-bold text-gray-900 mb-2">{{ $t('checkout.title') }}</h1>
      <p class="text-gray-600 mb-6">{{ course?.title }}</p>

      <div v-if="error" class="mb-4 text-sm text-error-600">{{ error }}</div>
      <div v-if="loading" class="text-gray-600">{{ $t('common.loading') }}</div>

      <form v-else-if="course" class="bg-white rounded-2xl border border-slate-100 p-6 space-y-5" @submit.prevent="submit">
        <p class="text-lg font-semibold">{{ formatPrice(displayPrice) }} EGP</p>
        <p class="text-sm text-gray-500">{{ $t('checkout.year_access', { year: academicYear }) }}</p>

        <div v-if="allowFawry || allowManual" class="space-y-2">
          <label v-if="allowFawry" class="flex items-center gap-2">
            <input v-model="method" type="radio" value="fawry" />
            {{ $t('checkout.fawry') }}
          </label>
          <label v-if="allowManual" class="flex items-center gap-2">
            <input v-model="method" type="radio" value="manual" />
            {{ $t('checkout.manual') }}
          </label>
        </div>

        <div v-if="method === 'fawry'">
          <label class="block text-sm font-medium text-gray-700">{{ $t('auth.phone') }}</label>
          <input v-model="phone" type="tel" class="form-input mt-1" required />
        </div>

        <template v-if="method === 'manual'">
          <div>
            <label class="block text-sm font-medium text-gray-700">{{ $t('checkout.manual_method') }}</label>
            <select v-model="paymentMethod" class="form-select mt-1">
              <option value="instapay">{{ $t('checkout.method_instapay') }}</option>
              <option value="vodafone_cash">{{ $t('checkout.method_vodafone_cash') }}</option>
              <option value="bank_transfer">{{ $t('checkout.method_bank_transfer') }}</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700">{{ $t('checkout.reference') }}</label>
            <input v-model="reference" type="text" class="form-input mt-1" required />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700">{{ $t('checkout.notes') }}</label>
            <textarea v-model="notes" class="form-input mt-1" rows="3" />
          </div>
        </template>

        <button class="btn-primary w-full" :disabled="submitting">
          {{ submitting ? $t('common.loading') : $t('checkout.submit') }}
        </button>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: 'default' })

const route = useRoute()
const { t } = useLocale()
const { localePath } = useLocalizedRoute()
const { init, isAuthenticated, user } = useAuth()

useHead(() => ({
  title: t('checkout.title'),
  meta: [{ name: 'robots', content: 'noindex, nofollow' }],
}))
const course = ref<any>(null)
const loading = ref(true)
const submitting = ref(false)
const error = ref('')
const method = ref<'fawry' | 'manual'>('manual')
const paymentMethod = ref('instapay')
const reference = ref('')
const notes = ref('')
const phone = ref('')
const academicYear = ref('')

const allowManual = computed(() => ['manual', 'both'].includes(course.value?.checkout_methods || 'manual'))
const allowFawry = computed(() => ['fawry', 'both'].includes(course.value?.checkout_methods || ''))
const displayPrice = computed(() => {
  const price = Number(course.value?.price || 0)
  const sale = Number(course.value?.sale_price || 0)
  return sale > 0 && sale < price ? sale : price
})

const formatPrice = (value: number) => Number(value || 0).toFixed(2)

onMounted(async () => {
  await init()
  if (!isAuthenticated.value) {
    await navigateTo(localePath(`/login?redirect=${encodeURIComponent(route.fullPath)}`))
    return
  }
  phone.value = user.value?.phone || ''
  try {
    const api = useApi()
    const [courseRes, settingsRes] = await Promise.all([
      api.get(`/courses/slug/${route.params.slug}`),
      api.get('/settings')
    ])
    course.value = courseRes.data.data
    academicYear.value = settingsRes.data.data?.current_academic_year || ''
    if (allowFawry.value && !allowManual.value) method.value = 'fawry'
  } catch (err: any) {
    error.value = err.response?.data?.message || t('checkout.load_failed')
  } finally {
    loading.value = false
  }
})

const submit = async () => {
  if (!course.value) return
  submitting.value = true
  error.value = ''
  try {
    const api = useApi()
    const payload: Record<string, unknown> = { method: method.value }
    if (method.value === 'manual') {
      payload.payment_method = paymentMethod.value
      payload.reference = reference.value
      payload.notes = notes.value
    } else {
      payload.phone = phone.value
    }
    const response = await api.post(`/courses/${course.value.id}/checkout`, payload)
    if (method.value === 'fawry') {
      await navigateTo(localePath(`/payments/${response.data.data.payment.id}`))
    } else {
      const requestId = response.data.data.payment_request?.id
      await navigateTo(requestId ? localePath(`/payment-requests/${requestId}`) : localePath(`/courses/${route.params.slug}`))
    }
  } catch (err: any) {
    error.value = err.response?.data?.message || t('checkout.submit_failed')
  } finally {
    submitting.value = false
  }
}
</script>
