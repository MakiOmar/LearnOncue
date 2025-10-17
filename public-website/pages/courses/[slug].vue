<template>
  <div v-if="loading" class="min-h-screen bg-gray-50 flex items-center justify-center">
    <div class="loading-spinner"></div>
  </div>

  <div v-else-if="!course" class="min-h-screen bg-gray-50 flex items-center justify-center">
    <div class="text-center">
      <h1 class="text-2xl font-bold text-gray-900 mb-4">{{ $t('courses.course_not_found') }}</h1>
      <NuxtLink to="/courses" class="btn-primary">{{ $t('courses.browse_all_courses') }}</NuxtLink>
    </div>
  </div>

  <div v-else class="min-h-screen bg-gray-50">
    <!-- Course Header -->
    <div class="bg-white border-b border-gray-200">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between">
          <div class="flex-1">
            <!-- Breadcrumb -->
            <nav class="flex mb-4" aria-label="Breadcrumb">
              <ol class="flex items-center space-x-4 rtl:space-x-reverse">
                <li>
                  <NuxtLink to="/" class="text-gray-400 hover:text-gray-500">
                    {{ $t('common.home') }}
                  </NuxtLink>
                </li>
                <li>
                  <div class="flex items-center">
                    <svg class="flex-shrink-0 h-5 w-5 text-gray-300 rtl:rotate-180" fill="currentColor" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                    </svg>
                    <NuxtLink to="/courses" class="ml-4 rtl:ml-0 rtl:mr-4 text-gray-400 hover:text-gray-500">
                      {{ $t('navigation.courses') }}
                    </NuxtLink>
                  </div>
                </li>
                <li>
                  <div class="flex items-center">
                    <svg class="flex-shrink-0 h-5 w-5 text-gray-300 rtl:rotate-180" fill="currentColor" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                    </svg>
                    <span class="ml-4 rtl:ml-0 rtl:mr-4 text-gray-500">{{ course.title }}</span>
                  </div>
                </li>
              </ol>
            </nav>

            <!-- Course Title and Meta -->
            <div class="mb-6">
              <h1 class="text-4xl font-bold text-gray-900 mb-4">{{ course.title }}</h1>
              <div class="flex flex-wrap items-center gap-4 text-sm text-gray-600 rtl:gap-4">
                <span class="flex items-center">
                  <svg class="w-4 h-4 mr-1 rtl:mr-0 rtl:ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                  </svg>
                  {{ course.instructor?.name }}
                </span>
                <span class="flex items-center">
                  <svg class="w-4 h-4 mr-1 rtl:mr-0 rtl:ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                  </svg>
                  {{ course.duration_hours }}h {{ $t('courses.duration') }}
                </span>
                <span class="flex items-center">
                  <svg class="w-4 h-4 mr-1 rtl:mr-0 rtl:ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                  </svg>
                  {{ course.students_count }} {{ $t('courses.students') }}
                </span>
                <span class="flex items-center">
                  <svg class="w-4 h-4 mr-1 rtl:mr-0 rtl:ml-1" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                  </svg>
                  {{ course.rating || 0 }} ({{ course.reviews_count || 0 }} {{ $t('courses.reviews') }})
                </span>
              </div>
            </div>

            <!-- Course Tags -->
            <div class="flex flex-wrap gap-2 mb-6">
              <span v-if="course.is_featured" class="badge badge-primary">
                {{ $t('courses.featured') }}
              </span>
              <span class="badge badge-secondary">
                {{ course.subject?.name }}
              </span>
              <span class="badge badge-secondary">
                {{ course.educational_stage?.name }}
              </span>
              <span class="badge badge-secondary">
                {{ course.level?.name }}
              </span>
              <span class="badge" :class="course.difficulty_level === 'beginner' ? 'badge-success' : course.difficulty_level === 'intermediate' ? 'badge-warning' : 'badge-error'">
                {{ $t(`courses.${course.difficulty_level}`) }}
              </span>
            </div>
          </div>

          <!-- Course Price and Enroll -->
          <div class="lg:w-80 lg:ml-8 rtl:lg:ml-0 rtl:lg:mr-8 mt-6 lg:mt-0">
            <div class="bg-white border border-gray-200 rounded-lg p-6 sticky top-8">
              <div class="text-center mb-6">
                <div class="text-3xl font-bold text-gray-900 mb-2">
                  <span v-if="course.pricing_type === 'free'">
                    {{ $t('courses.free') }}
                  </span>
                  <span v-else>
                    {{ formatPrice(course.price, course.currency) }}
                  </span>
                </div>
                <div v-if="course.sale_price && course.sale_price < course.price" class="text-lg text-gray-500 line-through">
                  {{ formatPrice(course.sale_price, course.currency) }}
                </div>
              </div>

              <div class="space-y-4">
                <button
                  v-if="course.pricing_type === 'free'"
                  @click="enrollCourse"
                  :disabled="enrolling"
                  class="btn-primary w-full"
                >
                  <span v-if="enrolling">{{ $t('courses.enrolling') }}...</span>
                  <span v-else>{{ $t('courses.enroll_now') }}</span>
                </button>
                
                <button
                  v-else
                  @click="purchaseCourse"
                  :disabled="purchasing"
                  class="btn-primary w-full"
                >
                  <span v-if="purchasing">{{ $t('courses.purchasing') }}...</span>
                  <span v-else>{{ $t('courses.purchase_course') }}</span>
                </button>

                <button
                  @click="addToWishlist"
                  :disabled="wishlistLoading"
                  class="btn-outline w-full"
                >
                  <span v-if="wishlistLoading">{{ $t('courses.adding') }}...</span>
                  <span v-else>{{ $t('courses.add_to_wishlist') }}</span>
                </button>
              </div>

              <!-- Course Includes -->
              <div class="mt-6 pt-6 border-t border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                  {{ $t('courses.course_includes') }}
                </h3>
                <ul class="space-y-2 text-sm text-gray-600">
                  <li class="flex items-center">
                    <svg class="w-4 h-4 text-success-500 mr-2 rtl:mr-0 rtl:ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    {{ course.lessons_count }} {{ $t('courses.lessons') }}
                  </li>
                  <li class="flex items-center">
                    <svg class="w-4 h-4 text-success-500 mr-2 rtl:mr-0 rtl:ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    {{ course.quizzes_count }} {{ $t('courses.quizzes') }}
                  </li>
                  <li class="flex items-center">
                    <svg class="w-4 h-4 text-success-500 mr-2 rtl:mr-0 rtl:ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    {{ $t('courses.certificate') }}
                  </li>
                  <li class="flex items-center">
                    <svg class="w-4 h-4 text-success-500 mr-2 rtl:mr-0 rtl:ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    {{ $t('courses.lifetime_access') }}
                  </li>
                  <li class="flex items-center">
                    <svg class="w-4 h-4 text-success-500 mr-2 rtl:mr-0 rtl:ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    {{ $t('courses.mobile_access') }}
                  </li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <div class="flex flex-col lg:flex-row gap-8 rtl:lg:flex-row-reverse">
        <!-- Main Content -->
        <div class="flex-1">
          <!-- Course Thumbnail -->
          <div v-if="course.thumbnail" class="mb-8">
            <img 
              :src="course.thumbnail" 
              :alt="course.title"
              class="w-full h-64 md:h-96 object-cover rounded-lg shadow-lg"
            />
          </div>

          <!-- Course Description -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-4">
              {{ $t('courses.description') }}
            </h2>
            <div class="prose max-w-none text-gray-700 prose-rtl" v-html="course.html_description || course.description"></div>
          </div>

          <!-- What You'll Learn -->
          <div v-if="course.clean_learning_objectives && course.clean_learning_objectives.length > 0" class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-4">
              {{ $t('courses.what_you_will_learn') }}
            </h2>
            <ul class="grid grid-cols-1 md:grid-cols-2 gap-3">
              <li 
                v-for="objective in course.clean_learning_objectives" 
                :key="objective"
                class="flex items-start"
              >
                <svg class="w-5 h-5 text-success-500 mr-3 rtl:mr-0 rtl:ml-3 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                <span class="text-gray-700" v-html="objective"></span>
              </li>
            </ul>
          </div>

          <!-- Course Content -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">
              {{ $t('courses.course_content') }}
            </h2>
            
            <div v-if="course.lessons && course.lessons.length > 0" class="space-y-4">
              <div 
                v-for="(lesson, index) in course.lessons" 
                :key="lesson.id"
                class="border border-gray-200 rounded-lg p-4 hover:border-primary-300 hover:shadow-md transition-all duration-200 cursor-pointer"
                @click="navigateToLesson(lesson.id)"
              >
                <div class="flex items-center justify-between">
                  <div class="flex items-center">
                    <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center mr-3 rtl:mr-0 rtl:ml-3">
                      <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h1m4 0h1m-6 4h1m4 0h1m-6-8h8a2 2 0 012 2v8a2 2 0 01-2 2H8a2 2 0 01-2-2V8a2 2 0 012-2z"></path>
                      </svg>
                    </div>
                    <div>
                      <h3 class="font-medium text-gray-900 hover:text-primary-600 transition-colors">{{ lesson.title }}</h3>
                      <p class="text-sm text-gray-600" v-if="lesson.description" v-html="lesson.description"></p>
                    </div>
                  </div>
                  <div class="flex items-center space-x-3 rtl:space-x-reverse">
                    <div class="text-sm text-gray-500">
                      {{ lesson.duration_minutes }} {{ $t('courses.minutes') }}
                    </div>
                    <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                  </div>
                </div>
              </div>
            </div>
            
            <div v-else class="text-center py-8 text-gray-500">
              {{ $t('courses.no_lessons_available') }}
            </div>
          </div>

          <!-- Instructor -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">
              {{ $t('courses.instructor') }}
            </h2>
            
            <div class="flex flex-col md:flex-row md:items-center rtl:md:flex-row-reverse">
              <div class="md:w-24 md:h-24 w-16 h-16 bg-primary-100 rounded-full flex items-center justify-center mb-4 md:mb-0 md:mr-6 rtl:md:mr-0 rtl:md:ml-6">
                <span class="text-primary-600 font-bold text-xl">
                  {{ course.instructor?.name?.charAt(0) }}
                </span>
              </div>
              
              <div class="flex-1">
                <h3 class="text-xl font-semibold text-gray-900 mb-2">
                  {{ course.instructor?.name }}
                </h3>
                <p v-if="course.instructor?.bio" class="text-gray-700 mb-4">
                  {{ course.instructor.bio }}
                </p>
                
                <div class="flex items-center space-x-4 rtl:space-x-reverse text-sm text-gray-600">
                  <span class="flex items-center">
                    <svg class="w-4 h-4 mr-1 rtl:mr-0 rtl:ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    {{ course.instructor?.courses_count || 0 }} {{ $t('courses.courses') }}
                  </span>
                  <span class="flex items-center">
                    <svg class="w-4 h-4 mr-1 rtl:mr-0 rtl:ml-1" fill="currentColor" viewBox="0 0 20 20">
                      <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                    </svg>
                    {{ course.instructor?.rating || 0 }} {{ $t('courses.rating') }}
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Course Reviews -->
          <div v-if="course.reviews && course.reviews.length > 0" class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">
              {{ $t('courses.course_reviews') }}
            </h2>
            
            <div class="space-y-6">
              <div 
                v-for="review in course.reviews" 
                :key="review.id"
                class="border-b border-gray-200 pb-6 last:border-b-0 last:pb-0"
              >
                <div class="flex items-start">
                  <div class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center mr-4">
                    <span class="text-gray-600 font-medium">
                      {{ review.user?.name?.charAt(0) }}
                    </span>
                  </div>
                  
                  <div class="flex-1">
                    <div class="flex items-center justify-between mb-2">
                      <h4 class="font-medium text-gray-900">{{ review.user?.name }}</h4>
                      <div class="flex items-center">
                        <div class="flex items-center">
                          <svg 
                            v-for="star in 5" 
                            :key="star"
                            class="w-4 h-4"
                            :class="star <= review.rating ? 'text-yellow-400' : 'text-gray-300'"
                            fill="currentColor" 
                            viewBox="0 0 20 20"
                          >
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                          </svg>
                        </div>
                        <span class="ml-2 text-sm text-gray-500">{{ formatDate(review.created_at) }}</span>
                      </div>
                    </div>
                    <p class="text-gray-700">{{ review.comment }}</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Related Courses Sidebar -->
        <div v-if="relatedCourses.length > 0" class="lg:w-80">
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
              {{ $t('courses.related_courses') }}
            </h3>
            
            <div class="space-y-4">
              <div 
                v-for="relatedCourse in relatedCourses" 
                :key="relatedCourse.id"
                class="flex items-start space-x-3"
              >
                <img 
                  v-if="relatedCourse.thumbnail"
                  :src="relatedCourse.thumbnail" 
                  :alt="relatedCourse.title"
                  class="w-16 h-16 object-cover rounded-lg flex-shrink-0"
                />
                <div v-else class="w-16 h-16 bg-gray-200 rounded-lg flex items-center justify-center flex-shrink-0">
                  <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                  </svg>
                </div>
                
                <div class="flex-1 min-w-0">
                  <NuxtLink 
                    :to="`/courses/${relatedCourse.slug}`"
                    class="text-sm font-medium text-gray-900 hover:text-primary-600 line-clamp-2"
                  >
                    {{ relatedCourse.title }}
                  </NuxtLink>
                  <p class="text-xs text-gray-500 mt-1">
                    {{ relatedCourse.instructor?.name }}
                  </p>
                  <p class="text-sm font-medium text-primary-600 mt-1">
                    <span v-if="relatedCourse.pricing_type === 'free'">
                      {{ $t('courses.free') }}
                    </span>
                    <span v-else>
                      {{ formatPrice(relatedCourse.price, relatedCourse.currency) }}
                    </span>
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
const route = useRoute()
const course = ref(null)
const relatedCourses = ref([])
const loading = ref(true)
const enrolling = ref(false)
const purchasing = ref(false)
const wishlistLoading = ref(false)

