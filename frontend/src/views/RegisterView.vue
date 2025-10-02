<template>
  <div class="min-h-screen bg-gradient-to-br from-primary-50 to-secondary-50 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <!-- Language Switcher -->
    <div class="absolute top-4 right-4" :class="{ 'left-4 right-auto': isRTL }">
      <LanguageSwitcher />
    </div>

    <div class="max-w-md w-full space-y-8">
      <div class="text-center">
        <h2 class="text-3xl font-bold text-secondary-900">{{ $t('auth.register') }}</h2>
        <p class="mt-2 text-sm text-secondary-600">{{ $t('messages.coming_soon') }}</p>
      </div>
      <router-link to="/login" class="btn-primary w-full flex justify-center">
        {{ $t('common.back') }} {{ $t('auth.login') }}
      </router-link>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useLanguage } from '@/composables/useLanguage'
import LanguageSwitcher from '@/components/LanguageSwitcher.vue'

const { t } = useI18n()
const { isRTL } = useLanguage()
</script> 