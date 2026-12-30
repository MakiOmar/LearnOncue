<template>
  <div class="max-w-3xl space-y-6">
    <h1 class="text-3xl font-bold text-slate-900">إعدادات الموقع</h1>
    <form class="space-y-6" @submit.prevent="save">
      <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-4">
        <h2 class="text-lg font-bold text-slate-900">الهوية</h2>
        <input v-model="form.site_name" class="input-field w-full" placeholder="اسم الموقع" />
        <input v-model="form.site_name_ar" class="input-field w-full" placeholder="اسم الموقع بالعربية" />
        <input v-model="form.site_tagline" class="input-field w-full" placeholder="الشعار النصي" />
        <input v-model="form.site_tagline_ar" class="input-field w-full" placeholder="الشعار النصي بالعربية" />
        <input v-model="form.logo_url" class="input-field w-full" placeholder="رابط الشعار" />
        <input v-model="form.contact_phone" class="input-field w-full" placeholder="هاتف التواصل" />
        <input v-model="form.contact_email" type="email" class="input-field w-full" placeholder="بريد التواصل (للإدارة فقط)" />
        <select v-model="form.default_language" class="input-field w-full">
          <option value="ar">العربية</option>
          <option value="en">English</option>
        </select>
      </section>

      <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-4">
        <h2 class="text-lg font-bold text-slate-900">الألوان</h2>
        <label class="block text-sm text-slate-600">اللون الأساسي</label>
        <input v-model="form.primary_color" type="color" class="h-10 w-24" />
        <label class="block text-sm text-slate-600">لون التمييز</label>
        <input v-model="form.accent_color" type="color" class="h-10 w-24" />
      </section>

      <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-4">
        <h2 class="text-lg font-bold text-slate-900">الصفحة الرئيسية</h2>
        <input v-model="form.hero_title" class="input-field w-full" placeholder="عنوان البطل" />
        <input v-model="form.hero_title_ar" class="input-field w-full" placeholder="عنوان البطل بالعربية" />
        <textarea v-model="form.hero_subtitle" class="input-field w-full" rows="3" placeholder="وصف البطل"></textarea>
        <textarea v-model="form.hero_subtitle_ar" class="input-field w-full" rows="3" placeholder="وصف البطل بالعربية"></textarea>
        <input v-model="form.hero_image_url" class="input-field w-full" placeholder="رابط صورة البطل" />
      </section>

      <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-4">
        <h2 class="text-lg font-bold text-slate-900">التذييل ووسائل التواصل</h2>
        <textarea v-model="form.footer_text" class="input-field w-full" rows="3" placeholder="نص التذييل"></textarea>
        <textarea v-model="form.footer_text_ar" class="input-field w-full" rows="3" placeholder="نص التذييل بالعربية"></textarea>
        <input v-model="form.social_facebook" class="input-field w-full" placeholder="فيسبوك" />
        <input v-model="form.social_x" class="input-field w-full" placeholder="إكس" />
        <input v-model="form.social_youtube" class="input-field w-full" placeholder="يوتيوب" />
        <input v-model="form.social_instagram" class="input-field w-full" placeholder="إنستغرام" />
      </section>

      <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-3">
        <h2 class="text-lg font-bold text-slate-900">مزودو الفيديو</h2>
        <label class="flex items-center gap-2"><input type="checkbox" value="self_hosted" v-model="form.video_providers" /> استضافة ذاتية</label>
        <label class="flex items-center gap-2"><input type="checkbox" value="gumlet" v-model="form.video_providers" /> Gumlet</label>
      </section>

      <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-3">
        <h2 class="text-lg font-bold text-slate-900">محركات البحث</h2>
        <label class="flex items-center gap-2">
          <input type="checkbox" v-model="form.search_indexing_enabled" />
          السماح لمحركات البحث بفهرسة الموقع
        </label>
        <p class="text-sm text-slate-500">ألغِ التحديد لمنع ظهور صفحات الموقع في نتائج البحث. لوحة التحكم تبقى غير مفهرسة دائماً.</p>
      </section>

      <p v-if="saved" class="text-teal-700">تم حفظ الإعدادات.</p>
      <button class="btn-primary">حفظ</button>
    </form>

    <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-4">
      <h2 class="text-lg font-bold text-slate-900">العام الدراسي</h2>
      <p>العام الحالي: <strong>{{ academicYear || 'غير محدد' }}</strong></p>
      <p v-if="rolloverStatus" class="text-sm text-slate-600">حالة الترحيل: {{ rolloverStatus }}</p>
      <button class="btn-outline" type="button" @click="startNextYear">بدء العام الدراسي التالي</button>
      <p v-if="yearMessage" class="text-sm">{{ yearMessage }}</p>
    </section>
  </div>
