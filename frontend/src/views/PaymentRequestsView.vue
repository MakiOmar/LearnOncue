<template>
  <div class="space-y-8">
    <h1 class="text-3xl font-bold">طلبات الدفع</h1>
    <div class="bg-white rounded-lg shadow-sm border overflow-hidden">
      <table class="min-w-full text-sm">
        <thead class="bg-secondary-50">
          <tr>
            <th class="px-4 py-3 text-right">الطالب</th>
            <th class="px-4 py-3 text-right">الدورة</th>
            <th class="px-4 py-3 text-right">المرجع</th>
            <th class="px-4 py-3 text-right">الحالة</th>
            <th class="px-4 py-3 text-right">إجراء</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in items" :key="item.id" class="border-t">
            <td class="px-4 py-3">{{ item.user?.name }}</td>
            <td class="px-4 py-3">{{ item.course?.title }}</td>
            <td class="px-4 py-3">{{ item.raw_reference }}</td>
            <td class="px-4 py-3">{{ item.status }}</td>
            <td class="px-4 py-3 space-x-2 space-x-reverse">
              <button v-if="item.status === 'pending'" class="btn-primary text-xs" @click="approve(item.id)">موافقة</button>
              <button v-if="item.status === 'pending'" class="btn-outline text-xs" @click="reject(item.id)">رفض</button>
              <button v-if="item.status === 'rejected'" class="btn-outline text-xs" @click="releaseRef(item.id)">تحرير المرجع</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <h2 class="text-2xl font-bold">مدفوعات فوري</h2>
    <div class="bg-white rounded-lg shadow-sm border overflow-hidden">
      <table class="min-w-full text-sm">
        <thead class="bg-secondary-50">
          <tr>
            <th class="px-4 py-3 text-right">الطالب</th>
            <th class="px-4 py-3 text-right">الدورة</th>
            <th class="px-4 py-3 text-right">الرمز</th>
            <th class="px-4 py-3 text-right">الحالة</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in fawryItems" :key="item.id" class="border-t">
            <td class="px-4 py-3">{{ item.user?.name }}</td>
            <td class="px-4 py-3">{{ item.course?.title }}</td>
            <td class="px-4 py-3" dir="ltr">{{ item.gateway_reference }}</td>
            <td class="px-4 py-3">{{ item.status }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="reviewItems.length">
      <h2 class="text-2xl font-bold">مدفوعات تحتاج مراجعة</h2>
      <div class="bg-white rounded-lg shadow-sm border overflow-hidden">
        <table class="min-w-full text-sm">
          <tbody>
            <tr v-for="item in reviewItems" :key="item.id" class="border-t">
              <td class="px-4 py-3">{{ item.user?.name }}</td>
              <td class="px-4 py-3">{{ item.course?.title }}</td>
              <td class="px-4 py-3">{{ item.payment_status }}</td>
              <td class="px-4 py-3 space-x-2 space-x-reverse">
                <button class="btn-primary text-xs" @click="grant(item.id)">منح وصول العام الحالي</button>
                <button class="btn-outline text-xs" @click="offlineRefund(item.id)">تسجيل استرداد يدوي</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import api from '@/services/api'

const items = ref<any[]>([])
const fawryItems = ref<any[]>([])
const reviewItems = ref<any[]>([])

const load = async () => {
  const response = await api.get('/payment-requests')
  items.value = response.data?.data?.data || response.data?.data || []
  const fawry = await api.get('/teacher/fawry-payments')
  fawryItems.value = fawry.data?.data?.data || fawry.data?.data || []
  try {
    const review = await api.get('/admin/payments/needs-review')
    reviewItems.value = review.data?.data?.data || review.data?.data || []
  } catch {
    reviewItems.value = []
  }
}

const approve = async (id: number) => {
  await api.post(`/payment-requests/${id}/approve`)
  await load()
}
const reject = async (id: number) => {
  await api.post(`/payment-requests/${id}/reject`)
  await load()
}
const releaseRef = async (id: number) => {
  await api.post(`/payment-requests/${id}/release-reference`)
  await load()
}
const grant = async (id: number) => {
  await api.post(`/admin/purchases/${id}/grant-review`)
  await load()
}
const offlineRefund = async (id: number) => {
  const reason = prompt('سبب الاسترداد')
  if (!reason) return
  await api.post(`/admin/purchases/${id}/offline-refund`, { reason })
  await load()
}

onMounted(load)
</script>
