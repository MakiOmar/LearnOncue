<template>
  <div class="min-h-screen bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="text-center mb-12">
        <h1 class="text-4xl font-bold text-gray-900 mb-4">{{ $t('pages.privacy.title') }}</h1>
        <p class="text-sm text-gray-500">{{ $t('pages.privacy.last_updated') }}</p>
      </div>

      <div class="bg-white rounded-lg shadow-sm p-8 prose prose-indigo max-w-none">
        <h2>{{ $t('pages.privacy.section_1_title') }}</h2>
        <p>{{ $t('pages.privacy.section_1_content') }}</p>

        <h2>{{ $t('pages.privacy.section_2_title') }}</h2>
        <p>{{ $t('pages.privacy.section_2_content') }}</p>

        <h2>{{ $t('pages.privacy.section_3_title') }}</h2>
        <p>{{ $t('pages.privacy.section_3_content') }}</p>

        <h2>{{ $t('pages.privacy.section_4_title') }}</h2>
        <p>{{ $t('pages.privacy.section_4_content') }}</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
// Privacy Policy page
</script>

