<template>
  <div class="min-h-screen bg-slate-50 py-10">
    <div class="max-w-xl mx-auto px-4">
      <h1 class="text-2xl font-bold text-gray-900 mb-4">{{ $t('payments.request_title') }}</h1>
      <div v-if="error" class="mb-4 text-sm text-error-600">{{ error }}</div>
      <div v-if="loading" class="text-gray-600">{{ $t('common.loading') }}</div>
      <div v-else-if="request" class="bg-white rounded-2xl border border-slate-100 p-6 space-y-3">
        <p class="text-lg font-semibold text-gray-900">{{ request.course?.title }}</p>
        <p>{{ $t('checkout.status') }}: {{ $t(`payments.status_${request.status}`) }}</p>
        <p>{{ $t('checkout.amount') }}: {{ request.amount }}</p>
        <p>{{ $t('checkout.manual_method') }}: {{ $t(`checkout.method_${request.payment_method}`) }}</p>
        <p>{{ $t('checkout.reference') }}: <span dir="ltr">{{ request.raw_reference }}</span></p>
        <p v-if="request.notes">{{ $t('checkout.notes') }}: {{ request.notes }}</p>
        <p v-if="request.rejection_reason" class="text-error-600">{{ $t('payments.rejection_reason') }}: {{ request.rejection_reason }}</p>
        <p v-if="request.status === 'pending'" class="text-sm text-gray-600">{{ $t('payments.pending_help') }}</p>
        <p v-if="request.status === 'approved'" class="text-sm font-medium text-green-700">{{ $t('courses.payment_approved_start') }}</p>
        <div class="flex flex-wrap gap-3 pt-2">
          <NuxtLink v-if="request.course?.slug" :to="localePath(`/courses/${request.course.slug}`)" class="btn-outline">
            {{ $t('courses.back_to_course') }}
          </NuxtLink>
          <NuxtLink :to="localePath('/payment-requests')" class="btn-primary">{{ $t('payments.requests_title') }}</NuxtLink>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: 'default' })

const route = useRoute()
const { t } = useLocale()
const { localePath } = useLocalizedRoute()
const { init, isAuthenticated } = useAuth()
const request = ref<any>(null)
const loading = ref(true)
const error = ref('')

useHead(() => ({
  title: t('payments.request_title'),
  meta: [{ name: 'robots', content: 'noindex, nofollow' }],
}))

onMounted(async () => {
  await init()
  if (!isAuthenticated.value) {
    await navigateTo(localePath(`/login?redirect=${encodeURIComponent(route.fullPath)}`))
    return
  }
  try {
    const api = useApi()
    const response = await api.get(`/payment-requests/${route.params.id}`)
    request.value = response.data.data
  } catch (err: any) {
    error.value = err.response?.data?.message || t('payments.load_failed')
  } finally {
    loading.value = false
  }
})
</script>
