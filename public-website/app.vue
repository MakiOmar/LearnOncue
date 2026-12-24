<template>
  <div>
    <NuxtLayout>
      <NuxtPage />
    </NuxtLayout>
  </div>
</template>

<script setup lang="ts">
// Initialize auth on app start
const { init } = useAuth()

// Initialize app
onMounted(async () => {
  await init()
})

const { settings } = useSiteSettings()

// SEO Meta
useHead(() => ({
  titleTemplate: '%s - LearnOnCue',
  meta: [
    { name: 'viewport', content: 'width=device-width, initial-scale=1' },
    ...(settings.value.search_indexing_enabled === false
      ? [{ name: 'robots', content: 'noindex, nofollow' }]
      : [])
  ]
}))
</script>