// SEO Meta
useHead(() => ({
  title: course.value ? `${course.value.title} - LearnOnCue` : 'Course - LearnOnCue',
  meta: [
    { name: 'description', content: course.value?.description || 'Course details on LearnOnCue' },
    { property: 'og:title', content: course.value?.title || 'Course - LearnOnCue' },
    { property: 'og:description', content: course.value?.description || 'Course details on LearnOnCue' },
    { property: 'og:type', content: 'website' },
    { property: 'og:image', content: course.value?.thumbnail || '' }
  ]
}))

// Methods
const loadCourse = async () => {
  try {
    const api = useApi()
    const response = await api.get(`/courses/slug/${route.params.slug}`, {
      params: {
        include: 'instructor,subject,educationalStage,level,currency,lessons,reviews.user'
      }
    })
    course.value = response.data.data
  } catch (error) {
    console.error('Failed to load course:', error)
  } finally {
    loading.value = false
  }
}

const loadRelatedCourses = async () => {
  if (!course.value) return
  
  try {
    const api = useApi()
    
    // Get current language from localStorage or default to Arabic
    const currentLanguage = localStorage.getItem('selectedLanguage') || 'ar'
    
    const response = await api.get('/courses/related', {
      params: {
        course_id: course.value.id,
        limit: 5,
        language_code: currentLanguage,
        include: 'instructor,currency,language'
      }
    })
    relatedCourses.value = response.data.data
  } catch (error) {
    console.error('Failed to load related courses:', error)
  }
}

