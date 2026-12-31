<template>
  <div class="min-h-screen bg-slate-50">
    <!-- Page Header -->
    <div class="bg-white border-b border-slate-100">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between">
          <div>
            <h1 class="text-3xl font-bold text-gray-900 mb-2">
              {{ $t('courses.all_courses') }}
            </h1>
            <p class="text-gray-600">
              {{ $t('courses.discover_courses_subtitle') }}
            </p>
          </div>
          <div class="mt-4 md:mt-0">
            <div class="flex items-center space-x-4">
              <span class="text-sm text-gray-500">
                {{ $t('courses.showing_results', { count: filteredCourses.length, total: courses.length }) }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <div class="flex flex-col lg:flex-row gap-8">
        <!-- Sidebar Filters -->
        <div class="lg:w-64 flex-shrink-0">
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
              {{ $t('courses.filters') }}
            </h3>

            <!-- Search -->
            <div class="mb-6">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('courses.search_courses') }}
              </label>
              <input
                v-model="searchQuery"
                type="text"
                :placeholder="$t('courses.search_placeholder')"
                class="form-input"
                @input="debounceSearch"
              />
            </div>

            <!-- Category Filter -->
            <div class="mb-6">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('courses.category') }}
              </label>
              <select
                v-model="filters.subject_id"
                @change="applyFilters"
                class="form-select"
              >
                <option value="">{{ $t('courses.all_categories') }}</option>
                <option
                  v-for="subject in subjects"
                  :key="subject.id"
                  :value="subject.id"
                >
                  {{ subject.name }}
                </option>
              </select>
            </div>

            <!-- Educational Stage Filter -->
            <div v-if="!isStudent" class="mb-6">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('courses.educational_stage') }}
              </label>
              <select
                v-model="filters.educational_stage_id"
                @change="applyFilters"
                class="form-select"
              >
                <option value="">{{ $t('courses.all_stages') }}</option>
                <option
                  v-for="stage in educationalStages"
                  :key="stage.id"
                  :value="stage.id"
                >
                  {{ stage.name }}
                </option>
              </select>
            </div>

            <!-- Level Filter -->
            <div v-if="!isStudent" class="mb-6">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('courses.level') }}
              </label>
              <select
                v-model="filters.level_id"
                @change="applyFilters"
                class="form-select"
              >
                <option value="">{{ $t('courses.all_levels') }}</option>
                <option
                  v-for="level in levels"
                  :key="level.id"
                  :value="level.id"
                >
                  {{ levelLabel(level) }}
                </option>
              </select>
            </div>

            <!-- Price Filter -->
            <div class="mb-6">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('courses.price_range') }}
              </label>
              <select
                v-model="filters.pricing_type"
                @change="applyFilters"
                class="form-select"
              >
                <option value="">{{ $t('courses.all_prices') }}</option>
                <option value="free">{{ $t('courses.free') }}</option>
                <option value="paid">{{ $t('courses.paid') }}</option>
              </select>
            </div>

            <!-- Difficulty Filter -->
            <div class="mb-6">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('courses.difficulty') }}
              </label>
              <select
                v-model="filters.difficulty_level"
                @change="applyFilters"
                class="form-select"
              >
                <option value="">{{ $t('courses.all_difficulties') }}</option>
                <option value="beginner">{{ $t('courses.beginner') }}</option>
                <option value="intermediate">{{ $t('courses.intermediate') }}</option>
                <option value="advanced">{{ $t('courses.advanced') }}</option>
              </select>
            </div>

            <!-- Clear Filters -->
            <button
              @click="clearFilters"
              class="btn-outline w-full"
            >
              {{ $t('courses.clear_filters') }}
            </button>
          </div>
        </div>

        <!-- Main Content -->
        <div class="flex-1">
          <!-- Sort and View Options -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
              <div class="flex items-center space-x-4 mb-4 sm:mb-0">
                <span class="text-sm text-gray-700">
                  {{ $t('courses.sort_by') }}
                </span>
                <select
                  v-model="sortBy"
                  @change="applySorting"
                  class="form-select text-sm"
                >
                  <option value="newest">{{ $t('courses.newest') }}</option>
                  <option value="oldest">{{ $t('courses.oldest') }}</option>
                  <option value="price_low">{{ $t('courses.price_low_to_high') }}</option>
                  <option value="price_high">{{ $t('courses.price_high_to_low') }}</option>
                  <option value="rating">{{ $t('courses.highest_rated') }}</option>
                  <option value="popular">{{ $t('courses.most_popular') }}</option>
                  <option value="title">{{ $t('courses.title_a_z') }}</option>
                </select>
              </div>
              <div class="flex items-center space-x-2">
                <span class="text-sm text-gray-700">{{ $t('courses.view') }}</span>
                <button
                  @click="viewMode = 'grid'"
                  :class="[
                    'p-2 rounded-md',
                    viewMode === 'grid' ? 'bg-primary-100 text-primary-600' : 'text-gray-400 hover:text-gray-600'
                  ]"
                >
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                  </svg>
                </button>
                <button
                  @click="viewMode = 'list'"
                  :class="[
                    'p-2 rounded-md',
                    viewMode === 'list' ? 'bg-primary-100 text-primary-600' : 'text-gray-400 hover:text-gray-600'
                  ]"
                >
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path>
                  </svg>
                </button>
              </div>
            </div>
          </div>

          <!-- Loading State -->
          <div v-if="loading" class="flex justify-center py-12">
            <div class="loading-spinner"></div>
          </div>

          <!-- No Results -->
          <div v-else-if="filteredCourses.length === 0" class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
            </svg>
            <h3 class="text-lg font-medium text-gray-900 mb-2">
              {{ $t('courses.no_courses_found') }}
            </h3>
            <p class="text-gray-500 mb-4">
              {{ $t('courses.try_adjusting_filters') }}
            </p>
            <button
              @click="clearFilters"
              class="btn-primary"
            >
              {{ $t('courses.clear_filters') }}
            </button>
          </div>

          <!-- Courses Grid -->
          <div v-else-if="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div v-for="course in paginatedCourses" :key="course.id" class="course-card rounded-2xl">
              <div class="relative">
                <img
                  :src="courseThumbnailSrc(course.thumbnail)"
                  :alt="courseThumbnailAlt(course)"
                  class="course-card-image"
                  @error="onCourseThumbnailError"
                />
                <div class="absolute top-4 right-4">
                  <span v-if="course.is_featured" class="badge badge-primary">
                    {{ $t('courses.featured') }}
                  </span>
                </div>
              </div>
              
              <div class="course-card-content">
                <h3 class="course-card-title">
                  {{ course.title }}
                </h3>
                <p v-if="course.instructor?.name" class="text-sm text-gray-600 mb-2">
                  {{ course.instructor.name }}
                </p>
                
                <div class="course-card-meta">
                  <div class="flex items-center space-x-4">
                    <span class="text-sm text-gray-500">
                      <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                      </svg>
                      {{ formatCourseDuration(course, { minutes: $t('courses.minutes'), hours: $t('courses.hours') }) }}
                    </span>
                    <span class="text-sm text-gray-500">
                      <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                      </svg>
                      {{ course.students_count }} {{ $t('courses.students') }}
                    </span>
                  </div>
                  <div class="course-card-price">
                    <span v-if="course.pricing_type === 'free'" class="text-success-600 font-bold">
                      {{ $t('courses.free') }}
                    </span>
                    <span v-else>
                      {{ formatPrice(course.sale_price && Number(course.sale_price) > 0 && Number(course.sale_price) < Number(course.price) ? course.sale_price : course.price) }}
                    </span>
                  </div>
                </div>
                
                <div class="mt-4">
                  <NuxtLink 
                    :to="localePath(`/courses/${course.slug}`)" 
                    class="btn-primary w-full text-center block"
                  >
                    {{ $t('courses.view_course') }}
                  </NuxtLink>
                </div>
              </div>
            </div>
          </div>

          <!-- Courses List -->
          <div v-else class="space-y-6">
            <div v-for="course in paginatedCourses" :key="course.id" class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
              <div class="flex flex-col md:flex-row md:items-center">
                <div class="md:w-48 md:flex-shrink-0 mb-4 md:mb-0">
                  <img
                    :src="courseThumbnailSrc(course.thumbnail)"
                    :alt="courseThumbnailAlt(course)"
                    class="w-full h-32 object-cover rounded-lg"
                    @error="onCourseThumbnailError"
                  />
                </div>
                
                <div class="flex-1 md:ml-6">
                  <div class="flex items-start justify-between">
                    <div class="flex-1">
                      <h3 class="text-xl font-semibold text-gray-900 mb-2">
                        {{ course.title }}
                      </h3>
                      
                      <div class="flex items-center space-x-6 text-sm text-gray-500 mb-4">
                        <span class="flex items-center">
                          <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                          </svg>
                          {{ course.instructor?.name }}
                        </span>
                        <span class="flex items-center">
                          <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                          </svg>
                          {{ formatCourseDuration(course, { minutes: $t('courses.minutes'), hours: $t('courses.hours') }) }}
                        </span>
                        <span class="flex items-center">
                          <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                          </svg>
                          {{ course.students_count }} {{ $t('courses.students') }}
                        </span>
                      </div>
                    </div>
                    
                    <div class="ml-4 text-right">
                      <div class="mb-2">
                        <span v-if="course.pricing_type === 'free'" class="text-success-600 font-bold text-lg">
                          {{ $t('courses.free') }}
                        </span>
                        <span v-else class="text-primary-600 font-bold text-lg">
                          {{ formatPrice(course.sale_price && Number(course.sale_price) > 0 && Number(course.sale_price) < Number(course.price) ? course.sale_price : course.price) }}
                        </span>
                      </div>
                      <NuxtLink 
                        :to="localePath(`/courses/${course.slug}`)" 
                        class="btn-primary"
                      >
                        {{ $t('courses.view_course') }}
                      </NuxtLink>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="totalPages > 1" class="mt-8 flex justify-center">
            <nav class="flex items-center space-x-2">
              <button
                @click="currentPage = Math.max(1, currentPage - 1)"
                :disabled="currentPage === 1"
                class="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
              >
                {{ $t('common.previous') }}
              </button>
              
              <template v-for="page in getPageNumbers()" :key="page">
                <button
                  v-if="typeof page === 'number'"
                  @click="currentPage = page"
                  :class="[
                    'px-3 py-2 text-sm font-medium rounded-md',
                    page === currentPage
                      ? 'bg-primary-600 text-white'
                      : 'text-gray-700 bg-white border border-gray-300 hover:bg-gray-50'
                  ]"
                >
                  {{ page }}
                </button>
                <span v-else class="px-3 py-2 text-sm text-gray-500">
                  {{ page }}
                </span>
              </template>
              
              <button
                @click="currentPage = Math.min(totalPages, currentPage + 1)"
                :disabled="currentPage === totalPages"
                class="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
              >
                {{ $t('common.next') }}
              </button>
            </nav>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { getLocalizedLevelName } from '@/utils/levelUtils'
