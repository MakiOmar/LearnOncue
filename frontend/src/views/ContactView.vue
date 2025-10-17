<template>
  <div class="min-h-screen bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="text-center mb-12">
        <h1 class="text-4xl font-bold text-gray-900 mb-4">{{ $t('pages.contact.title') }}</h1>
        <p class="text-xl text-gray-600">{{ $t('pages.contact.subtitle') }}</p>
      </div>

      <div class="bg-white rounded-lg shadow-sm p-8">
        <div class="space-y-6">
          <div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">{{ $t('pages.contact.email') }}</h3>
            <p class="text-gray-600">contact@learnoncue.com</p>
          </div>

          <div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">{{ $t('pages.contact.phone') }}</h3>
            <p class="text-gray-600">+1 (555) 123-4567</p>
          </div>

          <div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">{{ $t('pages.contact.address') }}</h3>
            <p class="text-gray-600">123 Education Street, Learning City, LC 12345</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
// Contact page
</script>

