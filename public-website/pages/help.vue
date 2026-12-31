<template>
  <div class="min-h-screen bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="text-center mb-12">
        <h1 class="text-4xl font-bold text-gray-900 mb-4">{{ $t('help.title') }}</h1>
        <p class="text-xl text-gray-600">{{ $t('help.subtitle') }}</p>
      </div>
      
      <div class="bg-white rounded-lg shadow-sm p-8">
        <div class="space-y-6">
          <div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">{{ $t('help.getting_started') }}</h3>
            <p class="text-gray-700">{{ $t('help.getting_started_text', { name: brandName }) }}</p>
          </div>
          
          <div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">{{ $t('help.how_to_enroll') }}</h3>
            <p class="text-gray-700">{{ $t('help.how_to_enroll_text') }}</p>
          </div>
          
          <div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">{{ $t('help.support') }}</h3>
            <p class="text-gray-700">{{ $t('help.support_text') }}</p>
          </div>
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

