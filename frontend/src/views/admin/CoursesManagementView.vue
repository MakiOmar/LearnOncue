<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
      <div>
        <h1 class="text-3xl font-bold text-secondary-900">{{ $t('courses.management') }}</h1>
        <p class="mt-2 text-secondary-600">{{ $t('courses.manage_courses_description') }}</p>
      </div>
      <div class="flex gap-3">
        <button
          v-if="!courseBasePath.startsWith('/teacher')"
          @click="generateDemoCourses"
          :disabled="generatingDemo"
          class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center"
        >
          <svg v-if="generatingDemo" class="animate-spin h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          <svg v-else class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
          </svg>
          {{ generatingDemo ? $t('courses.generating_demo') : $t('courses.generate_demo_courses') }}
        </button>
        <router-link
          :to="courseBasePath + '/create'"
          class="btn-primary inline-flex items-center"
        >
          <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
          </svg>
          {{ $t('courses.add_course') }}
        </router-link>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white p-6 rounded-lg shadow-sm border border-secondary-200">
      <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
        <div>
          <label class="block text-sm font-medium text-secondary-700 mb-2">
            {{ $t('courses.filter_by_teacher') }}
          </label>
          <select
            v-model="filters.instructor_id"
            @change="loadCourses"
            class="form-select"
          >
            <option value="">{{ $t('courses.all_teachers') }}</option>
            <option
              v-for="instructor in instructors"
              :key="instructor?.id"
              :value="instructor?.id"
            >
              {{ instructor?.name }}
            </option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-secondary-700 mb-2">
            {{ $t('courses.filter_by_stage') }}
          </label>
          <select
            v-model="filters.educational_stage_id"
            @change="loadCourses"
            class="form-select"
          >
            <option value="">{{ $t('courses.all_stages') }}</option>
            <option
              v-for="stage in educationalStages"
              :key="stage.id"
              :value="stage.id"
            >
              {{ getLocalizedEducationalStageName(stage) }}
            </option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-secondary-700 mb-2">
            {{ $t('courses.filter_by_subject') }}
          </label>
          <select
            v-model="filters.subject_id"
            @change="loadCourses"
            class="form-select"
          >
            <option value="">{{ $t('courses.all_subjects') }}</option>
            <option
              v-for="subject in subjects"
              :key="subject.id"
              :value="subject.id"
            >
              {{ getLocalizedSubjectName(subject) }}
            </option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-secondary-700 mb-2">
            {{ $t('courses.filter_by_status') }}
          </label>
          <select
            v-model="filters.status"
            @change="loadCourses"
            class="form-select"
          >
            <option value="">{{ $t('courses.all_statuses') }}</option>
            <option value="draft">{{ $t('courses.draft') }}</option>
            <option value="published">{{ $t('courses.published') }}</option>
            <option value="archived">{{ $t('courses.archived') }}</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-secondary-700 mb-2">
            {{ $t('courses.filter_by_pricing') }}
          </label>
          <select
            v-model="filters.pricing_type"
            @change="loadCourses"
            class="form-select"
          >
            <option value="">{{ $t('courses.all_pricing_types') }}</option>
            <option value="free">{{ $t('courses.free') }}</option>
            <option value="paid">{{ $t('courses.paid') }}</option>
            <option value="subscription">{{ $t('courses.subscription') }}</option>
          </select>
        </div>

        <div class="flex items-end">
          <button
            @click="clearFilters"
            class="btn-outline w-full"
          >
            {{ $t('common.clear_filters') }}
          </button>
        </div>
      </div>

      <!-- Search -->
      <div class="mt-4">
        <div class="relative">
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="$t('courses.search_courses_placeholder')"
            class="form-input pl-10"
            @input="debounceSearch"
          />
          <svg class="absolute left-3 top-3 h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
          </svg>
        </div>
      </div>
    </div>

    <!-- Bulk Actions -->
    <div v-if="selectedCourses.length > 0" class="bg-blue-50 p-4 rounded-lg border border-blue-200">
      <div class="flex items-center justify-between">
        <span class="text-sm text-blue-700">
          {{ $t('courses.selected_courses', { count: selectedCourses.length }) }}
        </span>
        <div class="flex gap-2">
          <select
            v-model="bulkAction"
            class="form-select text-sm"
          >
            <option value="">{{ $t('courses.select_bulk_action') }}</option>
            <option value="publish">{{ $t('courses.bulk_publish') }}</option>
            <option value="unpublish">{{ $t('courses.bulk_unpublish') }}</option>
            <option value="archive">{{ $t('courses.bulk_archive') }}</option>
            <option value="feature">{{ $t('courses.bulk_feature') }}</option>
            <option value="unfeature">{{ $t('courses.bulk_unfeature') }}</option>
            <option value="delete">{{ $t('courses.bulk_delete') }}</option>
          </select>
          <button
            @click="executeBulkAction"
            :disabled="!bulkAction"
            class="btn-primary text-sm"
          >
            {{ $t('common.execute') }}
          </button>
          <button
            @click="clearSelection"
            class="btn-outline text-sm"
          >
            {{ $t('common.clear_selection') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Courses Table -->
    <div class="bg-white rounded-lg shadow-sm border border-secondary-200 overflow-hidden">
      <div v-if="loading" class="p-8 text-center">
        <div class="inline-flex items-center">
          <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-primary-500" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          {{ $t('common.loading') }}
        </div>
      </div>

      <div v-else-if="courses.length === 0" class="p-8 text-center text-gray-500">
        <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
        </svg>
        <p>{{ $t('courses.no_courses_found') }}</p>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left">
                <input
                  type="checkbox"
                  :checked="allCoursesSelected"
                  @change="toggleAllCourses"
                  class="form-checkbox"
                />
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('courses.course') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('courses.instructor') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('courses.subject') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('courses.price') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('courses.status') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('courses.students') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('courses.created_at') }}
              </th>
              <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('common.actions') }}
              </th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="course in courses" :key="course?.id" class="hover:bg-gray-50">
              <td class="px-6 py-4 whitespace-nowrap">
                <input
                  type="checkbox"
                  :value="course?.id"
                  v-model="selectedCourses"
                  class="form-checkbox"
                />
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="flex items-center">
                  <div class="flex-shrink-0 h-10 w-10">
                    <img
                      v-if="course?.thumbnail"
                      :src="course?.thumbnail"
                      :alt="course?.title"
                      class="h-10 w-10 rounded-lg object-cover"
                    />
                    <div v-else class="h-10 w-10 rounded-lg bg-gray-200 flex items-center justify-center">
                      <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                      </svg>
                    </div>
                  </div>
                  <div class="ml-4">
                    <div class="text-sm font-medium text-gray-900">
                      {{ course?.title }}
                      <span v-if="course?.is_featured" class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800">
                        {{ $t('courses.featured') }}
                      </span>
                    </div>
                  </div>
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ course?.instructor?.name }}</div>
                <div class="text-sm text-gray-500">{{ course?.instructor?.email }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ course?.subject?.name }}</div>
                <div class="text-sm text-gray-500">{{ course?.educational_stage?.name }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">
                  <span v-if="course?.pricing_type === 'free'" class="text-green-600 font-medium">
                    {{ $t('courses.free') }}
                  </span>
                  <span v-else>
                    ${{ course?.price }}
                    <span v-if="course?.sale_price && course?.sale_price < course?.price" class="text-red-500 line-through ml-1">
                      ${{ course?.sale_price }}
                    </span>
                  </span>
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span
                  :class="getStatusClass(course?.status)"
                  class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                >
                  {{ $t(`courses.status_${course?.status}`) }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ course?.students_count || 0 }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ formatDate(course?.created_at) }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                <div class="flex items-center justify-end gap-2">
                  <button
                    @click="viewCourse(course)"
                    class="text-blue-600 hover:text-blue-900"
                    :title="$t('courses.view_course')"
                  >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                  </button>
                  <router-link
                    :to="`${courseBasePath}/${course.id}/edit`"
                    class="text-indigo-600 hover:text-indigo-900"
                    :title="$t('common.edit')"
                  >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                  </router-link>
                  <button
                    @click="deleteCourse(course)"
                    class="text-red-600 hover:text-red-900"
                    :title="$t('common.delete')"
                  >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="pagination && pagination.total > pagination.per_page" class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
        <div class="flex items-center justify-between">
          <div class="flex-1 flex justify-between sm:hidden">
            <button
              @click="loadCourses(pagination.current_page - 1)"
              :disabled="pagination.current_page <= 1"
              class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50"
            >
              {{ $t('common.previous') }}
            </button>
            <button
              @click="loadCourses(pagination.current_page + 1)"
              :disabled="pagination.current_page >= pagination.last_page"
              class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50"
            >
              {{ $t('common.next') }}
            </button>
          </div>
          <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
            <div>
              <p class="text-sm text-gray-700">
                {{ $t('common.showing_results', {
                  from: pagination.from,
                  to: pagination.to,
                  total: pagination.total
                }) }}
              </p>
            </div>
            <div>
              <nav class="relative z-0 inline-flex rounded-md shadow-sm gap-0">
                <button
                  @click="loadCourses(pagination.current_page - 1)"
                  :disabled="pagination.current_page <= 1"
                  class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50"
                >
                  <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                  </svg>
                </button>
                <button
                  v-for="page in getPageNumbers()"
                  :key="page"
                  @click="loadCourses(page)"
                  :class="[
                    page === pagination.current_page
                      ? 'z-10 bg-primary-50 border-primary-500 text-primary-600'
                      : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50',
                    'relative inline-flex items-center px-4 py-2 border text-sm font-medium'
                  ]"
                >
                  {{ page }}
                </button>
                <button
                  @click="loadCourses(pagination.current_page + 1)"
                  :disabled="pagination.current_page >= pagination.last_page"
                  class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50"
                >
                  <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                  </svg>
                </button>
              </nav>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Create/Edit Course Modal -->
    <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full z-50 flex items-center justify-center p-4">
      <div class="relative bg-white rounded-xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-y-auto">
        <!-- Modal Header -->
        <div class="sticky top-0 bg-white border-b border-gray-200 px-6 py-4 rounded-t-xl">
          <div class="flex items-center justify-between">
            <div>
              <h3 class="text-xl font-semibold text-gray-900">
                {{ isEditing ? $t('courses.edit_course') : $t('courses.create_course') }}
              </h3>
              <p class="text-sm text-gray-500 mt-1">
                {{ isEditing ? $t('courses.edit_course_description') : $t('courses.create_course_description') }}
              </p>
            </div>
            <button
              @click="closeModal"
              class="p-2 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-lg transition-colors"
            >
              <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
              </svg>
            </button>
          </div>
        </div>

        <!-- Modal Body -->
        <div class="p-6">
          <form @submit.prevent="saveCourse" class="space-y-8">
            <!-- Basic Information Section -->
            <div class="space-y-6">
              <div class="border-b border-gray-200 pb-4">
                <h4 class="text-lg font-medium text-gray-900 flex items-center">
                  <svg class="h-5 w-5 text-primary-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                  </svg>
                  {{ $t('courses.basic_information') }}
                </h4>
              </div>

              <!-- Title -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('courses.title') }} <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.title"
                  type="text"
                  required
                  @input="onTitleChange"
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                  :placeholder="$t('courses.title_placeholder')"
                />
              </div>

              <!-- Slug -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('courses.slug') }} <span class="text-red-500">*</span>
                  <button
                    v-if="slugAutoGenerated"
                    @click.prevent="toggleSlugEdit"
                    type="button"
                    class="ml-2 text-xs text-primary-600 hover:text-primary-700"
                  >
                    {{ isSlugEditable ? $t('courses.auto_generate') : $t('courses.edit_slug') }}
                  </button>
                </label>
                <div class="relative">
                  <input
                    v-model="form.slug"
                    type="text"
                    required
                    :readonly="!isSlugEditable"
                    @input="onSlugManualEdit"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                    :class="{ 'bg-gray-50': !isSlugEditable }"
                    :placeholder="$t('courses.slug_placeholder')"
                  />
                </div>
                <p class="mt-1 text-xs text-gray-500">
                  {{ $t('courses.slug_preview') }}: <span class="font-mono text-primary-600">{{ slugPreview }}</span>
                </p>
                <p class="mt-1 text-xs text-gray-400">
                  {{ $t('courses.slug_help') }}
                </p>
              </div>

              <!-- Description -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('courses.description') }}
                </label>
                <textarea
                  v-model="form.description"
                  rows="4"
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors resize-none"
                  :placeholder="$t('courses.description_placeholder')"
                ></textarea>
              </div>
            </div>

            <!-- Course Details Section -->
            <div class="space-y-6">
              <div class="border-b border-gray-200 pb-4">
                <h4 class="text-lg font-medium text-gray-900 flex items-center">
                  <svg class="h-5 w-5 text-primary-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                  </svg>
                  {{ $t('courses.course_details') }}
                </h4>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Instructor -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('courses.teacher') }} <span class="text-red-500">*</span>
                  </label>
                  <select
                    v-model="form.instructor_id"
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                  >
                    <option value="">{{ $t('courses.select_teacher') }}</option>
                    <option
                      v-for="instructor in instructors"
                      :key="instructor.id"
                      :value="instructor.id"
                    >
                      {{ instructor.name }}
                    </option>
                  </select>
                </div>

                <!-- School Type (First Selection) -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('courses.school_type') }} <span class="text-red-500">*</span>
                  </label>
                  <select
                    v-model="form.school_type_id"
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                  >
                    <option value="">{{ $t('courses.select_school_type') }}</option>
                    <option
                      v-for="schoolType in schoolTypes"
                      :key="schoolType.id"
                      :value="schoolType.id"
                    >
                      {{ getLocalizedSchoolTypeName(schoolType) }}
                    </option>
                  </select>
                </div>

                <!-- Educational Stage (Filtered by School Type) -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('courses.educational_stage') }} <span class="text-red-500">*</span>
                  </label>
                  <select
                    v-model="form.educational_stage_id"
                    required
                    :disabled="!form.school_type_id"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors disabled:bg-gray-100 disabled:cursor-not-allowed"
                    :class="{ 'opacity-50': !form.school_type_id }"
                  >
                    <option value="">
                      {{ form.school_type_id ? $t('courses.select_stage') : $t('courses.select_school_type_first') }}
                    </option>
                    <option
                      v-for="stage in educationalStages"
                      :key="stage.id"
                      :value="stage.id"
                    >
                      {{ getLocalizedEducationalStageName(stage) }}
                    </option>
                  </select>
                  <p v-if="!form.school_type_id" class="mt-1 text-xs text-gray-500">
                    {{ $t('courses.select_school_type_hint') }}
                  </p>
                </div>

                <!-- Level (Filtered by Educational Stage) -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('courses.level') }} <span class="text-red-500">*</span>
                  </label>
                  <select
                    v-model="form.level_id"
                    required
                    :disabled="!form.educational_stage_id"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors disabled:bg-gray-100 disabled:cursor-not-allowed"
                    :class="{ 'opacity-50': !form.educational_stage_id }"
                  >
                    <option value="">
                      {{ form.educational_stage_id ? $t('courses.select_level') : $t('courses.select_stage_first') }}
                    </option>
                    <option
                      v-for="level in levels"
                      :key="level.id"
                      :value="level.id"
                    >
                      {{ getLocalizedLevelName(level) }}
                    </option>
                  </select>
                  <p v-if="!form.educational_stage_id" class="mt-1 text-xs text-gray-500">
                    {{ $t('courses.select_stage_hint') }}
                  </p>
                </div>

                <!-- Educational Paths (Optional - Filtered by Level) -->
                <div v-if="form.level_id && educationalPaths.length > 0" class="col-span-2">
                  <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('courses.educational_paths') }} <span class="text-gray-400 text-xs">({{ $t('common.optional') }})</span>
                  </label>
                  <div class="space-y-2">
                    <label class="flex items-center p-3 border border-gray-300 rounded-lg hover:bg-gray-50 cursor-pointer transition-colors">
                      <input
                        type="checkbox"
                        :checked="form.educational_path_ids.length === 0"
                        @change="form.educational_path_ids = []"
                        class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                      />
                      <span class="ml-3 text-sm font-medium text-gray-900">
                        {{ $t('courses.all_paths') }}
                      </span>
                      <span class="ml-2 text-xs text-gray-500">
                        ({{ $t('courses.valid_for_all_paths') }})
                      </span>
                    </label>
                    <div class="pl-7 space-y-2 border-l-2 border-gray-200">
                      <p class="text-xs text-gray-500 mb-2 ml-3">{{ $t('courses.or_select_specific') }}:</p>
                      <label
                        v-for="path in educationalPaths"
                        :key="path.id"
                        class="flex items-center p-2 hover:bg-gray-50 rounded cursor-pointer"
                      >
                        <input
                          type="checkbox"
                          :value="path.id"
                          v-model="form.educational_path_ids"
                          class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                        />
                        <span class="ml-3 text-sm text-gray-700">
                          {{ getLocalizedEducationalPathName(path) }}
                        </span>
                      </label>
                    </div>
                  </div>
                  <p class="mt-2 text-xs text-gray-500">
                    {{ $t('courses.educational_paths_help') }}
                  </p>
                </div>

                <!-- Subject (Filtered by Level) -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('courses.subject') }} <span class="text-red-500">*</span>
                  </label>
                  <select
                    v-model="form.subject_id"
                    required
                    :disabled="!form.level_id"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors disabled:bg-gray-100 disabled:cursor-not-allowed"
                    :class="{ 'opacity-50': !form.level_id }"
                  >
                    <option value="">
                      {{ form.level_id ? $t('courses.select_subject') : $t('courses.select_level_first') }}
                    </option>
                    <option
                      v-for="subject in subjects"
                      :key="subject.id"
                      :value="subject.id"
                    >
                      {{ getLocalizedSubjectName(subject) }}
                    </option>
                  </select>
                  <p v-if="!form.level_id" class="mt-1 text-xs text-gray-500">
                    {{ $t('courses.select_level_hint') }}
                  </p>
                </div>

                <!-- Duration Hours -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('courses.duration_hours') }}
                  </label>
                  <input
                    v-model="form.duration_hours"
                    type="number"
                    min="0"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                    :placeholder="$t('courses.duration_placeholder')"
                  />
                </div>
              </div>
            </div>

            <!-- Pricing & Status Section -->
            <div class="space-y-6">
              <div class="border-b border-gray-200 pb-4">
                <h4 class="text-lg font-medium text-gray-900 flex items-center">
                  <svg class="h-5 w-5 text-primary-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                  </svg>
                  {{ $t('courses.pricing_status') }}
                </h4>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Pricing Type -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('courses.pricing_type') }} <span class="text-red-500">*</span>
                  </label>
                  <select
                    v-model="form.pricing_type"
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                    @change="onPricingTypeChange"
                  >
                    <option value="">{{ $t('courses.select_pricing_type') }}</option>
                    <option value="free">{{ $t('courses.free') }}</option>
                    <option value="paid">{{ $t('courses.paid') }}</option>
                    <option value="subscription">{{ $t('courses.subscription') }}</option>
                  </select>
                </div>

                <!-- Price -->
                <div v-if="form.pricing_type !== 'free'">
                  <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('courses.price') }} <span class="text-red-500">*</span>
                  </label>
                  <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                      <span class="text-gray-500 text-sm">$</span>
                    </div>
                    <input
                      v-model="form.price"
                      type="number"
                      step="0.01"
                      min="0"
                      required
                      class="w-full pl-8 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                      :placeholder="$t('courses.price_placeholder')"
                    />
                  </div>
                </div>

                <!-- Status -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('courses.status') }} <span class="text-red-500">*</span>
                  </label>
                  <select
                    v-model="form.status"
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                  >
                    <option value="draft">{{ $t('courses.draft') }}</option>
                    <option value="published">{{ $t('courses.published') }}</option>
                    <option value="archived">{{ $t('courses.archived') }}</option>
                  </select>
                </div>

                <!-- Featured Course -->
                <div class="flex items-center justify-center">
                  <label class="flex items-center p-4 border border-gray-300 rounded-lg hover:bg-gray-50 cursor-pointer transition-colors">
                    <input
                      v-model="form.is_featured"
                      type="checkbox"
                      class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                    />
                    <span class="ml-3 text-sm font-medium text-gray-700">
                      {{ $t('courses.featured_course') }}
                    </span>
                    <svg v-if="form.is_featured" class="h-5 w-5 text-yellow-500 ml-2" fill="currentColor" viewBox="0 0 20 20">
                      <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                    </svg>
                  </label>
                </div>
              </div>
            </div>

            <!-- Modal Footer -->
            <div class="flex justify-end gap-3 pt-6 border-t border-gray-200">
              <button
                type="button"
                @click="closeModal"
                class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors font-medium"
              >
                {{ $t('common.cancel') }}
              </button>
              <button
                type="submit"
                :disabled="saving"
                class="px-6 py-3 bg-primary-600 text-white rounded-lg hover:bg-primary-700 focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-colors font-medium flex items-center"
              >
                <svg v-if="saving" class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                {{ saving ? $t('common.saving') : (isEditing ? $t('common.update') : $t('common.create')) }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Cache Tester (for development/testing) -->
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useToast } from '@/composables/useToast'
import { optimizedApiService, parallelDataLoaders } from '@/services/optimizedApi'
import { getLocalizedEducationalStageName } from '@/utils/educationalStageUtils'
import { getLocalizedSchoolTypeName } from '@/utils/schoolTypeUtils'
import { getLocalizedLevelName } from '@/utils/levelUtils'
import { getLocalizedSubjectName } from '@/utils/subjectUtils'
import { getLocalizedEducationalPathName } from '@/utils/educationalPathUtils'

