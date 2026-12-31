<template>
  <div class="min-h-screen bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="text-center mb-12">
        <h1 class="text-4xl font-bold text-gray-900 mb-4">{{ $t('privacy.title') }}</h1>
        <p class="text-xl text-gray-600">{{ $t('privacy.subtitle') }}</p>
      </div>
      
      <div class="bg-white rounded-lg shadow-sm p-8">
        <div class="prose prose-indigo max-w-none">
          <p class="text-gray-700 leading-relaxed">
            {{ $t('privacy.content', { name: brandName }) }}
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'default'
})

const { brandName } = useSiteSettings()
</script>

