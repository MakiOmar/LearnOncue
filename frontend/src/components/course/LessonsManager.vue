<template>
  <div class="space-y-6">
    <div class="flex justify-between items-center">
      <h3 class="text-lg font-medium text-gray-900">{{ $t('courses.lessons') }}</h3>
      <button
        @click="showCreateModal = true"
        class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 flex items-center"
      >
        <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
        </svg>
        {{ $t('courses.add_lesson') }}
      </button>
    </div>

    <!-- Lessons List -->
    <div v-if="lessons.length === 0" class="text-center py-12 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
      <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
      </svg>
      <p class="mt-2 text-sm text-gray-500">{{ $t('courses.no_lessons_yet') }}</p>
      <button
        @click="showCreateModal = true"
        class="mt-4 text-primary-600 hover:text-primary-700 text-sm font-medium"
      >
        {{ $t('courses.add_first_lesson') }}
      </button>
    </div>

    <div v-else class="space-y-3">
      <div
        v-for="(lesson, index) in lessons"
        :key="lesson.id"
        class="bg-white border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow"
      >
        <div class="flex items-center justify-between">
          <div class="flex items-center space-x-4 flex-1">
            <div class="text-gray-400 font-medium">{{ index + 1 }}</div>
            <div class="flex-1">
              <h4 class="font-medium text-gray-900">{{ lesson.title }}</h4>
              <p class="text-sm text-gray-500 mt-1">{{ lesson.duration }} {{ $t('courses.minutes') }}</p>
            </div>
          </div>
          <div class="flex space-x-2">
            <button
              @click="editLesson(lesson)"
              class="text-blue-600 hover:text-blue-800 p-2"
            >
              <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
            </button>
            <button
              @click="deleteLesson(lesson.id)"
              class="text-red-600 hover:text-red-800 p-2"
            >
              <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
              </svg>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Create/Edit Modal - Placeholder for now -->
    <div v-if="showCreateModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 max-w-2xl w-full mx-4">
        <h3 class="text-lg font-semibold mb-4">{{ $t('courses.add_lesson') }}</h3>
        <p class="text-gray-600">{{ $t('courses.lesson_form_coming_soon') }}</p>
        <button
          @click="showCreateModal = false"
          class="mt-4 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300"
        >
          {{ $t('common.close') }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'

const props = defineProps<{
  courseId: string | number
}>()

const { t } = useI18n()
const lessons = ref([])
const showCreateModal = ref(false)

const editLesson = (lesson: any) => {
  console.log('Edit lesson:', lesson)
}

const deleteLesson = (id: number) => {
  console.log('Delete lesson:', id)
}

onMounted(() => {
  // TODO: Load lessons from API
})
</script>

