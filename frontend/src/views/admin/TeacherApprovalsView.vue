<template>
  <div class="space-y-6">
    <h1 class="text-3xl font-bold">اعتماد المعلمين</h1>
    <div v-if="teachers.length === 0" class="bg-white rounded-lg shadow-sm border">
      <EmptyState :title="$t('empty.teachers')" />
    </div>
    <div v-else class="bg-white rounded-lg shadow-sm border overflow-hidden">
      <table class="min-w-full text-sm">
        <thead class="bg-secondary-50">
          <tr>
            <th class="px-4 py-3 text-right">الاسم</th>
            <th class="px-4 py-3 text-right">البريد</th>
            <th class="px-4 py-3 text-right">الحالة</th>
            <th class="px-4 py-3 text-right">إجراء</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="teacher in teachers" :key="teacher.id" class="border-t">
            <td class="px-4 py-3">{{ teacher.name }}</td>
            <td class="px-4 py-3">{{ teacher.email }}</td>
            <td class="px-4 py-3">{{ teacher.approval_status }}</td>
            <td class="px-4 py-3 space-x-2 space-x-reverse">
              <button class="btn-primary text-xs" @click="approve(teacher.id)">موافقة</button>
              <button class="btn-outline text-xs" @click="reject(teacher.id)">رفض</button>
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

const teachers = ref<any[]>([])

const load = async () => {
  const response = await api.get('/users', { params: { role: 'teacher' } })
  const payload = response.data?.data
  const list = payload?.data || payload || []
  teachers.value = Array.isArray(list) ? list : []
}
const approve = async (id: number) => {
  await api.post(`/users/${id}/approve-teacher`)
  await load()
}
const reject = async (id: number) => {
  await api.post(`/users/${id}/reject-teacher`)
  await load()
}
onMounted(load)
</script>
