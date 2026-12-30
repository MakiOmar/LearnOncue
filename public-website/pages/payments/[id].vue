<template>
  <div class="min-h-screen bg-slate-50 py-10">
    <div class="max-w-xl mx-auto px-4">
      <h1 class="text-2xl font-bold text-gray-900 mb-4">{{ $t('checkout.pending_title') }}</h1>
      <div v-if="error" class="mb-4 text-sm text-error-600">{{ error }}</div>
      <div v-if="payment" class="bg-white rounded-2xl border border-slate-100 p-6 space-y-4">
        <p class="text-sm text-gray-500">{{ $t('checkout.pay_at_fawry') }}</p>
        <p class="text-3xl font-mono tracking-wider text-center" dir="ltr">{{ payment.gateway_reference }}</p>
        <p>{{ $t('checkout.amount') }}: {{ payment.amount }} {{ payment.currency }}</p>
        <p v-if="payment.gateway_fees">{{ $t('checkout.fees') }}: {{ payment.gateway_fees }}</p>
        <p>{{ $t('checkout.expires') }}: {{ payment.expires_at }}</p>
        <p class="text-sm text-gray-600">{{ $t('checkout.status') }}: {{ payment.status }}</p>
        <div class="flex gap-3">
          <button class="btn-primary" @click="refresh">{{ $t('checkout.refresh') }}</button>
          <button class="btn-outline" @click="copyCode">{{ $t('checkout.copy') }}</button>
          <button v-if="payment.status === 'pending'" class="btn-outline" @click="cancel">{{ $t('checkout.cancel') }}</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: 'default' })

const route = useRoute()
const { t } = useLocale()
const { init, isAuthenticated } = useAuth()
const payment = ref<any>(null)
const error = ref('')
let timer: ReturnType<typeof setInterval> | null = null

const load = async () => {
  const api = useApi()
  const response = await api.get(`/payments/${route.params.id}`)
  payment.value = response.data.data
}

const refresh = async () => {
  error.value = ''
  try {
    const api = useApi()
    const response = await api.post(`/payments/${route.params.id}/refresh`)
    payment.value = response.data.data.payment || response.data.data
    if (payment.value.status === 'paid') {
      await navigateTo('/student')
    }
  } catch (err: any) {
    error.value = err.response?.data?.message || t('checkout.refresh_failed')
  }
}

const copyCode = async () => {
  if (payment.value?.gateway_reference) {
    await navigator.clipboard.writeText(payment.value.gateway_reference)
  }
}

const cancel = async () => {
  const api = useApi()
  await api.post(`/payments/${route.params.id}/cancel`)
  await load()
}

onMounted(async () => {
  await init()
  if (!isAuthenticated.value) {
    await navigateTo('/login')
    return
  }
  try {
    await load()
    timer = setInterval(refresh, 8000)
  } catch (err: any) {
    error.value = err.response?.data?.message || t('checkout.load_failed')
  }
})

onUnmounted(() => {
  if (timer) clearInterval(timer)
})
</script>
