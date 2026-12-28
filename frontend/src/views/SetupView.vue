<template>
  <div class="min-h-screen flex items-center justify-center bg-secondary-50 p-6">
    <form class="bg-white p-8 rounded-lg shadow max-w-md w-full space-y-4" @submit.prevent="submit">
      <h1 class="text-2xl font-bold">إعداد المنصة</h1>
      <input v-model="form.site_name" required class="input-field w-full" placeholder="اسم الموقع" />
      <input v-model="form.admin_name" required class="input-field w-full" placeholder="اسم المدير" />
      <input v-model="form.admin_email" type="email" required class="input-field w-full" placeholder="بريد المدير" />
      <input v-model="form.admin_password" type="password" required class="input-field w-full" placeholder="كلمة المرور" />
      <input v-model="form.admin_password_confirmation" type="password" required class="input-field w-full" placeholder="تأكيد كلمة المرور" />
      <p v-if="error" class="text-red-600 text-sm">{{ error }}</p>
      <button class="btn-primary w-full">إنشاء المدير والإعدادات</button>
    </form>
  </div>
</template>

<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'

const router = useRouter()
const error = ref('')
const form = reactive({
  site_name: '',
  admin_name: '',
  admin_email: '',
  admin_password: '',
  admin_password_confirmation: '',
  default_language: 'ar'
})

onMounted(async () => {
  const response = await api.get('/setup/status')
  if (response.data.data.install_completed) {
    router.replace('/login')
  }
})

const submit = async () => {
  error.value = ''
  try {
    await api.post('/setup', {
      admin_name: form.admin_name,
      admin_email: form.admin_email,
      admin_password: form.admin_password,
      admin_password_confirmation: form.admin_password_confirmation,
      default_language: form.default_language,
      translations: { ar: { site_name: form.site_name } },
    })
    router.push('/login')
  } catch (e: any) {
    error.value = e.response?.data?.message || 'تعذر إكمال الإعداد'
  }
}
</script>