const { t } = useI18n()
const { showToast } = useToast()
const route = useRoute()
const courseBasePath = computed(() => route.path.startsWith('/teacher') ? '/teacher/courses' : '/admin/courses')

// Cache tester visibility

// Reactive data
const loading = ref(false)
const saving = ref(false)
const generatingDemo = ref(false)
const showModal = ref(false)
const isEditing = ref(false)
const courses = ref([])
const instructors = ref([])
const allEducationalStages = ref([])  // All stages loaded from API
const schoolTypes = ref([])
const allLevels = ref([])  // All levels loaded from API
const allSubjects = ref([])  // All subjects loaded from API
const allEducationalPaths = ref([])  // All paths loaded from API
const pagination = ref(null)
const searchQuery = ref('')
const selectedCourses = ref([])
const bulkAction = ref('')

// Slug management
const isSlugEditable = ref(false)
const slugAutoGenerated = ref(true)

// Template loop variables (explicitly defined for Vue 3)
const instructor = ref(null)
const course = ref(null)

// Filters
const filters = ref({
  instructor_id: '',
  educational_stage_id: '',
  subject_id: '',
  status: '',
  pricing_type: ''
})

// Form data
const form = ref({
  id: null,
  title: '',
  slug: '',
  description: '',
  instructor_id: '',
  educational_stage_id: '',
  school_type_id: '',
  level_id: '',
  subject_id: '',
  educational_path_ids: [],
  pricing_type: '',
  price: 0,
  status: 'draft',
  duration_hours: null,
  is_featured: false
})