const { isStudent, init, user, token } = useAuth()

const { locale: contentLocale } = useContentLocale()
const { localePath } = useLocalizedRoute()

const levelLabel = (level: any) => getLocalizedLevelName(level, contentLocale.value)

const { t } = useLocale()
const { brandName } = useSiteSettings()

// SEO Meta
useHead({
  title: () => t('courses.all_courses'),
  meta: [
    { name: 'description', content: () => t('courses.seo_catalog', { name: brandName.value }) },
    { property: 'og:title', content: () => t('courses.all_courses') },
    { property: 'og:description', content: () => t('courses.seo_catalog', { name: brandName.value }) },
    { property: 'og:type', content: 'website' }
  ]
})

const runtimeConfig = useRuntimeConfig()

const catalogViewerKey = computed(() => (token.value ? `user-${token.value.slice(-8)}` : 'guest'))

const { data: coursesData, pending: coursesPending } = await useAsyncData(
  () => `catalog-courses-${contentLocale.value}-${catalogViewerKey.value}`,
  async () => {
    const baseURL = import.meta.server
      ? runtimeConfig.public.apiServerBase
      : runtimeConfig.public.apiBase
  const localeCode = contentLocale.value

    try {
      const envelope = await $fetch<{ data?: unknown }>(`${baseURL}/courses`, {
        params: {
          status: 'published',
          locale: localeCode,
          include: 'instructor,subject,educationalStage,level,currency,language',
          exclude_description: true,
        },
        headers: {
          Accept: 'application/json',
          'Accept-Language': localeCode,
          'X-Content-Locale': localeCode,
          ...( token.value ? { Authorization: `Bearer ${token.value}` } : {}),
        },
      })
      const data = envelope?.data as { data?: unknown[] } | unknown[] | undefined
      if (Array.isArray(data)) {
        return data
      }
      if (data && Array.isArray((data as { data?: unknown[] }).data)) {
        return (data as { data: unknown[] }).data
      }
      return []
    } catch (error) {
      console.error('Failed to load courses:', error)
      return []
    }
  },
  { watch: [contentLocale, catalogViewerKey] },
)

