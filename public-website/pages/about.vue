<template>
  <div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="text-center mb-12">
        <h1 class="text-4xl font-bold text-gray-900 mb-4">{{ $t('about.title') }}</h1>
        <p class="text-xl text-gray-600">{{ $t('about.subtitle') }}</p>
      </div>
      
      <div class="bg-white rounded-lg shadow-sm p-8 mb-8">
        <div class="prose prose-indigo max-w-none">
          <h2>{{ $t('about.mission_title') }}</h2>
          <p class="text-gray-700 leading-relaxed">
            {{ $t('about.mission_text', { name: brandName }) }}
          </p>
          
          <h2>{{ $t('about.vision_title') }}</h2>
          <p class="text-gray-700 leading-relaxed">
            {{ $t('about.vision_text') }}
          </p>
          
          <h2>{{ $t('about.values_title') }}</h2>
          <p class="text-gray-700 leading-relaxed">
            {{ $t('about.values_text') }}
          </p>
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
useSeoMeta({ title: () => t('about.title') })
</script>

