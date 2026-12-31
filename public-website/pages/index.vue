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

const { brandName, tagline, heroSubtitle, load: loadSettings } = useSiteSettings()
const { locale } = useContentLocale()
const { sections, stats, hasRenderableSections, fetchHome } = usePublicHomepage()

await loadSettings()
await useAsyncData(() => `public-home-${locale.value}`, () => fetchHome(), { watch: [locale] })

const anchorAfter = (index: number) =>
  sections.value.slice(index + 1).map((section) => HOMEPAGE_ANCHORS[section.type]).find(Boolean)

const homeTitle = computed(() => {
  const name = brandName.value
  const subtitle = String(tagline.value || '').trim()
  if (name && subtitle && subtitle !== name && !subtitle.includes(name)) {
    return `${name} - ${subtitle}`
  }
  return name
})

useHead({
  title: () => homeTitle.value,
  meta: [{ name: 'description', content: heroSubtitle.value }],
})
</script>