<template>
  <component :is="componentFor(section.type)" v-if="componentFor(section.type)" :section="section" />
</template>

<script setup lang="ts">
import type { HomepageSection } from '~/composables/usePublicHomepage'
import HomepageHeroSection from '~/components/homepage/HomepageHeroSection.vue'
import HomepageTeachersSection from '~/components/homepage/HomepageTeachersSection.vue'
import HomepageStagesSection from '~/components/homepage/HomepageStagesSection.vue'
import HomepageSubjectsSection from '~/components/homepage/HomepageSubjectsSection.vue'
import HomepageFeaturesSection from '~/components/homepage/HomepageFeaturesSection.vue'

defineProps<{ section: HomepageSection }>()

const registry: Record<string, object> = {
  hero: HomepageHeroSection,
  teachers: HomepageTeachersSection,
  stages: HomepageStagesSection,
  subjects: HomepageSubjectsSection,
  features: HomepageFeaturesSection,
}

const componentFor = (type: string) => registry[type] ?? null
</script>