<template>
  <div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="text-center mb-12">
        <h1 class="text-4xl font-bold text-gray-900 mb-4">{{ $t('teachers.title') }}</h1>
        <p class="text-xl text-gray-600">{{ $t('teachers.subtitle') }}</p>
      </div>
      
      <div class="bg-white rounded-lg shadow-sm p-8">
        <p class="text-gray-700 leading-relaxed mb-6">
          {{ $t('teachers.description') }}
        </p>
        
        <div class="text-center">
          <NuxtLink
            to="/register"
            class="inline-flex items-center px-6 py-3 bg-indigo-600 text-white font-medium rounded-md hover:bg-indigo-700 transition-colors"
          >
            {{ $t('teachers.get_started') }}
          </NuxtLink>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'default'
})
</script>

