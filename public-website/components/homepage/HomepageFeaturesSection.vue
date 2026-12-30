<template>
  <section id="features" class="home-features" :class="{ 'home-features--art': artwork }">
    <div class="home-features-inner max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-8">
      <div class="bg-navy text-white rounded-3xl px-6 py-8 shadow-xl">
        <h2 v-if="fields.title" class="text-center text-lg font-bold mb-6 opacity-90">{{ fields.title }}</h2>
        <div
          class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-0 text-center"
          :class="isRtl ? 'lg:divide-x-reverse lg:divide-white/20 lg:divide-x' : 'lg:divide-x lg:divide-white/20'"
        >
          <div v-for="item in items" :key="item.id" class="flex flex-col items-center px-3">
            <HomepageFeatureIcon :name="item.icon" class="w-9 h-9 text-white/90 mb-3" />
            <p class="text-sm font-bold leading-snug whitespace-pre-line">
              <template v-if="item.fields.description">{{ item.fields.title }}<br />{{ item.fields.description }}</template>
              <HomepageLines v-else :text="item.fields.title" :min-words="3" :max-words="6" always />
            </p>
          </div>
        </div>
      </div>
    </div>
    <img v-if="artwork" :src="artwork" alt="" class="home-features-art" loading="lazy" />
  </section>
</template>

<script setup lang="ts">
import type { HomepageSection } from '~/composables/usePublicHomepage'

const props = defineProps<{ section: HomepageSection }>()
const { locale } = useContentLocale()

const fields = computed(() => props.section.fields || {})
const isRtl = computed(() => (locale.value || 'ar') === 'ar')
const items = computed(() => props.section.items || [])
const artwork = computed(() => String(props.section.config?.image_url || '').trim())
</script>
