<template>
  <div>
    <section class="relative overflow-hidden text-white" :style="{ background: `linear-gradient(135deg, ${settings.primary_color || '#1E1B4B'}, #0F172A)` }">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-24 grid md:grid-cols-2 gap-10 items-center">
        <div>
          <p class="text-teal-300 font-semibold mb-3">{{ tagline }}</p>
          <h1 class="text-4xl md:text-5xl font-extrabold leading-tight mb-5">{{ heroTitle }}</h1>
          <p class="text-lg text-slate-200 mb-8">{{ heroSubtitle }}</p>
          <div class="flex flex-col sm:flex-row gap-3">
            <NuxtLink :to="localePath('/courses')" class="btn-primary text-center px-6 py-3">{{ $t('hero.browse_courses') }}</NuxtLink>
            <NuxtLink :to="localePath('/register')" class="border border-white/40 text-white px-6 py-3 rounded-xl text-center hover:bg-white/10">{{ $t('hero.join_as_teacher') }}</NuxtLink>
          </div>
        </div>
        <div v-if="settings.hero_image_url" class="rounded-3xl overflow-hidden shadow-2xl">
          <img :src="settings.hero_image_url" :alt="heroTitle" class="w-full h-72 object-cover" />
        </div>
        <div v-else class="grid grid-cols-2 gap-4">
          <div v-for="stat in statCards" :key="stat.key" class="bg-white/10 rounded-2xl p-5">
            <div class="text-3xl font-extrabold">{{ stat.value }}</div>
            <div class="text-slate-200 text-sm mt-1">{{ stat.label }}</div>
          </div>
        </div>
      </div>
    </section>

    <section class="py-8 bg-white border-b border-slate-100" v-if="settings.hero_image_url">
      <div class="max-w-7xl mx-auto px-4 grid grid-cols-2 md:grid-cols-4 gap-4">
        <div v-for="stat in statCards" :key="stat.key" class="rounded-2xl border border-slate-100 p-5">
          <div class="text-3xl font-extrabold text-indigo-950">{{ stat.value }}</div>
          <div class="text-slate-500 text-sm mt-1">{{ stat.label }}</div>
        </div>
      </div>
    </section>

    <section class="py-16">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl font-extrabold text-slate-900 mb-8">{{ $t('home.stages_title') }}</h2>
        <div v-if="stages.length === 0" class="text-slate-500">{{ $t('home.no_stages') }}</div>
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
          <NuxtLink
            v-for="stage in stages"
            :key="stage.id"
            :to="{ path: localePath('/courses'), query: { educational_stage_id: stage.id } }"
            class="bg-white rounded-2xl border border-slate-100 p-6 hover:shadow-md transition-shadow"
          >
            <img
              v-if="stage.image_url"
              :src="stage.image_url"
              :alt="stage.name || ''"
              class="w-full h-32 object-cover rounded-xl mb-4"
            />
            <div
              v-else
              class="h-12 w-12 rounded-xl mb-4 flex items-center justify-center text-white"
              :style="{ background: settings.accent_color || '#0D9488' }"
            >
              {{ (stage.name || '').charAt(0) }}
            </div>
            <h3 class="font-bold text-lg">{{ stage.name }}</h3>
          </NuxtLink>
        </div>
      </div>
    </section>

    <section class="py-16 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-8">
          <h2 class="text-3xl font-extrabold">{{ $t('courses.featured_courses') }}</h2>
          <NuxtLink :to="localePath('/courses')" class="text-sm font-semibold" :style="{ color: settings.accent_color || '#0D9488' }">{{ $t('courses.view_all_courses') }}</NuxtLink>
        </div>
        <div v-if="loading" class="text-slate-500">{{ $t('common.loading') }}</div>
        <div v-else-if="featuredCourses.length === 0" class="text-slate-500">{{ $t('home.no_published_courses') }}</div>
        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <article v-for="course in featuredCourses" :key="course.id" class="bg-slate-50 rounded-2xl overflow-hidden border border-slate-100">
            <img
              :src="courseThumbnailSrc(course.thumbnail)"
              :alt="courseThumbnailAlt(course)"
              class="w-full h-44 object-cover"
              @error="onCourseThumbnailError"
            />
            <div class="p-5">
              <h3 class="font-bold text-lg mb-1">{{ course.title }}</h3>
              <p class="text-sm text-slate-500 mb-3">{{ course.instructor?.name }}</p>
              <div class="flex items-center justify-between text-sm text-slate-600 mb-4">
                <span>{{ $t('courses.lessons_count', { count: course.lessons_count || 0 }) }}</span>
                <span class="font-bold" :style="{ color: settings.accent_color || '#0D9488' }">
                  {{ course.pricing_type === 'free' ? $t('courses.free') : `${course.price}` }}
                </span>
              </div>
              <NuxtLink :to="localePath(`/courses/${course.slug}`)" class="btn-primary w-full text-center block">{{ $t('courses.view_course') }}</NuxtLink>
            </div>
          </article>
        </div>
      </div>
    </section>

    <section class="py-16">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-8">
          <h2 class="text-3xl font-extrabold">{{ $t('home.stat_certified_teachers') }}</h2>
          <NuxtLink :to="localePath('/teachers')" class="text-sm font-semibold" :style="{ color: settings.accent_color || '#0D9488' }">{{ $t('home.view_all_teachers') }}</NuxtLink>
        </div>
        <div v-if="teachers.length === 0" class="text-slate-500">{{ $t('home.no_teachers') }}</div>
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
          <article v-for="teacher in teachers.slice(0, 8)" :key="teacher.id" class="bg-white rounded-2xl border border-slate-100 p-6 text-center">
            <img v-if="teacher.profile_image" :src="teacher.profile_image" :alt="teacher.name" class="h-16 w-16 rounded-full object-cover mx-auto mb-3" />
            <div v-else class="h-16 w-16 rounded-full mx-auto mb-3 flex items-center justify-center text-white font-bold" :style="{ background: settings.primary_color || '#1E1B4B' }">
              {{ teacher.name?.charAt(0) }}
            </div>
            <h3 class="font-bold">{{ teacher.name }}</h3>
            <p class="text-sm text-slate-500 mt-1">{{ $t('teachers.courses_students_line', { courses: teacher.courses_count, students: teacher.students_count }) }}</p>
          </article>
        </div>
      </div>
    </section>

    <section class="py-16 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl font-extrabold mb-8">{{ $t('home.why_title', { name: brandName }) }}</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
          <div v-for="feature in features" :key="feature.title" class="rounded-2xl border border-slate-100 p-6">
            <h3 class="font-bold mb-2">{{ feature.title }}</h3>
            <p class="text-slate-600 text-sm">{{ feature.description }}</p>
          </div>
        </div>
      </div>
    </section>

    <section class="py-16">
      <div class="max-w-5xl mx-auto px-4">
        <div class="rounded-3xl p-8 md:p-12 text-white" :style="{ background: settings.primary_color || '#1E1B4B' }">
          <h2 class="text-3xl font-extrabold mb-3">{{ $t('home.teacher_banner_title') }}</h2>
          <p class="text-slate-200 mb-6">{{ $t('home.teacher_banner_subtitle') }}</p>
          <NuxtLink :to="localePath('/register')" class="btn-primary inline-block px-6 py-3">{{ $t('home.register_as_teacher') }}</NuxtLink>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