const courses = computed(() => coursesData.value ?? [])
const loading = computed(() => coursesPending.value)

// Reactive data
const subjects = ref([])
const educationalStages = ref([])
const levels = ref([])
const searchQuery = ref('')
const viewMode = ref('grid')
const sortBy = ref('newest')
const currentPage = ref(1)
const itemsPerPage = 12

// Filters
const filters = ref({
  subject_id: '',
  educational_stage_id: '',
  level_id: '',
  pricing_type: '',
  difficulty_level: ''
})

// Computed properties
const filteredCourses = computed(() => {
  let filtered = Array.isArray(courses.value) ? [...courses.value] : []

  // Search filter
  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(course => 
      course.title.toLowerCase().includes(query) ||
      course.instructor?.name.toLowerCase().includes(query)
    )
  }

  // Category filter
  if (filters.value.subject_id) {
    filtered = filtered.filter(course => course.subject_id === parseInt(filters.value.subject_id))
  }

  // Educational stage filter
  if (filters.value.educational_stage_id) {
    filtered = filtered.filter(course => course.educational_stage_id === parseInt(filters.value.educational_stage_id))
  }

  // Level filter
  if (filters.value.level_id) {
    filtered = filtered.filter(course => course.level_id === parseInt(filters.value.level_id))
  }

  // Price filter
  if (filters.value.pricing_type) {
    filtered = filtered.filter(course => course.pricing_type === filters.value.pricing_type)
  }

  // Difficulty filter
  if (filters.value.difficulty_level) {
    filtered = filtered.filter(course => course.difficulty_level === filters.value.difficulty_level)
  }

  // Sorting
  switch (sortBy.value) {
    case 'newest':
      filtered.sort((a, b) => new Date(b.created_at).getTime() - new Date(a.created_at).getTime())
      break
    case 'oldest':
      filtered.sort((a, b) => new Date(a.created_at).getTime() - new Date(b.created_at).getTime())
      break
    case 'price_low':
      filtered.sort((a, b) => (a.price || 0) - (b.price || 0))
      break
    case 'price_high':
      filtered.sort((a, b) => (b.price || 0) - (a.price || 0))
      break
    case 'rating':
      filtered.sort((a, b) => (b.rating || 0) - (a.rating || 0))
      break
    case 'popular':
      filtered.sort((a, b) => (b.students_count || 0) - (a.students_count || 0))
      break
    case 'title':
      filtered.sort((a, b) => a.title.localeCompare(b.title))
      break
  }

  return filtered
})

