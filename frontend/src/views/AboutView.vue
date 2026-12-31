<template>
  <div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="text-center mb-12">
        <h1 class="text-4xl font-bold text-gray-900 mb-4">{{ $t('pages.about.title') }}</h1>
        <p class="text-xl text-gray-600">{{ $t('pages.about.subtitle') }}</p>
      </div>

      <div class="bg-white rounded-lg shadow-sm p-8">
        <div class="prose prose-indigo max-w-none">
          <h2>{{ $t('pages.about.mission_title') }}</h2>
          <p class="text-gray-700 leading-relaxed">
            {{ $t('pages.about.mission_text', { name: brandName }) }}
          </p>

          <h2>{{ $t('pages.about.vision_title') }}</h2>
          <p class="text-gray-700 leading-relaxed">
            {{ $t('pages.about.vision_text') }}
          </p>

          <h2>{{ $t('pages.about.values_title') }}</h2>
          <p class="text-gray-700 leading-relaxed">
            {{ $t('pages.about.values_text') }}
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted } from 'vue'
import { useSiteBrand } from '@/composables/useSiteBrand'

const { brandName, load } = useSiteBrand()
onMounted(() => {
  void load()
})
</script>

<style scoped>
.prose h2 {
  @apply text-2xl font-semibold text-gray-900 mt-8 mb-4;
}

.prose h2:first-of-type {
  @apply mt-0;
}
</style>