const enrollCourse = async () => {
  if (!course.value) return
  
  enrolling.value = true
  try {
    const api = useApi()
    await api.post(`/courses/${course.value.id}/enroll`)
    
    // Show success message
    // You can integrate with a toast notification system here
    
    // Redirect to student dashboard or course content
    await navigateTo('/student')
  } catch (error) {
    console.error('Failed to enroll in course:', error)
    // Show error message
  } finally {
    enrolling.value = false
  }
}

const purchaseCourse = async () => {
  if (!course.value) return
  
  purchasing.value = true
  try {
    const api = useApi()
    const response = await api.post(`/payments/courses/${course.value.id}/purchase`)
    
    // Handle payment response
    if (response.data.data.payment_url) {
      // Redirect to payment gateway
      window.location.href = response.data.data.payment_url
    } else {
      // Payment completed, redirect to course
      await navigateTo(`/student/courses/${course.value.id}`)
    }
  } catch (error) {
    console.error('Failed to purchase course:', error)
    // Show error message
  } finally {
    purchasing.value = false
  }
}

const addToWishlist = async () => {
  if (!course.value) return
  
  wishlistLoading.value = true
  try {
    const api = useApi()
    await api.post(`/courses/${course.value.id}/wishlist`)
    
    // Show success message
    // You can integrate with a toast notification system here
  } catch (error) {
    console.error('Failed to add to wishlist:', error)
    // Show error message
  } finally {
    wishlistLoading.value = false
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

const formatDate = (date: string) => {
  return new Date(date).toLocaleDateString()
}

const navigateToLesson = (lessonId: number) => {
  // Navigate to lesson page with course context
  console.log('Navigating to lesson:', lessonId, 'Course slug:', course.value?.slug)
  const url = `/courses/${course.value?.slug}/lessons/${lessonId}`
  console.log('Navigation URL:', url)
  navigateTo(url)
}

// Load data on mount
onMounted(async () => {
  await loadCourse()
  await loadRelatedCourses()
})

// Watch for route changes
watch(() => route.params.slug, async () => {
  loading.value = true
  await loadCourse()
  await loadRelatedCourses()
})
</script>
