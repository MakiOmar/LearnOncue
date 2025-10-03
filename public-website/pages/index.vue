<template>
  <div>
    <!-- Hero Section -->
    <section class="hero">
      <div class="hero-content">
        <div class="text-center">
          <h1 class="hero-title">
            {{ $t('hero.title') }}
          </h1>
          <p class="hero-subtitle">
            {{ $t('hero.subtitle') }}
          </p>
          <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <NuxtLink to="/courses" class="btn-primary text-lg px-8 py-3">
              {{ $t('hero.browse_courses') }}
            </NuxtLink>
            <NuxtLink to="/register" class="btn-outline text-lg px-8 py-3 bg-white text-primary-600 hover:bg-primary-50">
              {{ $t('hero.get_started') }}
            </NuxtLink>
          </div>
        </div>
      </div>
    </section>

    <!-- Features Section -->
    <section class="py-16 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
          <h2 class="text-3xl font-bold text-gray-900 mb-4">
            {{ $t('features.title') }}
          </h2>
          <p class="text-xl text-gray-600 max-w-3xl mx-auto">
            {{ $t('features.subtitle') }}
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
          <div v-for="feature in features" :key="feature.id" class="text-center">
            <div class="w-16 h-16 bg-primary-100 rounded-full flex items-center justify-center mx-auto mb-4">
              <svg class="w-8 h-8 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="feature.icon"></path>
              </svg>
            </div>
            <h3 class="text-xl font-semibold text-gray-900 mb-2">
              {{ feature.title }}
            </h3>
            <p class="text-gray-600">
              {{ feature.description }}
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- Featured Courses Section -->
    <section class="py-16 bg-gray-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
          <h2 class="text-3xl font-bold text-gray-900 mb-4">
            {{ $t('courses.featured_courses') }}
          </h2>
          <p class="text-xl text-gray-600 max-w-3xl mx-auto">
            {{ $t('courses.featured_subtitle') }}
          </p>
        </div>

        <div v-if="loading" class="flex justify-center">
          <div class="loading-spinner"></div>
        </div>

        <div v-else-if="featuredCourses.length === 0" class="text-center py-12">
          <p class="text-gray-500">{{ $t('courses.no_featured_courses') }}</p>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
          <div v-for="course in featuredCourses" :key="course.id" class="course-card">
            <div class="course-card-image-container">
              <img 
                v-if="course.thumbnail" 
                :src="course.thumbnail" 
                :alt="course.title"
                class="course-card-image"
              />
              <div v-else class="course-card-image bg-gray-200 flex items-center justify-center">
                <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                </svg>
              </div>
              <div class="absolute top-4 right-4">
                <span class="badge badge-primary">
                  {{ $t('courses.featured') }}
                </span>
              </div>
            </div>
            
            <div class="course-card-content">
              <h3 class="course-card-title">
                {{ course.title }}
              </h3>
              <p class="course-card-description">
                {{ course.description }}
              </p>
              
              <div class="course-card-meta">
                <div class="flex items-center space-x-4">
                  <span class="text-sm text-gray-500">
                    <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    {{ course.duration_hours }}h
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
                    {{ formatPrice(course.price, course.currency) }}
                  </span>
                </div>
              </div>
              
              <div class="mt-4">
                <NuxtLink 
                  :to="`/courses/${course.slug}`" 
                  class="btn-primary w-full text-center block"
                >
                  {{ $t('courses.view_course') }}
                </NuxtLink>
              </div>
            </div>
          </div>
        </div>

        <div class="text-center mt-12">
          <NuxtLink to="/courses" class="btn-outline text-lg px-8 py-3">
            {{ $t('courses.view_all_courses') }}
          </NuxtLink>
        </div>
      </div>
    </section>

    <!-- Statistics Section -->
    <section class="py-16 bg-primary-600 text-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 text-center">
          <div v-for="stat in statistics" :key="stat.id">
            <div class="text-4xl font-bold mb-2">{{ stat.value }}</div>
            <div class="text-primary-100">{{ stat.label }}</div>
          </div>
        </div>
      </div>
    </section>

    <!-- CTA Section -->
    <section class="py-16 bg-white">
      <div class="max-w-4xl mx-auto text-center px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl font-bold text-gray-900 mb-4">
          {{ $t('cta.title') }}
        </h2>
        <p class="text-xl text-gray-600 mb-8">
          {{ $t('cta.subtitle') }}
        </p>
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
          <NuxtLink to="/register" class="btn-primary text-lg px-8 py-3">
            {{ $t('cta.get_started') }}
          </NuxtLink>
          <NuxtLink to="/contact" class="btn-outline text-lg px-8 py-3">
            {{ $t('cta.contact_us') }}
          </NuxtLink>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
// SEO Meta
useHead({
  title: 'LearnOnCue - Educational Platform for Egyptian Schools',
  meta: [
    { name: 'description', content: 'Comprehensive educational platform for Egyptian schools with recorded lessons and private tutoring sessions' },
    { property: 'og:title', content: 'LearnOnCue - Educational Platform for Egyptian Schools' },
    { property: 'og:description', content: 'Comprehensive educational platform for Egyptian schools with recorded lessons and private tutoring sessions' },
    { property: 'og:type', content: 'website' },
    { property: 'og:url', content: 'https://learnoncue.com' },
    { name: 'twitter:title', content: 'LearnOnCue - Educational Platform for Egyptian Schools' },
    { name: 'twitter:description', content: 'Comprehensive educational platform for Egyptian schools with recorded lessons and private tutoring sessions' }
  ]
})

// Reactive data
const loading = ref(true)
const featuredCourses = ref([])
const selectedCurrency = ref(null)

// Static data
const features = [
  {
    id: 1,
    title: 'Comprehensive Courses',
    description: 'Access to a wide range of educational courses covering all Egyptian curriculum subjects',
    icon: 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'
  },
  {
    id: 2,
    title: 'Expert Teachers',
    description: 'Learn from qualified and experienced teachers who understand the Egyptian education system',
    icon: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'
  },
  {
    id: 3,
    title: 'Flexible Learning',
    description: 'Study at your own pace with 24/7 access to course materials and recorded lessons',
    icon: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'
  }
]

const statistics = [
  {
    id: 1,
    value: '500+',
    label: 'Courses Available'
  },
  {
    id: 2,
    value: '50+',
    label: 'Expert Teachers'
  },
  {
    id: 3,
    value: '10,000+',
    label: 'Happy Students'
  },
  {
    id: 4,
    value: '95%',
    label: 'Success Rate'
  }
]

// Methods
const loadFeaturedCourses = async () => {
  try {
    const api = useApi()
    const response = await api.get('/courses/featured')
    featuredCourses.value = response.data.data
  } catch (error) {
    console.error('Failed to load featured courses:', error)
  } finally {
    loading.value = false
  }
}

const formatPrice = (price: number, currency: any) => {
  if (!currency) return `$${price}`
  
  const formattedPrice = price.toFixed(currency.decimal_places || 2)
  
  if (currency.position === 'before') {
    return `${currency.symbol}${formattedPrice}`
  } else {
    return `${formattedPrice} ${currency.symbol}`
  }
}

// Load data on mount
onMounted(async () => {
  await loadFeaturedCourses()
})
</script>
