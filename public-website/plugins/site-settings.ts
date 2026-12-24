export default defineNuxtPlugin(async () => {
  const site = useSiteSettings()
  await site.load()
  if (import.meta.client) {
    await site.load(true)
  }
})
