<template>
  <div :class="hasRenderableSections ? 'home-page bg-white text-navy antialiased' : ''">
    <HomeLegacyFallback v-if="!hasRenderableSections" :stats="stats" />
    <template v-else>
      <HomepageSectionRenderer
        v-for="(section, index) in sections"
        :key="section.key"
        :section="section"
        :next-anchor="anchorAfter(index)"
      />
    </template>
  </div>
</template>

<script setup lang="ts">
import { HOMEPAGE_ANCHORS } from '~/utils/homepageDesign'

const { settings, brandName, heroSubtitle, load: loadSettings } = useSiteSettings()
const { locale } = useContentLocale()
const { t } = useLocale()
const { sections, stats, hasRenderableSections, fetchHome } = usePublicHomepage()

await loadSettings()
await useAsyncData(() => `public-home-${locale.value}`, () => fetchHome(), { watch: [locale] })

const anchorAfter = (index: number) =>
  sections.value.slice(index + 1).map((section) => HOMEPAGE_ANCHORS[section.type]).find(Boolean)

const localizedBrandName = computed(() => settings.value.site_name || brandName.value || 'LearnOnCue')

useHead({
  title: () => `${localizedBrandName.value} - ${t('home.platform_tagline')}`,
  meta: [{ name: 'description', content: heroSubtitle.value }],
})
</script>