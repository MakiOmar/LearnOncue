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

// SEO Meta
useHead({
  titleTemplate: '%s - LearnOnCue',
  meta: [
    { name: 'viewport', content: 'width=device-width, initial-scale=1' }
  ]
})
</script>
