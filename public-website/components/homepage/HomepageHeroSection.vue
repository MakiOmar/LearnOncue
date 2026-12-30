<template>
  <section id="home" class="home-hero hero-bg relative overflow-hidden">
    <svg class="home-hero-deco hidden md:block absolute top-6 right-1/3 w-12 h-12 text-navy/15 animate-float-slow" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
      <path d="M12 14l9-5-9-5-9 5 9 5z" stroke-linecap="round" stroke-linejoin="round" />
      <path d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    <svg class="home-hero-deco hidden md:block absolute top-14 left-[44%] w-10 h-10 text-olive/20 animate-float-delayed" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
      <path d="M12 3a6 6 0 00-3.816 10.625c.59.485 1.066 1.115 1.258 1.875h5.116c.192-.76.668-1.39 1.258-1.875A6 6 0 0012 3zM9 19h6M10 22h4" stroke-linecap="round" stroke-linejoin="round" />
    </svg>

    <div class="home-hero-grid" :class="{ 'home-hero-grid--no-photo': !heroImage }">
      <div v-if="heroImage" class="home-hero-media">
        <img :src="heroImage" :alt="fields.title" class="home-hero-photo" fetchpriority="high" />
      </div>
      <div class="home-hero-copy text-center">
        <h1 class="text-3xl sm:text-4xl font-extrabold leading-tight text-navy mb-4">
          {{ headline.lead }}<template v-if="headline.accent">{{ ' ' }}<span class="text-olive text-[1.3em]">{{ headline.accent }}</span></template>
        </h1>
        <p v-if="fields.subtitle" class="text-lg sm:text-xl font-bold text-navy leading-relaxed mb-7 max-w-lg mx-auto">
          <HomepageLines :text="fields.subtitle" :min-words="6" :max-words="9" />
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
              <svg class="w-5 h-5 translate-x-px" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z" /></svg>
            </span>
            <span>{{ fields.secondary_button_label }}</span>
          </button>
        </div>
      </div>
    </div>

    <a
      v-if="nextAnchor"
      :href="`#${nextAnchor}`"
      class="home-hero-next"
      :aria-label="$t('home.next_section')"
      @click.prevent="scrollToNext"
    >
      <svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
        <path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
      </svg>
    </a>
    <HomepageVideoModal v-model="videoOpen" :video-url="videoUrl" />
  </section>
</template>

<script setup lang="ts">
import type { HomepageSection } from '~/composables/usePublicHomepage'
import { resolveHomepagePath } from '~/utils/homepageRoutes'
import { prefersReducedMotion, splitHeadlineAccent } from '~/utils/homepageDesign'

const props = defineProps<{ section: HomepageSection; nextAnchor?: string }>()
const { localePath } = useLocalizedRoute()
const { settings } = useSiteSettings()
const { locale } = useContentLocale()

const fields = computed(() => props.section.fields || {})
const headline = computed(() => splitHeadlineAccent(fields.value.title))
const isRtl = computed(() => (locale.value || 'ar') === 'ar')
const config = computed(() => props.section.config || {})
const heroImage = computed(() => settings.value.hero_image_url || '')
const videoUrl = computed(() => String(config.value.video_url || '').trim())
const videoOpen = ref(false)

const primaryHref = computed(() => resolveHomepagePath(String(config.value.primary_button_route || '/courses'), localePath))

const scrollToNext = () => {
  const target = props.nextAnchor ? document.getElementById(props.nextAnchor) : null
  if (!target) return
  target.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth', block: 'start' })
  target.setAttribute('tabindex', '-1')
  target.focus({ preventScroll: true })
}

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
