<template>
  <div class="min-h-screen bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="text-center mb-12">
        <h1 class="text-4xl font-bold text-gray-900 mb-4">{{ $t('faq.title') }}</h1>
        <p class="text-xl text-gray-600">{{ $t('faq.subtitle') }}</p>
      </div>
      
      <div class="bg-white rounded-lg shadow-sm p-8">
        <div class="space-y-6">
          <div class="border-b border-gray-200 pb-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">{{ $t('faq.question1') }}</h3>
            <p class="text-gray-700">{{ $t('faq.answer1') }}</p>
          </div>
          
          <div class="border-b border-gray-200 pb-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">{{ $t('faq.question2') }}</h3>
            <p class="text-gray-700">{{ $t('faq.answer2', { name: brandName }) }}</p>
          </div>
          
          <div class="border-b border-gray-200 pb-6 last:border-b-0">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">{{ $t('faq.question3') }}</h3>
            <p class="text-gray-700">{{ $t('faq.answer3') }}</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'default',
})

const { t } = useLocale()
const { brandName } = useSiteSettings()
useSeoMeta({ title: () => t('faq.title') })
</script>