const totalPages = computed(() => Math.ceil(filteredCourses.value.length / itemsPerPage))

const paginatedCourses = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage
  const end = start + itemsPerPage
  return filteredCourses.value.slice(start, end)
})

// Methods
const loadSubjects = async () => {
  try {
    const api = useApi()
    const response = await api.get('/subjects')
    subjects.value = response.data.data
  } catch (error) {
    console.error('Failed to load subjects:', error)
  }
}

const loadEducationalStages = async () => {
  try {
    const api = useApi()
    const response = await api.get('/educational-stages')
    educationalStages.value = response.data.data
  } catch (error) {
    console.error('Failed to load educational stages:', error)
  }
}

const loadLevels = async () => {
  try {
    const api = useApi()
    const response = await api.get('/levels')
    levels.value = response.data.data
  } catch (error) {
    console.error('Failed to load levels:', error)
  }
}

const applyFilters = () => {
  currentPage.value = 1
}

const applySorting = () => {
  currentPage.value = 1
}

const clearFilters = () => {
  filters.value = {
    subject_id: '',
    educational_stage_id: '',
    level_id: '',
    pricing_type: '',
    difficulty_level: ''
  }
  searchQuery.value = ''
  currentPage.value = 1
}

const formatPrice = (price: number) => {
  return `${Number(price || 0).toFixed(2)} EGP`
}

