<template>
  <section id="home" class="hero-bg relative overflow-hidden pt-8 pb-16 lg:py-0">
    <div class="w-full hero-wrap">
      <div
        class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-6 items-center min-h-[420px] lg:min-h-[450px]"
        :class="isRtl ? 'lg:[direction:rtl]' : 'lg:[direction:ltr]'"
      >
        <div class="hero-copy lg:col-span-6 text-center z-10 py-6 lg:py-12 order-2 lg:order-1">
          <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold leading-tight text-navy mb-4">
            {{ fields.title }}
          </h1>
          <p v-if="fields.subtitle" class="text-lg sm:text-xl font-bold text-navy leading-relaxed mb-7 max-w-lg mx-auto whitespace-pre-line">
            {{ fields.subtitle }}
          </p>
          <div class="flex flex-wrap items-center justify-center gap-5" :class="isRtl ? 'flex-row-reverse' : ''">
            <NuxtLink
              v-if="fields.primary_button_label"
              :to="primaryHref"
              class="inline-flex items-center gap-2.5 bg-olive hover:bg-olive-hover text-white font-bold text-base px-8 py-3.5 rounded-xl shadow-md hover:shadow-lg transition transform hover:-translate-y-0.5"
            >
              <span>{{ fields.primary_button_label }}</span>
              <span class="text-lg leading-none" aria-hidden="true">{{ isRtl ? '←' : '→' }}</span>
            </NuxtLink>
            <button
              v-if="fields.secondary_button_label"
              type="button"
              class="inline-flex items-center gap-3 text-navy font-bold text-base hover:text-olive transition"
              :class="isRtl ? 'flex-row-reverse' : ''"
              @click="onSecondary"
            >
              <span class="w-12 h-12 rounded-full bg-white text-navy flex items-center justify-center shadow-card-hover">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z" /></svg>
              </span>
              <span>{{ fields.secondary_button_label }}</span>
            </button>
          </div>
        </div>
        <div class="lg:col-span-6 order-1 lg:order-2 flex justify-center px-4 lg:px-0">
          <img
            v-if="heroImage"
            :src="heroImage"
            :alt="fields.title"
            class="hero-photo-mask w-full max-w-xl h-[280px] sm:h-[360px] lg:h-[450px] object-cover rounded-3xl shadow-card"
          />
        </div>
      </div>
    </div>
    <HomepageVideoModal v-model="videoOpen" :video-url="videoUrl" />
  </section>
</template>

<script setup lang="ts">
import type { HomepageSection } from '~/composables/usePublicHomepage'
import { resolveHomepagePath } from '~/utils/homepageRoutes'

const props = defineProps<{ section: HomepageSection }>()
const { localePath } = useLocalizedRoute()
const { settings } = useSiteSettings()
const { locale } = useContentLocale()

const fields = computed(() => props.section.fields || {})
const isRtl = computed(() => (locale.value || 'ar') === 'ar')
const config = computed(() => props.section.config || {})
const heroImage = computed(() => settings.value.hero_image_url || '')
const videoUrl = computed(() => String(config.value.video_url || '').trim())
const videoOpen = ref(false)

const primaryHref = computed(() => resolveHomepagePath(String(config.value.primary_button_route || '/courses'), localePath))

const onSecondary = () => {
  if (videoUrl.value) {
    videoOpen.value = true
    return
  }
  const href = resolveHomepagePath(String(config.value.secondary_button_route || '/register'), localePath)
  if (/^https?:\/\//i.test(href)) {
    window.open(href, '_blank', 'noopener')
    return
  }
  navigateTo(href)
}
</script>