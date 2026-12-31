<template>
  <div class="min-h-screen bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="text-center mb-12">
        <h1 class="text-4xl font-bold text-gray-900 mb-4">{{ $t('pages.help.title') }}</h1>
        <p class="text-xl text-gray-600">{{ $t('pages.help.subtitle') }}</p>
      </div>

      <div class="bg-white rounded-lg shadow-sm p-8">
        <div class="space-y-8">
          <div>
            <h3 class="text-xl font-semibold text-gray-900 mb-3">{{ $t('pages.help.getting_started') }}</h3>
            <p class="text-gray-700 leading-relaxed">
              {{ $t('pages.help.getting_started_text', { name: brandName }) }}
            </p>
          </div>

          <div>
            <h3 class="text-xl font-semibold text-gray-900 mb-3">{{ $t('pages.help.account_help') }}</h3>
            <p class="text-gray-700 leading-relaxed">
              {{ $t('pages.help.account_help_text') }}
            </p>
          </div>

          <div>
            <h3 class="text-xl font-semibold text-gray-900 mb-3">{{ $t('pages.help.course_help') }}</h3>
            <p class="text-gray-700 leading-relaxed">
              {{ $t('pages.help.course_help_text') }}
            </p>
          </div>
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

