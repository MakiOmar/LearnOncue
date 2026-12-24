<template>
  <div class="min-h-screen bg-gradient-to-br from-primary-50 to-secondary-50 flex items-center justify-center py-12 px-4">
    <div class="max-w-md w-full space-y-6 bg-white p-8 rounded-lg shadow">
      <h2 class="text-2xl font-bold text-center">إنشاء حساب</h2>
      <form class="space-y-4" @submit.prevent="submit">
        <input v-model="form.name" required class="input-field w-full" placeholder="الاسم" />
        <input v-model="form.email" type="email" required class="input-field w-full" placeholder="البريد الإلكتروني" />
        <input v-model="form.password" type="password" required class="input-field w-full" placeholder="كلمة المرور" />
        <input v-model="form.password_confirmation" type="password" required class="input-field w-full" placeholder="تأكيد كلمة المرور" />
        <select v-model="form.role" class="input-field w-full">
          <option value="student">طالب</option>
          <option value="teacher">معلم</option>
        </select>
        <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
        <button class="btn-primary w-full" :disabled="authStore.loading">تسجيل</button>
      </form>
      <router-link to="/login" class="block text-center text-sm text-primary-600">لديك حساب؟ تسجيل الدخول</router-link>
    </div>
  </div>
</template>

<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const authStore = useAuthStore()
const router = useRouter()
const error = ref('')
const form = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  role: 'student'
})

const submit = async () => {
  error.value = ''
  const result = await authStore.register(form)
  if (!result.success) {
    error.value = result.error || 'تعذر إنشاء الحساب'
    return
  }
  if (form.role === 'teacher') {
    router.push('/teacher/pending')
    return
  }
  window.location.href = '/'
}
</script>
