<template>
  <div>
    <HomeLegacyFallback v-if="!hasRenderableSections" :stats="stats" />
    <template v-else>
      <HomepageSectionRenderer v-for="section in sections" :key="section.key" :section="section" />
    </template>
  </div>
</template>

<script setup lang="ts">
const { settings, brandName, heroSubtitle, load: loadSettings } = useSiteSettings()
const { locale } = useContentLocale()
const { t } = useLocale()
const { sections, stats, hasRenderableSections, fetchHome } = usePublicHomepage()

await loadSettings()
await useAsyncData(() => `public-home-${locale.value}`, () => fetchHome(), { watch: [locale] })

const localizedBrandName = computed(() => settings.value.site_name || brandName.value || 'LearnOnCue')

useHead({
  title: () => `${localizedBrandName.value} - ${t('home.platform_tagline')}`,
  meta: [{ name: 'description', content: heroSubtitle.value }],
})
</script>