// Computed properties for cascading selections
const educationalStages = computed(() => {
  if (!form.value.school_type_id) {
    return allEducationalStages.value
  }
  // Filter stages that have the selected school type in their schoolTypes relationship
  return allEducationalStages.value.filter(stage => 
    stage.school_types?.some((st: any) => st.id === Number(form.value.school_type_id))
  )
})

const levels = computed(() => {
  if (!form.value.educational_stage_id) {
    return []
  }
  return allLevels.value.filter(level => 
    level.educational_stage_id === Number(form.value.educational_stage_id)
  )
})

const subjects = computed(() => {
  if (!form.value.level_id) {
    return []
  }
  // Filter subjects that have the selected level
  return allSubjects.value.filter(subject => {
    if (!subject.levels || !Array.isArray(subject.levels)) {
      return false
    }
    return subject.levels.some(level => level.id === Number(form.value.level_id))
  })
})

const educationalPaths = computed(() => {
  if (!form.value.level_id) {
    return []
  }
  // Filter paths that have the selected level
  return allEducationalPaths.value.filter(path => {
    if (!path.levels || !Array.isArray(path.levels)) {
      return false
    }
    return path.levels.some(level => level.id === Number(form.value.level_id))
  })
})

const allCoursesSelected = computed(() => {
  return courses.value.length > 0 && selectedCourses.value.length === courses.value.length
})

