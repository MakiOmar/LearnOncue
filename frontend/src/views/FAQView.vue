<template>
  <div class="min-h-screen bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="text-center mb-12">
        <h1 class="text-4xl font-bold text-gray-900 mb-4">{{ $t('pages.faq.title') }}</h1>
        <p class="text-xl text-gray-600">{{ $t('pages.faq.subtitle') }}</p>
      </div>

      <div class="space-y-4">
        <div 
          v-for="(faq, index) in faqs" 
          :key="index"
          class="bg-white rounded-lg shadow-sm"
        >
          <button
            @click="toggleFAQ(index)"
            class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-gray-50 transition-colors"
          >
            <span class="font-semibold text-gray-900">{{ faq.question }}</span>
            <svg 
              :class="{ 'rotate-180': faq.open }"
              class="w-5 h-5 text-gray-500 transition-transform"
              fill="none" 
              stroke="currentColor" 
              viewBox="0 0 24 24"
            >
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
          </button>
          <div 
            v-show="faq.open"
            class="px-6 pb-4 text-gray-700"
          >
            {{ faq.answer }}
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useSiteBrand } from '@/composables/useSiteBrand'

const { t } = useI18n()
const { brandName, load } = useSiteBrand()
const openState = ref([false, false, false, false])

onMounted(() => {
  void load()
})

const faqs = computed(() => [
  {
    question: t('pages.faq.question_1'),
    answer: t('pages.faq.answer_1'),
    open: openState.value[0]
  },
  {
    question: t('pages.faq.question_2'),
    answer: t('pages.faq.answer_2'),
    open: openState.value[1]
  },
  {
    question: t('pages.faq.question_3'),
    answer: t('pages.faq.answer_3', { name: brandName.value }),
    open: openState.value[2]
  },
  {
    question: t('pages.faq.question_4'),
    answer: t('pages.faq.answer_4'),
    open: openState.value[3]
  }
])

const toggleFAQ = (index: number) => {
  openState.value[index] = !openState.value[index]
}
</script>

