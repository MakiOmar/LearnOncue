<template>
  <div>
    <!-- Hero Section -->
    <section class="bg-blue-600 text-white py-20">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center">
          <h1 class="text-4xl md:text-6xl font-bold mb-6">
            LearnOnCue - Educational Platform
          </h1>
          <p class="text-xl md:text-2xl mb-8 max-w-3xl mx-auto">
            Comprehensive educational platform for Egyptian schools with recorded lessons and private tutoring sessions
          </p>
          <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <NuxtLink to="/courses" class="bg-white text-blue-600 hover:bg-gray-100 text-lg px-8 py-3 rounded-md font-medium">
              Browse Courses
            </NuxtLink>
            <NuxtLink to="/register" class="border-2 border-white text-white hover:bg-white hover:text-blue-600 text-lg px-8 py-3 rounded-md font-medium">
              Get Started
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
            Why Choose LearnOnCue?
          </h2>
          <p class="text-xl text-gray-600 max-w-3xl mx-auto">
            We provide comprehensive educational solutions designed specifically for the Egyptian curriculum
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
          <div v-for="feature in features" :key="feature.id" class="text-center">
            <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
              <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
            Featured Courses
          </h2>
          <p class="text-xl text-gray-600 max-w-3xl mx-auto">
            Discover our most popular and highly-rated courses
          </p>
        </div>

        <div v-if="loading" class="flex justify-center">
          <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
        </div>

        <div v-else-if="featuredCourses.length === 0" class="text-center py-12">
          <p class="text-gray-500">No featured courses available at the moment</p>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
          <div v-for="course in featuredCourses" :key="course.id" class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="relative">
              <img 
                v-if="course.thumbnail" 
                :src="course.thumbnail" 
                :alt="course.title"
                class="w-full h-48 object-cover"
              />
              <div v-else class="w-full h-48 bg-gray-200 flex items-center justify-center">
                <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                </svg>
              </div>
              <div class="absolute top-4 right-4">
                <span class="bg-blue-600 text-white px-2 py-1 rounded text-xs font-medium">
                  Featured
                </span>
              </div>
            </div>
            
            <div class="p-6">
              <h3 class="text-xl font-semibold text-gray-900 mb-2">
                {{ course.title }}
              </h3>
              <p class="text-gray-600 mb-4">
                {{ course.description }}
              </p>
              
              <div class="flex items-center justify-between mb-4">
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
                    {{ course.students_count }} students
                  </span>
                </div>
                <div>
                  <span v-if="course.pricing_type === 'free'" class="text-green-600 font-bold">
                    Free
                  </span>
                  <span v-else>
                    {{ formatPrice(course.price, course.currency) }}
                  </span>
                </div>
              </div>
              
              <div>
                <NuxtLink 
                  :to="`/courses/${course.slug}`" 
                  class="bg-blue-600 hover:bg-blue-700 text-white w-full text-center block px-4 py-2 rounded-md font-medium"
                >
                  View Course
                </NuxtLink>
              </div>
            </div>
          </div>
        </div>

        <div class="text-center mt-12">
          <NuxtLink to="/courses" class="border-2 border-blue-600 text-blue-600 hover:bg-blue-600 hover:text-white text-lg px-8 py-3 rounded-md font-medium">
            View All Courses
          </NuxtLink>
        </div>
      </div>
    </section>

    <!-- Statistics Section -->
    <section class="py-16 bg-blue-600 text-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 text-center">
          <div v-for="stat in statistics" :key="stat.id">
            <div class="text-4xl font-bold mb-2">{{ stat.value }}</div>
            <div class="text-blue-100">{{ stat.label }}</div>
          </div>
        </div>
      </div>
    </section>

    <!-- CTA Section -->
    <section class="py-16 bg-white">
      <div class="max-w-4xl mx-auto text-center px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl font-bold text-gray-900 mb-4">
          Ready to Start Learning?
        </h2>
        <p class="text-xl text-gray-600 mb-8">
          Join thousands of students who are already learning with LearnOnCue
        </p>
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
          <NuxtLink to="/register" class="bg-blue-600 hover:bg-blue-700 text-white text-lg px-8 py-3 rounded-md font-medium">
            Get Started
          </NuxtLink>
          <NuxtLink to="/contact" class="border-2 border-blue-600 text-blue-600 hover:bg-blue-600 hover:text-white text-lg px-8 py-3 rounded-md font-medium">
            Contact Us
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
