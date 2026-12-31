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

const { settings, brandName } = useSiteSettings()

const pageTitle = (chunk?: string) => {
  const name = brandName.value
  const page = String(chunk || '').trim()
  if (!name) return page
  if (!page || page === name) return name
  if (page.startsWith(`${name} - `) || page.endsWith(` - ${name}`)) return page
  return `${page} - ${name}`
}

// SEO Meta
useHead(() => ({
  titleTemplate: pageTitle,
  meta: [
    { name: 'viewport', content: 'width=device-width, initial-scale=1' },
    ...(settings.value.search_indexing_enabled === false
      ? [{ name: 'robots', content: 'noindex, nofollow' }]
      : [])
  ]
}))
</script>
