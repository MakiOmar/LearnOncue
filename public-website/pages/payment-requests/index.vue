<template>
  <div class="min-h-screen bg-slate-50 py-10">
    <div class="max-w-3xl mx-auto px-4">
      <h1 class="text-2xl font-bold text-gray-900 mb-2">{{ $t('payments.requests_title') }}</h1>
      <p class="text-gray-600 mb-6">{{ $t('payments.requests_subtitle') }}</p>
      <div v-if="error" class="mb-4 text-sm text-error-600">{{ error }}</div>
      <div v-if="loading" class="text-gray-600">{{ $t('common.loading') }}</div>
      <div v-else-if="requests.length === 0" class="bg-white rounded-2xl border border-slate-100 p-6 text-gray-600">
        {{ $t('payments.requests_empty') }}
      </div>
      <div v-else class="space-y-3">
        <NuxtLink
          v-for="item in requests"
          :key="item.id"
          :to="localePath(`/payment-requests/${item.id}`)"
          class="block bg-white rounded-2xl border border-slate-100 p-5 hover:border-primary-200"
        >
          <div class="flex items-start justify-between gap-4">
            <div>
              <p class="font-semibold text-gray-900">{{ item.course?.title }}</p>
              <p class="text-sm text-gray-500 mt-1">{{ $t(`checkout.method_${item.payment_method}`) }} · {{ item.raw_reference }}</p>
            </div>
            <span class="text-sm font-medium" :class="statusClass(item.status)">{{ $t(`payments.status_${item.status}`) }}</span>
          </div>
        </NuxtLink>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: 'default' })

const { t } = useLocale()
const { localePath } = useLocalizedRoute()
const { init, isAuthenticated } = useAuth()
const requests = ref<any[]>([])
const loading = ref(true)
const error = ref('')

const statusClass = (status: string) => ({
  pending: 'text-amber-700',
  approved: 'text-green-700',
  rejected: 'text-red-700',
}[status] || 'text-gray-600')

useHead(() => ({
  title: t('payments.requests_title'),
  meta: [{ name: 'robots', content: 'noindex, nofollow' }],
}))

onMounted(async () => {
  await init()
  if (!isAuthenticated.value) {
    await navigateTo(localePath('/login?redirect=/payment-requests'))
    return
  }
  try {
    const api = useApi()
    const response = await api.get('/payment-requests', { params: { per_page: 50 } })
    const payload = response.data.data
    requests.value = payload.data || payload || []
  } catch (err: any) {
    error.value = err.response?.data?.message || t('payments.load_failed')
  } finally {
    loading.value = false
  }
})
</script>