const slugPreview = computed(() => {
  if (!form.value.slug) return t('courses.slug_not_set')
  return `${window.location.origin}/courses/${form.value.slug}`
})

// Methods
const generateSlug = (text: string): string => {
  return text
    .toLowerCase()
    .trim()
    .replace(/[^\w\s-]/g, '') // Remove special characters
    .replace(/\s+/g, '-') // Replace spaces with hyphens
    .replace(/-+/g, '-') // Replace multiple hyphens with single hyphen
    .replace(/^-+|-+$/g, '') // Remove leading/trailing hyphens
}

const onTitleChange = () => {
  if (!isSlugEditable.value && slugAutoGenerated.value) {
    form.value.slug = generateSlug(form.value.title)
  }
}

const onSlugManualEdit = () => {
  slugAutoGenerated.value = false
  form.value.slug = generateSlug(form.value.slug)
}

const toggleSlugEdit = () => {
  isSlugEditable.value = !isSlugEditable.value
  if (!isSlugEditable.value) {
    // Re-generate from title when switching back to auto mode
    slugAutoGenerated.value = true
    form.value.slug = generateSlug(form.value.title)
  }
}

// Methods
const loadCourses = async (page = 1) => {
  loading.value = true
  try {
    const params = {
      page,
      ...filters.value,
      search: searchQuery.value,
      mine: courseBasePath.value.startsWith('/teacher') ? 1 : undefined
    }
    
    const response = await optimizedApiService.courses.getAll(params)
    
    // The API response has nested data structure: response.data contains pagination info
    const paginatedData = response.data
    courses.value = paginatedData.data  // The actual courses array
    
    pagination.value = {
      current_page: paginatedData.current_page,
      last_page: paginatedData.last_page,
      per_page: paginatedData.per_page,
      total: paginatedData.total,
      from: paginatedData.from,
      to: paginatedData.to
    }
  } catch (error) {
    console.error('Error loading courses:', error)
    showToast(t('courses.load_error'), 'error')
  } finally {
    loading.value = false
  }
}

