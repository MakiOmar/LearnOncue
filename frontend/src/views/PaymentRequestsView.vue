<template>
  <div class="space-y-6">
    <h1 class="text-3xl font-bold">طلبات الدفع</h1>
    <div v-if="items.length === 0" class="bg-white rounded-lg shadow-sm border">
      <EmptyState :title="$t('empty.payment_requests')" />
    </div>
    <div v-else class="bg-white rounded-lg shadow-sm border overflow-hidden">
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
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import api from '@/services/api'
import EmptyState from '@/components/EmptyState.vue'

const items = ref<any[]>([])

const load = async () => {
  const response = await api.get('/payment-requests')
  const payload = response.data?.data
  const list = payload?.data || payload || []
  items.value = Array.isArray(list) ? list : []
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

onMounted(load)
</script>
