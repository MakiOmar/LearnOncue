<template>
  <div class="space-y-6">
    <div class="flex justify-between items-center">
      <h3 class="text-lg font-medium text-gray-900">{{ $t('courses.faqs') }}</h3>
      <button
        @click="addFAQ"
        class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 flex items-center"
      >
        <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
        </svg>
        {{ $t('courses.add_faq') }}
      </button>
    </div>

    <div v-if="faqs.length === 0" class="text-center py-12 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
      <p class="text-gray-500">{{ $t('courses.no_faqs_yet') }}</p>
      <button
        @click="addFAQ"
        class="mt-4 text-primary-600 hover:text-primary-700 text-sm font-medium"
      >
        {{ $t('courses.add_first_faq') }}
      </button>
    </div>

    <div v-else class="space-y-4">
      <div
        v-for="(faq, index) in faqs"
        :key="index"
        class="bg-white border border-gray-200 rounded-lg p-4"
      >
        <div class="space-y-3">
          <input
            v-model="faq.question"
            type="text"
            :placeholder="$t('courses.faq_question')"
            class="w-full px-4 py-2 border border-gray-300 rounded-lg font-medium"
          />
          <textarea
            v-model="faq.answer"
            rows="3"
            :placeholder="$t('courses.faq_answer')"
            class="w-full px-4 py-2 border border-gray-300 rounded-lg"
          ></textarea>
          <div class="flex justify-end">
            <button
              @click="removeFAQ(index)"
              type="button"
              class="text-red-600 hover:text-red-800 text-sm"
            >
              {{ $t('common.remove') }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'

const props = defineProps<{
  courseId: string | number
}>()

const { t } = useI18n()
const faqs = ref<Array<{question: string, answer: string}>>([])

const addFAQ = () => {
  faqs.value.push({ question: '', answer: '' })
}

const removeFAQ = (index: number) => {
  faqs.value.splice(index, 1)
}
</script>