const loadInstructors = async () => {
  try {
    const response = await optimizedApiService.users.getInstructors()
    
    // Handle paginated response structure
    let data = []
    if (response?.data?.data) {
      data = response.data.data
    } else if (response?.data) {
      data = response.data
    } else if (Array.isArray(response)) {
      data = response
    }
    
    // Remove duplicates and null values
    instructors.value = Array.isArray(data) 
      ? data.filter((instructor, index, self) => 
          instructor && 
          instructor.id && 
          instructor.name &&
          index === self.findIndex(i => i.id === instructor.id)
        )
      : []
  } catch (error) {
    console.error('Failed to load instructors:', error)
    instructors.value = []
  }
}

const loadEducationalStages = async () => {
  try {
    const response = await optimizedApiService.educational.getEducationalStages()
    
    let data = []
    if (Array.isArray(response)) {
      data = response
    } else if (response.data && Array.isArray(response.data)) {
      data = response.data
    } else if (response.data && response.data.data && Array.isArray(response.data.data)) {
      data = response.data.data
    }
    
    // Remove duplicates by id and name
    allEducationalStages.value = Array.isArray(data) 
      ? data.filter((stage, index, self) => 
          stage && 
          stage.id && 
          stage.name &&
          index === self.findIndex(s => s.id === stage.id && s.name === stage.name)
        )
      : []
  } catch (error) {
    console.error('Failed to load educational stages:', error)
    allEducationalStages.value = []
  }
}