</template>

<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import api from '@/services/api'
import Swal from 'sweetalert2'

const saved = ref(false)
const academicYear = ref('')
const rolloverStatus = ref('')
const yearMessage = ref('')
const form = reactive({
  site_name: '',
  site_name_ar: '',
  site_tagline: '',
  site_tagline_ar: '',
  logo_url: '',
  primary_color: '#1E1B4B',
  accent_color: '#0D9488',
  hero_title: '',
  hero_title_ar: '',
  hero_subtitle: '',
  hero_subtitle_ar: '',
  hero_image_url: '',
  footer_text: '',
  footer_text_ar: '',
  social_facebook: '',
  social_x: '',
  social_youtube: '',
  social_instagram: '',
  contact_phone: '',
  contact_email: '',
  default_language: 'ar',
  video_providers: ['self_hosted', 'gumlet'] as string[],
  search_indexing_enabled: true
})

onMounted(async () => {
  const response = await api.get('/settings')
  const data = response.data.data
  Object.assign(form, {
    site_name: data.site_name || '',
    site_name_ar: data.site_name_ar || '',
    site_tagline: data.site_tagline || '',
    site_tagline_ar: data.site_tagline_ar || '',
    logo_url: data.logo_url || '',
    primary_color: data.primary_color || '#1E1B4B',
    accent_color: data.accent_color || '#0D9488',
    hero_title: data.hero_title || '',
    hero_title_ar: data.hero_title_ar || '',
    hero_subtitle: data.hero_subtitle || '',
    hero_subtitle_ar: data.hero_subtitle_ar || '',
    hero_image_url: data.hero_image_url || '',
    footer_text: data.footer_text || '',
    footer_text_ar: data.footer_text_ar || '',
    social_facebook: data.social_facebook || '',
    social_x: data.social_x || '',
    social_youtube: data.social_youtube || '',
    social_instagram: data.social_instagram || '',
    contact_phone: data.contact_phone || '',
    default_language: data.default_language || 'ar',
    video_providers: data.video_providers || [],
    search_indexing_enabled: data.search_indexing_enabled !== false
  })
  const year = await api.get('/admin/academic-year')
  academicYear.value = year.data.data?.current_academic_year || data.current_academic_year || ''
  rolloverStatus.value = year.data.data?.rollover?.status || ''
})

const startNextYear = async () => {
  const result = await Swal.fire({
    title: 'بدء العام الدراسي التالي',
    text: 'سيتم قفل وصول العام السابق وبدء العام التالي.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'متابعة',
    cancelButtonText: 'إلغاء'
  })
  if (!result.isConfirmed) return
  yearMessage.value = ''
  try {
    const response = await api.post('/admin/academic-year/start-next', { confirm: true })
    academicYear.value = response.data.data.current_academic_year
    rolloverStatus.value = response.data.data.rollover?.status || 'pending'
    yearMessage.value = 'تم بدء ترحيل العام الدراسي.'
  } catch (error: any) {
    yearMessage.value = error.response?.data?.message || 'تعذر بدء العام الدراسي التالي'
  }
}

const save = async () => {
  saved.value = false
  await api.put('/settings', form)
  saved.value = true
}
</script>
