<template>
  <div class="min-h-screen bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="text-center mb-12">
        <h1 class="text-4xl font-extrabold text-slate-900 mb-3">{{ $t('teachers.certified_title') }}</h1>
        <p class="text-lg text-slate-600">{{ $t('teachers.catalog_subtitle') }}</p>
      </div>

      <div v-if="loading" class="text-center text-slate-500">{{ $t('common.loading') }}</div>
      <div v-else-if="teachers.length === 0" class="bg-white rounded-2xl border border-slate-100 p-10 text-center text-slate-500">
        {{ $t('teachers.empty') }}
      </div>
      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <article v-for="teacher in teachers" :key="teacher.id" class="bg-white rounded-2xl border border-slate-100 p-6 text-center">
          <img v-if="teacher.profile_image" :src="teacher.profile_image" :alt="teacher.name" class="h-20 w-20 rounded-full object-cover mx-auto mb-4" />
          <div v-else class="h-20 w-20 rounded-full mx-auto mb-4 flex items-center justify-center text-white text-xl font-bold bg-indigo-950">
            {{ teacher.name?.charAt(0) }}
          </div>
          <h2 class="text-xl font-bold">{{ teacher.name }}</h2>
          <p class="text-slate-500 mt-2">{{ $t('teachers.courses_students_line', { courses: teacher.courses_count, students: teacher.students_count }) }}</p>
          <NuxtLink :to="{ path: localePath('/courses'), query: { search: teacher.name } }" class="btn-primary inline-block mt-4">{{ $t('teachers.view_courses') }}</NuxtLink>
        </article>
      </div>

      <div class="text-center mt-12">
        <NuxtLink :to="localePath('/register')" class="btn-primary inline-block px-6 py-3">{{ $t('teachers.get_started') }}</NuxtLink>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
const { localePath } = useLocalizedRoute()
const { t } = useLocale()

useSeoMeta({ title: () => t('navigation.teachers') })

const loading = ref(true)
const teachers = ref<any[]>([])

onMounted(async () => {
  try {
    const api = useApi()
    const response = await api.get('/teachers')
    teachers.value = response.data?.data || []
  } catch {
    teachers.value = []
  } finally {
    loading.value = false
  }
})
</script>
