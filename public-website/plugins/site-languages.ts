export default defineNuxtPlugin(async () => {
  const { loadLanguages } = useActiveSiteLanguages()
  await loadLanguages()
})