<template>
  <section id="features" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-8">
    <div class="bg-navy text-white rounded-3xl px-6 py-8 shadow-xl">
      <h2 v-if="fields.title" class="text-center text-lg font-bold mb-6 opacity-90">{{ fields.title }}</h2>
      <div
        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-0 text-center"
        :class="isRtl ? 'lg:divide-x-reverse lg:divide-white/20 lg:divide-x' : 'lg:divide-x lg:divide-white/20'"
      >
        <div v-for="item in items" :key="item.id" class="flex flex-col items-center px-3">
          <HomepageFeatureIcon :name="item.icon" class="w-9 h-9 text-white/90 mb-3" />
          <p class="text-sm font-bold leading-snug whitespace-pre-line">
            <span v-if="item.fields.title">{{ item.fields.title }}</span>
            <template v-if="item.fields.description">
              <br />
              {{ item.fields.description }}
            </template>
          </p>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { HomepageSection } from '~/composables/usePublicHomepage'

const props = defineProps<{ section: HomepageSection }>()
const { locale } = useContentLocale()

const fields = computed(() => props.section.fields || {})
const isRtl = computed(() => (locale.value || 'ar') === 'ar')
const items = computed(() => props.section.items || [])
</script>