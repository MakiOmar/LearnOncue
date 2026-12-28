<template>
  <div class="min-h-screen bg-slate-50 flex flex-col">
    <header class="bg-white border-b border-slate-100">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center">
        <NuxtLink :to="localePath('/')" class="font-extrabold text-lg text-primary-900">
          {{ brandName }}
        </NuxtLink>
      </div>
    </header>
    <main class="flex-1 flex items-center justify-center px-4 py-16">
      <div class="text-center max-w-md">
        <p class="text-6xl font-extrabold text-slate-300 mb-4">{{ statusCode }}</p>
        <h1 class="text-2xl font-bold text-slate-900 mb-2">
          {{ $t('errors.page_not_found_title') }}
        </h1>
        <p class="text-slate-600 mb-8">
          {{ $t('errors.page_not_found_message') }}
        </p>
        <NuxtLink :to="localePath('/')" class="btn-primary inline-block">
          {{ $t('errors.go_home') }}
        </NuxtLink>
      </div>
    </main>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{
  error: { statusCode?: number; statusMessage?: string }
}>()

const statusCode = computed(() => props.error?.statusCode ?? 500)
const { brandName } = useSiteSettings()
const { localePath } = useLocalizedRoute()

useHead({
  title: () => `${statusCode.value} - ${brandName.value}`,
})
</script>