<template>
  <div class="text-center py-16">
    <p class="text-5xl font-bold text-primary-600">404</p>
    <h1 class="mt-4 text-2xl font-semibold text-secondary-900">{{ $t('errors.page_not_found') }}</h1>
    <p class="mt-2 text-secondary-600">{{ $t('errors.page_not_found_subtitle') }}</p>
    <router-link to="/admin/dashboard" class="btn-primary inline-flex items-center mt-8">
      {{ $t('navigation.dashboard') }}
    </router-link>
  </div>
</template>