const { settings, brandName, tagline, heroTitle, heroSubtitle } = useSiteSettings()
const { localePath } = useLocalizedRoute()
const { locale: contentLocale } = useContentLocale()
const { t } = useLocale()

const localizedBrandName = computed(() => settings.value.site_name || brandName.value || 'LearnOnCue')

useHead({
  title: () => `${localizedBrandName.value} - ${t('home.platform_tagline')}`,
  meta: [
    { name: 'description', content: heroSubtitle.value }
  ]
})

const loading = ref(true)
const featuredCourses = ref<any[]>([])
const stages = ref<any[]>([])
const teachers = ref<any[]>([])
const stats = ref({ teachers: 0, courses: 0, lessons: 0, students: 0 })

const statCards = computed(() => {
  const _locale = contentLocale.value
  return [
  { key: 'teachers', value: stats.value.teachers, label: t('home.stat_certified_teachers') },
  { key: 'courses', value: stats.value.courses, label: t('home.stat_published_courses') },
  { key: 'lessons', value: stats.value.lessons, label: t('home.stat_published_lessons') },
  { key: 'students', value: stats.value.students, label: t('home.stat_enrolled_students') },
]
})

const features = computed(() => {
  const _locale = contentLocale.value
  return [
  { title: t('home.feature_recorded_title'), description: t('home.feature_recorded_desc') },
  { title: t('home.feature_quizzes_title'), description: t('home.feature_quizzes_desc') },
  { title: t('home.feature_teacher_owned_title'), description: t('home.feature_teacher_owned_desc') },
  { title: t('home.feature_manual_payment_title'), description: t('home.feature_manual_payment_desc') },
]
})

onMounted(async () => {
  const api = useApi()
  try {
    const [home, featured, catalog, stageRes, teacherRes] = await Promise.all([
      api.get('/public/home'),
      api.get('/courses/featured'),
      api.get('/courses', { params: { status: 'published', exclude_description: true } }),
      api.get('/educational-stages'),
      api.get('/teachers')
    ])
    stats.value = home.data?.data || stats.value
    const featuredData = featured.data?.data || []
    const catalogData = catalog.data?.data
    const published = Array.isArray(catalogData) ? catalogData : (catalogData?.data || [])
    featuredCourses.value = (featuredData.length ? featuredData : published).slice(0, 6)
    stages.value = stageRes.data?.data || []
    teachers.value = teacherRes.data?.data || []
  } catch (error) {
    featuredCourses.value = []
  } finally {
    loading.value = false
  }
})
</script>
