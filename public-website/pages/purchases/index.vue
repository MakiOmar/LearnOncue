<template>
  <div class="min-h-screen bg-slate-50 py-10">
    <div class="max-w-3xl mx-auto px-4">
      <h1 class="text-2xl font-bold text-gray-900 mb-2">{{ $t('payments.purchases_title') }}</h1>
      <p class="text-gray-600 mb-6">{{ $t('payments.purchases_subtitle') }}</p>
      <div v-if="error" class="mb-4 text-sm text-error-600">{{ error }}</div>
      <div v-if="loading" class="text-gray-600">{{ $t('common.loading') }}</div>
      <div v-else-if="purchases.length === 0" class="bg-white rounded-2xl border border-slate-100 p-6 text-gray-600">
        {{ $t('payments.purchases_empty') }}
      </div>
      <div v-else class="space-y-3">
        <div v-for="item in purchases" :key="item.id" class="bg-white rounded-2xl border border-slate-100 p-5">
          <div class="flex items-start justify-between gap-4">
            <div>
              <p class="font-semibold text-gray-900">{{ item.course?.title || item.lesson?.title }}</p>
              <p class="text-sm text-gray-500 mt-1">{{ item.purchased_at }} · {{ item.final_amount }} {{ item.currency }}</p>
            </div>
            <span class="text-sm font-medium text-gray-700">{{ $t(`payments.purchase_${item.payment_status}`) }}</span>
          </div>
          <p v-if="item.payment_approved_unopened" class="mt-2 text-sm font-medium text-green-700">
            {{ $t('courses.payment_approved_start') }}
          </p>
          <NuxtLink
            v-if="item.course?.slug"
            :to="localePath(`/courses/${item.course.slug}`)"
            class="mt-3 inline-block text-sm font-medium text-primary-600"
          >
            {{ $t('dashboard.view_course') }}
          </NuxtLink>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: 'default' })

const { t } = useLocale()
const { localePath } = useLocalizedRoute()
const { init, isAuthenticated } = useAuth()
const purchases = ref<any[]>([])
const loading = ref(true)
const error = ref('')

useHead(() => ({
  title: t('payments.purchases_title'),
  meta: [{ name: 'robots', content: 'noindex, nofollow' }],
}))

onMounted(async () => {
  await init()
  if (!isAuthenticated.value) {
    await navigateTo(localePath('/login?redirect=/purchases'))
    return
  }
  try {
    const api = useApi()
    const response = await api.get('/payments/purchase-history', { params: { per_page: 50 } })
    const payload = response.data.data
    purchases.value = payload.data || payload || []
  } catch (err: any) {
    error.value = err.response?.data?.message || t('payments.load_failed')
  } finally {
    loading.value = false
  }
})
</script>