const loadSchoolTypes = async () => {
  try {
    const response = await optimizedApiService.educational.getSchoolTypes()
    
    let data = []
    if (Array.isArray(response)) {
      data = response
    } else if (response.data && response.data.data && response.data.data.data) {
      data = response.data.data.data
    } else if (response.data && response.data.data) {
      data = response.data.data
    } else if (response.data && Array.isArray(response.data)) {
      data = response.data
    }
    
    schoolTypes.value = Array.isArray(data) 
      ? data.filter((type, index, self) => 
          type && 
          type.id && 
          type.name &&
          index === self.findIndex(t => t.id === type.id && t.name === type.name)
        )
      : []
  } catch (error) {
    console.error('Failed to load school types:', error)
    schoolTypes.value = []
  }
}

const loadLevels = async () => {
  try {
    const response = await optimizedApiService.educational.getLevels()
    
    let data = []
    if (Array.isArray(response)) {
      data = response
    } else if (response.data && response.data.data && response.data.data.data) {
      data = response.data.data.data
    } else if (response.data && response.data.data) {
      data = response.data.data
    } else if (response.data && Array.isArray(response.data)) {
      data = response.data
    }
    
    allLevels.value = Array.isArray(data) 
      ? data.filter((level, index, self) => 
          level && 
          level.id && 
          level.name &&
          index === self.findIndex(l => l.id === level.id && l.name === level.name)
        )
      : []
  } catch (error) {
    console.error('Failed to load levels:', error)
    allLevels.value = []
  }
}

const loadSubjects = async () => {
  try {
    const response = await optimizedApiService.educational.getSubjects()
    
    let data = []
    if (Array.isArray(response)) {
      data = response
    } else if (response.data && Array.isArray(response.data)) {
      data = response.data
    } else if (response.data && response.data.data && Array.isArray(response.data.data)) {
      data = response.data.data
    }
    
    // Remove duplicates by id and name
    allSubjects.value = Array.isArray(data) 
      ? data.filter((subject, index, self) => 
          subject && 
          subject.id && 
          subject.name &&
          index === self.findIndex(s => s.id === subject.id && s.name === subject.name)
        )
      : []
  } catch (error) {
    console.error('Failed to load subjects:', error)
    allSubjects.value = []
  }
}

const loadEducationalPaths = async () => {
  try {
    const response = await optimizedApiService.educational.getEducationalPaths()
    
    let data = []
    if (Array.isArray(response)) {
      data = response
    } else if (response.data && Array.isArray(response.data)) {
      data = response.data
    } else if (response.data && response.data.data && Array.isArray(response.data.data)) {
      data = response.data.data
    }

    allEducationalPaths.value = Array.isArray(data) 
      ? data.filter((path, index, self) => 
          path && 
          path.id && 
          path.name &&
          index === self.findIndex(p => p.id === path.id && p.name === path.name)
        )
      : []
  } catch (error) {
    console.error('Failed to load educational paths:', error)
    allEducationalPaths.value = []
  }
}

const openCreateModal = () => {
  isEditing.value = false
  isSlugEditable.value = false
  slugAutoGenerated.value = true
  form.value = {
    id: null,
    title: '',
    slug: '',
    description: '',
    instructor_id: '',
    educational_stage_id: '',
    school_type_id: '',
    level_id: '',
    subject_id: '',
    educational_path_ids: [],
    pricing_type: '',
    price: 0,
    status: 'draft',
    duration_hours: null,
    is_featured: false
  }
  showModal.value = true
}

const editCourse = (course: any) => {
  isEditing.value = true
  isSlugEditable.value = false
  slugAutoGenerated.value = false // Don't auto-generate for existing courses
  form.value = {
    id: course?.id,
    title: course?.title,
    slug: course?.slug || '',
    description: course?.description || '',
    instructor_id: course?.instructor_id,
    educational_stage_id: course?.educational_stage_id,
    school_type_id: course?.school_type_id,
    level_id: course?.level_id,
    subject_id: course?.subject_id,
    educational_path_ids: course?.educational_paths?.map((p: any) => p.id) || [],
    pricing_type: course?.pricing_type,
    price: course?.price || 0,
    status: course?.status,
    duration_hours: course?.duration_hours,
    is_featured: course?.is_featured || false
  }
  showModal.value = true
}

