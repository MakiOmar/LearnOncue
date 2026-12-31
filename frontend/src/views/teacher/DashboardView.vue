<template>
  <div>
    <div class="mb-8">
      <h1 class="text-3xl font-extrabold text-slate-900">{{ $t('dashboard.teacher_dashboard') }}</h1>
      <p class="mt-2 text-slate-600">{{ $t('dashboard.welcome_back_named', { name: authStore.user?.name }) }}</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
      <div class="bg-white rounded-2xl border border-slate-100 p-6">
        <p class="text-sm text-slate-500">الدورات</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ stats.courses || 0 }}</p>
      </div>
      <div class="bg-white rounded-2xl border border-slate-100 p-6">
        <p class="text-sm text-slate-500">الطلاب</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ stats.students || 0 }}</p>
      </div>
      <div class="bg-white rounded-2xl border border-slate-100 p-6">
        <p class="text-sm text-slate-500">طلبات دفع معلّقة</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ stats.pending_payments || 0 }}</p>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="bg-white rounded-2xl border border-slate-100 p-6">
        <h3 class="text-lg font-bold text-slate-900 mb-4">{{ $t('dashboard.quick_actions') }}</h3>
        <div class="space-y-3">
          <router-link to="/teacher/courses" class="block rounded-xl border border-slate-100 p-3 hover:bg-slate-50">إدارة الدورات</router-link>
          <router-link to="/teacher/media" class="block rounded-xl border border-slate-100 p-3 hover:bg-slate-50">مكتبة الوسائط</router-link>
          <router-link to="/teacher/students" class="block rounded-xl border border-slate-100 p-3 hover:bg-slate-50">الطلاب</router-link>
          <router-link to="/teacher/payment-requests" class="block rounded-xl border border-slate-100 p-3 hover:bg-slate-50">طلبات الدفع</router-link>
        </div>
      </div>

      <div class="bg-white rounded-2xl border border-slate-100 p-6">
        <h3 class="text-lg font-bold text-slate-900 mb-4">أحدث الدورات</h3>
        <div v-if="!recentCourses.length" class="text-slate-500">لا توجد دورات بعد.</div>
        <div v-else class="space-y-3">
          <router-link
            v-for="course in recentCourses"
            :key="course.id"
            :to="`/teacher/courses/${course.id}/edit`"
            class="block rounded-xl border border-slate-100 p-3 hover:bg-slate-50"
          >
            <div class="font-medium text-slate-900">{{ course.title }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ course.status ? $t(`common.${course.status}`) : '' }}</div>
          </router-link>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { dashboardAPI } from '@/services/api'

const authStore = useAuthStore()

const stats = ref({
  courses: 0,
  students: 0,
  pending_payments: 0,
  recent_courses: [] as any[]
})

const recentCourses = computed(() => stats.value.recent_courses || [])

const loadStats = async () => {
  try {
    const response = await dashboardAPI.getTeacherStats()
    const statsData = response.data?.data?.data || response.data?.data || response.data
    stats.value = {
      courses: statsData?.courses || 0,
      students: statsData?.students || 0,
      pending_payments: statsData?.pending_payments || 0,
      recent_courses: statsData?.recent_courses || []
    }
  } catch (error) {
    console.error('Error loading stats:', error)
  }
}

onMounted(async () => {
  await loadStats()
})
</script>
