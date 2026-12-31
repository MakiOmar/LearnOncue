<template>
  <div v-if="loading" class="min-h-screen bg-gray-50 flex items-center justify-center">
    <div class="loading-spinner"></div>
  </div>

  <div v-else-if="!course" class="min-h-screen bg-gray-50 flex items-center justify-center">
    <div class="text-center">
      <h1 class="text-2xl font-bold text-gray-900 mb-4">{{ $t('courses.course_not_found') }}</h1>
      <NuxtLink :to="localePath('/courses')" class="btn-primary">{{ $t('courses.browse_all_courses') }}</NuxtLink>
    </div>
  </div>

  <div v-else class="min-h-screen bg-slate-50">
    <!-- Hero banner with course thumbnail as background -->
    <section class="relative min-h-[280px] md:min-h-[360px] flex items-end overflow-hidden">
      <img
        v-if="course.thumbnail"
        :src="course.thumbnail"
        :alt="courseThumbnailAlt(course)"
        class="absolute inset-0 w-full h-full object-cover"
        @error="onCourseThumbnailError"
      />
      <div
        class="absolute inset-0"
        :class="course.thumbnail ? 'bg-gradient-to-t from-slate-950/95 via-indigo-950/70 to-slate-900/40' : 'bg-gradient-to-br from-indigo-950 to-slate-950'"
      ></div>

      <div class="relative w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 md:py-14">
        <!-- Breadcrumb -->
        <nav class="flex mb-4" :aria-label="$t('common.breadcrumb')">
          <ol class="flex items-center flex-wrap gap-x-2 gap-y-1 text-sm">
            <li>
              <NuxtLink :to="localePath('/')" class="text-white/70 hover:text-white transition-colors">
                {{ $t('common.home') }}
              </NuxtLink>
            </li>
            <li class="flex items-center text-white/50">
              <svg class="h-4 w-4 mx-2 rtl:rotate-180" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
              </svg>
              <NuxtLink :to="localePath('/courses')" class="text-white/70 hover:text-white transition-colors">
                {{ $t('navigation.courses') }}
              </NuxtLink>
            </li>
            <li class="flex items-center text-white/50">
              <svg class="h-4 w-4 mx-2 rtl:rotate-180" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
              </svg>
              <span class="text-white line-clamp-1">{{ course.title }}</span>
            </li>
          </ol>
        </nav>

        <!-- Title and meta -->
        <h1 class="text-3xl md:text-4xl lg:text-5xl font-bold text-white mb-4 leading-tight">
          {{ course.title }}
        </h1>
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-white/80 mb-5">
          <span class="flex items-center">
            <svg class="w-4 h-4 me-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
            </svg>
            {{ course.instructor?.name }}
          </span>
          <span class="flex items-center">
            <svg class="w-4 h-4 me-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            {{ formatCourseDuration(course, { minutes: $t('courses.minutes'), hours: $t('courses.hours'), duration: $t('courses.duration') }) }}
          </span>
          <span class="flex items-center">
            <svg class="w-4 h-4 me-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
            </svg>
            {{ course.students_count }} {{ $t('courses.students') }}
          </span>
          <span v-if="Number(course.reviews_count) > 0" class="flex items-center">
            <svg class="w-4 h-4 me-1.5" fill="currentColor" viewBox="0 0 20 20">
              <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
            </svg>
            {{ course.rating || 0 }} ({{ course.reviews_count || 0 }} {{ $t('courses.reviews') }})
          </span>
        </div>

        <!-- Tags -->
        <div class="flex flex-wrap gap-2">
          <span v-if="course.is_featured" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-white/20 text-white backdrop-blur-sm">
            {{ $t('courses.featured') }}
          </span>
          <span v-if="course.subject?.name" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-white/15 text-white/90 backdrop-blur-sm">
            {{ course.subject.name }}
          </span>
          <span v-if="course.educational_stage?.name" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-white/15 text-white/90 backdrop-blur-sm">
            {{ course.educational_stage.name }}
          </span>
          <span v-if="course.level?.name" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-white/15 text-white/90 backdrop-blur-sm">
            {{ course.level.name }}
          </span>
          <span
            v-if="course.difficulty_level"
            class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium backdrop-blur-sm"
            :class="course.difficulty_level === 'beginner' ? 'bg-green-500/30 text-green-100' : course.difficulty_level === 'intermediate' ? 'bg-yellow-500/30 text-yellow-100' : 'bg-red-500/30 text-red-100'"
          >
            {{ $t(`courses.${course.difficulty_level}`) }}
          </span>
        </div>
      </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <div class="flex flex-col lg:flex-row gap-8">
        <!-- Main Content -->
        <div class="flex-1 min-w-0 order-2 lg:order-1">
          <!-- Course Description -->
          <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-4">
              {{ $t('courses.description') }}
            </h2>
            <div class="prose max-w-none text-gray-700 prose-rtl" v-html="course.description"></div>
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
            
            <div v-if="course.lessons && course.lessons.length > 0" class="divide-y divide-gray-100 border border-gray-200 rounded-lg overflow-hidden">
              <component
                :is="lesson.can_access ? NuxtLink : 'div'"
                v-for="(lesson, index) in course.lessons"
                :key="lesson.id"
                :to="lesson.can_access ? getLessonUrl(lesson.id) : undefined"
                class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3.5 transition-colors"
                :class="lesson.can_access ? 'hover:bg-primary-50 group' : 'bg-gray-50'"
              >
                <div class="flex items-center gap-3 min-w-0 max-sm:basis-full">
                  <span class="flex-shrink-0 w-7 h-7 rounded-full bg-primary-100 text-primary-700 text-xs font-semibold flex items-center justify-center">
                    {{ index + 1 }}
                  </span>
                  <span class="font-medium text-gray-900 group-hover:text-primary-600 transition-colors sm:truncate">
                    {{ lesson.title }}
                  </span>
                </div>
                <div class="flex items-center gap-3 flex-shrink-0 max-sm:ps-10">
                  <span v-if="lesson.can_access && !course.has_access" class="px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                    {{ $t('courses.free_preview') }}
                  </span>
                  <span v-if="lesson.duration_minutes" class="text-sm text-gray-500">
                    {{ lesson.duration_minutes }} {{ $t('courses.minutes') }}
                  </span>
                  <svg v-if="!lesson.can_access" class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" role="img" :aria-label="$t('courses.lesson_locked')">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                  </svg>
                  <svg v-else class="w-4 h-4 text-gray-400 group-hover:text-primary-500 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                  </svg>
                </div>
              </component>
            </div>

            <p v-if="hasLockedLessons" class="mt-4 text-sm text-gray-600">
              {{ course.pricing_type === 'free' ? $t('courses.lessons_locked_free') : $t('courses.lessons_locked_paid') }}
            </p>
            
            <div v-else-if="!course.lessons || course.lessons.length === 0" class="text-center py-8 text-gray-500">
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
                  <span v-if="Number(course.instructor?.rating) > 0" class="flex items-center">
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

        <!-- Sidebar: price card + related courses -->
        <div class="lg:w-80 flex-shrink-0 order-1 lg:order-2 space-y-6">
          <!-- Purchase card -->
          <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm lg:sticky lg:top-8">
            <div v-if="!course.has_access" class="text-center mb-6">
              <div class="text-3xl font-bold text-gray-900 mb-2">
                <span v-if="course.pricing_type === 'free'">{{ $t('courses.free') }}</span>
                <span v-else>{{ formatPrice(displayPrice) }}</span>
              </div>
              <div v-if="Number(course.sale_price) > 0 && Number(course.sale_price) < Number(course.price)" class="text-lg text-gray-500 line-through">
                {{ formatPrice(course.price) }}
              </div>
            </div>

            <div v-if="actionError" class="mb-3 text-sm text-error-600">{{ actionError }}</div>
            <div v-if="course.pending_payment_request" class="mb-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
              <p>{{ $t('courses.pending_payment') }}</p>
              <NuxtLink :to="localePath(`/payment-requests/${course.pending_payment_request.id}`)" class="mt-2 inline-block font-medium text-amber-950 underline">
                {{ $t('courses.view_pending_payment') }}
              </NuxtLink>
            </div>
            <div class="space-y-3">
              <NuxtLink
                v-if="course.has_access"
                :to="localePath(`/courses/${course.slug}`)"
                class="btn-primary w-full text-center block"
                @click.prevent="openFirstLesson"
              >
                {{ $t('courses.continue_learning') }}
              </NuxtLink>
              <button
                v-else-if="course.pending_payment_request"
                type="button"
                class="btn-primary w-full"
                disabled
              >
                {{ $t('courses.payment_pending') }}
              </button>
              <button
                v-else-if="course.pricing_type === 'free'"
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
                v-if="!course.has_access"
                @click="addToWishlist"
                :disabled="wishlistLoading"
                class="btn-outline w-full"
              >
                <span v-if="wishlistLoading">{{ $t('courses.adding') }}...</span>
                <span v-else>{{ $t('courses.add_to_wishlist') }}</span>
              </button>
            </div>

            <div class="mt-6 pt-6 border-t border-gray-200">
              <h3 class="text-lg font-semibold text-gray-900 mb-4">{{ $t('courses.course_includes') }}</h3>
              <ul class="space-y-2.5 text-sm text-gray-600">
                <li class="flex items-center gap-2">
                  <svg class="w-4 h-4 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                  </svg>
                  {{ course.lessons_count }} {{ $t('courses.lessons') }}
                </li>
                <li class="flex items-center gap-2">
                  <svg class="w-4 h-4 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                  </svg>
                  {{ formatCourseDuration(course, { minutes: $t('courses.minutes'), hours: $t('courses.hours'), duration: $t('courses.duration') }) }}
                </li>
                <li v-if="course.is_certificate_available" class="flex items-center gap-2">
                  <svg class="w-4 h-4 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                  </svg>
                  {{ $t('courses.certificate') }}
                </li>
                <li class="flex items-center gap-2">
                  <svg class="w-4 h-4 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                  </svg>
                  {{ $t('courses.year_access') }}
                </li>
                <li class="flex items-center gap-2">
                  <svg class="w-4 h-4 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                  </svg>
                  {{ $t('courses.mobile_access') }}
                </li>
              </ul>
            </div>
          </div>

          <!-- Related courses -->
          <div v-if="relatedCourses.length > 0" class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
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
                  :src="courseThumbnailSrc(relatedCourse.thumbnail)"
                  :alt="courseThumbnailAlt(relatedCourse)"
                  class="w-16 h-16 object-cover rounded-lg flex-shrink-0"
                  @error="onCourseThumbnailError"
                />
                
                <div class="flex-1 min-w-0">
                  <NuxtLink 
                    :to="localePath(`/courses/${relatedCourse.slug}`)"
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
                      {{ formatPrice(relatedCourse.sale_price && Number(relatedCourse.sale_price) > 0 && Number(relatedCourse.sale_price) < Number(relatedCourse.price) ? relatedCourse.sale_price : relatedCourse.price) }}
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
const { locale: contentLocale } = useContentLocale()
const { localePath } = useLocalizedRoute()