const saveCourse = async () => {
  saving.value = true
  try {
    if (isEditing.value) {
      await optimizedApiService.courses.update(form.value.id, form.value)
      showToast(t('courses.update_success'), 'success')
    } else {
      await optimizedApiService.courses.create(form.value)
      showToast(t('courses.create_success'), 'success')
    }
    
    closeModal()
    loadCourses()
  } catch (error) {
    showToast(t('courses.save_error'), 'error')
  } finally {
    saving.value = false
  }
}

const deleteCourse = async (course: any) => {
  if (!confirm(t('courses.delete_confirm', { title: course?.title }))) {
    return
  }

  try {
    await optimizedApiService.courses.delete(course?.id)
    showToast(t('courses.delete_success'), 'success')
    loadCourses()
  } catch (error) {
    showToast(t('courses.delete_error'), 'error')
  }
}

const generateDemoCourses = async () => {
  const result = await Swal.fire({
    title: t('courses.generate_demo_courses'),
    text: t('courses.generate_demo_courses_confirm'),
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: t('common.yes'),
    cancelButtonText: t('common.no'),
    customClass: {
      confirmButton: 'swal2-confirm-custom',
      cancelButton: 'swal2-cancel-custom'
    },
    buttonsStyling: false
  })

  if (!result.isConfirmed) return

  generatingDemo.value = true

  // Get first teacher for demo courses
  const firstTeacher = instructors.value[0]
  const firstStage = allEducationalStages.value[0]
  const firstSubject = allSubjects.value[0]

  if (!firstTeacher || !firstStage || !firstSubject) {
    showToast(t('courses.demo_courses_error') + ': Missing required data', 'error')
    generatingDemo.value = false
    return
  }

  const demoCourses = [
    {
      title: 'أساسيات البرمجة بلغة Python',
      title_ar: 'أساسيات البرمجة بلغة Python',
      title_en: 'Python Programming Fundamentals',
      description: 'دورة شاملة لتعلم أساسيات البرمجة باستخدام لغة Python من الصفر حتى الاحتراف',
      description_ar: 'دورة شاملة لتعلم أساسيات البرمجة باستخدام لغة Python من الصفر حتى الاحتراف',
      description_en: 'Comprehensive course to learn Python programming from scratch to proficiency',
      prerequisites: 'معرفة أساسية باستخدام الحاسوب، لا يشترط خبرة برمجية سابقة',
      learning_objectives: 'فهم أساسيات البرمجة، إتقان بناء الجمل في Python، القدرة على كتابة برامج بسيطة',
      instructor_id: firstTeacher.id,
      educational_stage_id: firstStage.id,
      subject_id: firstSubject.id,
      price: 99.99,
      pricing_type: 'paid',
      duration_hours: 20,
      status: 'published',
      is_featured: true
    },
    {
      title: 'تطوير تطبيقات الويب الحديثة',
      title_ar: 'تطوير تطبيقات الويب الحديثة',
      title_en: 'Modern Web Development',
      description: 'تعلم بناء تطبيقات ويب تفاعلية باستخدام HTML, CSS, JavaScript, و Vue.js',
      description_ar: 'تعلم بناء تطبيقات ويب تفاعلية باستخدام HTML, CSS, JavaScript, و Vue.js',
      description_en: 'Learn to build interactive web applications using HTML, CSS, JavaScript, and Vue.js',
      prerequisites: 'معرفة أساسية بـ HTML و CSS',
      learning_objectives: 'إنشاء صفحات ويب متجاوبة، استخدام JavaScript بكفاءة، بناء تطبيقات Vue.js',
      instructor_id: firstTeacher.id,
      educational_stage_id: firstStage.id,
      subject_id: firstSubject.id,
      price: 149.99,
      pricing_type: 'paid',
      duration_hours: 30,
      status: 'published',
      is_featured: true
    },
    {
      title: 'تصميم قواعد البيانات المتقدم',
      title_ar: 'تصميم قواعد البيانات المتقدم',
      title_en: 'Advanced Database Design',
      description: 'دورة متقدمة في تصميم وإدارة قواعد البيانات باستخدام MySQL و PostgreSQL',
      description_ar: 'دورة متقدمة في تصميم وإدارة قواعد البيانات باستخدام MySQL و PostgreSQL',
      description_en: 'Advanced course in database design and management using MySQL and PostgreSQL',
      prerequisites: 'معرفة أساسية بـ SQL',
      learning_objectives: 'تصميم قواعد بيانات فعالة، تحسين الأداء، إدارة البيانات الضخمة',
      instructor_id: firstTeacher.id,
      educational_stage_id: firstStage.id,
      subject_id: firstSubject.id,
      price: 0,
      pricing_type: 'free',
      duration_hours: 15,
      status: 'published',
      is_featured: false
    },
    {
      title: 'أمن المعلومات والحماية السيبرانية',
      title_ar: 'أمن المعلومات والحماية السيبرانية',
      title_en: 'Information Security & Cybersecurity',
      description: 'تعلم أساسيات أمن المعلومات وحماية الأنظمة من الهجمات السيبرانية',
      description_ar: 'تعلم أساسيات أمن المعلومات وحماية الأنظمة من الهجمات السيبرانية',
      description_en: 'Learn information security fundamentals and protect systems from cyber attacks',
      prerequisites: 'معرفة أساسية بالشبكات وأنظمة التشغيل',
      learning_objectives: 'فهم التهديدات الأمنية، تطبيق معايير الحماية، اكتشاف الثغرات',
      instructor_id: firstTeacher.id,
      educational_stage_id: firstStage.id,
      subject_id: firstSubject.id,
      price: 199.99,
      pricing_type: 'paid',
      duration_hours: 25,
      status: 'draft',
      is_featured: false
    }
  ]

  try {
    let successCount = 0
    for (const courseData of demoCourses) {
      try {
        await api.post('/courses', courseData)
        successCount++
      } catch (error) {
        console.error('Failed to create demo course:', courseData.title, error)
      }
    }

    if (successCount > 0) {
      await Swal.fire({
        icon: 'success',
        title: t('common.success'),
        text: t('courses.demo_courses_success', { count: successCount }),
        customClass: {
          confirmButton: 'swal2-confirm-custom'
        },
        buttonsStyling: false
      })
      loadCourses()
    } else {
      showToast(t('courses.demo_courses_error'), 'error')
    }
  } catch (error) {
    showToast(t('courses.demo_courses_error'), 'error')
  } finally {
    generatingDemo.value = false
  }
}