const getPageNumbers = () => {
  const pages = []
  const total = totalPages.value
  const current = currentPage.value
  
  if (total <= 7) {
    for (let i = 1; i <= total; i++) {
      pages.push(i)
    }
  } else {
    pages.push(1)
    
    if (current > 4) {
      pages.push('...')
    }
    
    const start = Math.max(2, current - 1)
    const end = Math.min(total - 1, current + 1)
    
    for (let i = start; i <= end; i++) {
      pages.push(i)
    }
    
    if (current < total - 3) {
      pages.push('...')
    }
    
    if (total > 1) {
      pages.push(total)
    }
  }
  
  return pages
}

const debounceSearch = (() => {
  let timeout: NodeJS.Timeout
  return () => {
    clearTimeout(timeout)
    timeout = setTimeout(() => {
      applyFilters()
    }, 300)
  }
})()

// Load data on mount
onMounted(async () => {
  await init()
  if (isStudent.value) {
    const settings = await useApi().get('/settings')
    const year = settings.data.data?.current_academic_year
    if (!user.value?.educational_stage_id || !user.value?.level_id || user.value?.level_confirmed_year !== year) {
      await navigateTo({ path: localePath('/profile'), query: { need: 'stage' } })
      return
    }
  }
  await Promise.all([loadSubjects(), loadEducationalStages(), loadLevels()])
})

// Watch for route changes
watch(() => useRoute().query, (newQuery) => {
  if (newQuery.search) {
    searchQuery.value = newQuery.search as string
  }
  if (newQuery.category) {
    filters.value.subject_id = newQuery.category as string
  }
  if (newQuery.educational_stage_id || newQuery.stage) {
    filters.value.educational_stage_id = (newQuery.educational_stage_id || newQuery.stage) as string
  }
  if (newQuery.level) {
    filters.value.level_id = newQuery.level as string
  }
  if (newQuery.price) {
    filters.value.pricing_type = newQuery.price as string
  }
  if (newQuery.difficulty) {
    filters.value.difficulty_level = newQuery.difficulty as string
  }
  if (newQuery.sort) {
    sortBy.value = newQuery.sort as string
  }
}, { immediate: true })
</script>