const NuxtLink = resolveComponent('NuxtLink')

const course = ref(null)
const hasLockedLessons = computed(() => (course.value?.lessons || []).some((lesson: any) => !lesson.can_access))
const relatedCourses = ref([])
const loading = ref(true)
const enrolling = ref(false)
const purchasing = ref(false)
const wishlistLoading = ref(false)
const actionError = ref('')

// SEO Meta
const { t } = useLocale()

useHead(() => ({
  title: course.value?.title || t('courses.view_course'),
  meta: [
    { name: 'description', content: course.value?.description || t('courses.seo_details') },
    { property: 'og:title', content: course.value?.title || t('courses.view_course') },
    { property: 'og:description', content: course.value?.description || t('courses.seo_details') },
    { property: 'og:type', content: 'website' },
    { property: 'og:image', content: course.value?.thumbnail || '' }
  ]
}))

// Methods
const getLanguageCode = () => contentLocale.value

const loadCourse = async () => {
  try {
    const api = useApi()
    const response = await api.get(`/courses/slug/${route.params.slug}`, {
      params: {
        include: 'instructor,subject,educationalStage,level,currency,lessons,reviews.user',
        locale: getLanguageCode()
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
    
    const response = await api.get('/courses/related', {
      params: {
        course_id: course.value.id,
        limit: 5,
        locale: contentLocale.value,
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
  actionError.value = ''
  try {
    const api = useApi()
    await api.post(`/courses/${course.value.id}/enroll`)
    await navigateTo(localePath('/student'))
  } catch (error: any) {
    actionError.value = error.response?.data?.message || t('courses.enroll_failed')
  } finally {
    enrolling.value = false
  }
}

const openFirstLesson = async () => {
  const first = (course.value?.lessons || []).find((lesson: any) => lesson.can_access)
  if (first) {
    await navigateTo(localePath(`/courses/${course.value.slug}/lessons/${first.id}`))
    return
  }
  await navigateTo(localePath('/student'))
}

const displayPrice = computed(() => {
  const price = Number(course.value?.price || 0)
  const sale = Number(course.value?.sale_price || 0)
  return sale > 0 && sale < price ? sale : price
})

const purchaseCourse = async () => {
  if (!course.value) return
  actionError.value = ''
  if (course.value.has_access) {
    actionError.value = t('courses.already_have_access')
    return
  }
  await navigateTo(localePath(`/courses/${route.params.slug}/checkout`))
}

const addToWishlist = async () => {
  if (!course.value) return
  
  wishlistLoading.value = true
  actionError.value = ''
  try {
    const api = useApi()
    await api.post(`/courses/${course.value.id}/wishlist`)
  } catch (error: any) {
    actionError.value = error.response?.data?.message || t('courses.wishlist_failed')
  } finally {
    wishlistLoading.value = false
  }
}

const formatPrice = (price: number) => {
  return `${Number(price || 0).toFixed(2)} EGP`
}

const formatDate = (date: string) => {
  const lang = getLanguageCode() === 'ar' ? 'ar-EG' : 'en-US'
  return new Date(date).toLocaleDateString(lang)
}

const getLessonUrl = (lessonId: number) => {
  const slug = (route.params.slug as string) || course.value?.slug
  return `/courses/${slug}/lessons/${lessonId}`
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