const viewCourse = (course: any) => {
  // Navigate to course details view
  // TODO: Implement course details view
}

const closeModal = () => {
  showModal.value = false
  isEditing.value = false
}

const clearFilters = () => {
  filters.value = {
    instructor_id: '',
    educational_stage_id: '',
    subject_id: '',
    status: '',
    pricing_type: ''
  }
  loadCourses()
}

const toggleAllCourses = () => {
  if (allCoursesSelected.value) {
    selectedCourses.value = []
  } else {
    selectedCourses.value = courses.value.map(course => course?.id)
  }
}

const executeBulkAction = async () => {
  if (!bulkAction.value || selectedCourses.value.length === 0) {
    return
  }

  try {
    // TODO: Implement bulk operations API
    showToast(t('courses.bulk_action_success'), 'success')
    clearSelection()
    loadCourses()
  } catch (error) {
    showToast(t('courses.bulk_action_error'), 'error')
  }
}

const clearSelection = () => {
  selectedCourses.value = []
  bulkAction.value = ''
}

const onPricingTypeChange = () => {
  if (form.value.pricing_type === 'free') {
    form.value.price = 0
  }
}

const getStatusClass = (status: string) => {
  const classes = {
    draft: 'bg-gray-100 text-gray-800',
    published: 'bg-green-100 text-green-800',
    archived: 'bg-red-100 text-red-800'
  }
  return classes[status] || 'bg-gray-100 text-gray-800'
}

const formatDate = (date: string) => {
  return new Date(date).toLocaleDateString()
}

const getPageNumbers = () => {
  if (!pagination.value) return []
  
  const current = pagination.value.current_page
  const last = pagination.value.last_page
  const delta = 2
  const range = []
  const rangeWithDots = []

  for (let i = Math.max(2, current - delta); i <= Math.min(last - 1, current + delta); i++) {
    range.push(i)
  }

  if (current - delta > 2) {
    rangeWithDots.push(1, '...')
  } else {
    rangeWithDots.push(1)
  }

  rangeWithDots.push(...range)

  if (current + delta < last - 1) {
    rangeWithDots.push('...', last)
  } else if (last > 1) {
    rangeWithDots.push(last)
  }

  return rangeWithDots
}

const debounceSearch = (() => {
  let timeout: NodeJS.Timeout
  return () => {
    clearTimeout(timeout)
    timeout = setTimeout(() => {
      loadCourses()
    }, 500)
  }
})()

// Watchers for cascading selections
watch(() => form.value.school_type_id, (newVal, oldVal) => {
  if (newVal !== oldVal && !isEditing.value) {
    // Clear dependent selections when school type changes
    form.value.educational_stage_id = ''
    form.value.level_id = ''
    form.value.subject_id = ''
  }
})

watch(() => form.value.educational_stage_id, (newVal, oldVal) => {
  if (newVal !== oldVal && !isEditing.value) {
    // Clear dependent selections when educational stage changes
    form.value.level_id = ''
    form.value.subject_id = ''
  }
})

watch(() => form.value.level_id, (newVal, oldVal) => {
  if (newVal !== oldVal && !isEditing.value) {
    // Clear subject and educational paths when level changes
    form.value.subject_id = ''
    form.value.educational_path_ids = []
  }
})

// Optimized parallel data loading
const loadAllFilterData = async () => {
  try {
    const data = await parallelDataLoaders.loadAdminFilters()
    
    // Process instructors
    if (data.instructors?.data?.data) {
      instructors.value = data.instructors.data.data.filter((instructor: any, index: number, self: any[]) => 
        instructor && 
        instructor.id && 
        instructor.name &&
        index === self.findIndex(i => i.id === instructor.id)
      )
    } else if (data.instructors?.data) {
      instructors.value = data.instructors.data
    } else {
      instructors.value = data.instructors || []
    }
    
    // Process other data
    allEducationalStages.value = data.stages?.data || data.stages || []
    schoolTypes.value = data.schoolTypes?.data || data.schoolTypes || []
    allLevels.value = data.levels?.data || data.levels || []
    allSubjects.value = data.subjects?.data || data.subjects || []
    allEducationalPaths.value = data.paths?.data || data.paths || []
    
  } catch (error) {
    console.error('Error loading filter data:', error)
    // Fallback to individual loading
    await Promise.all([
      loadInstructors(),
      loadEducationalStages(),
      loadSchoolTypes(),
      loadLevels(),
      loadSubjects(),
      loadEducationalPaths()
    ])
  }
}

// Lifecycle
onMounted(async () => {
  // Load main content immediately
  loadCourses()
  
  // Load filter data in parallel (cached)
  await loadAllFilterData()
})
</script>
