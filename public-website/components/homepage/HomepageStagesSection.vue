<template>
  <section id="courses" class="home-stages relative z-20 px-4 sm:px-6 lg:px-8 max-w-6xl mx-auto">
    <h2 v-if="fields.title" class="text-2xl sm:text-3xl font-extrabold text-navy text-center mb-8">
      {{ fields.title }}
    </h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
      <div
        v-if="fields.subtitle || fields.primary_button_label"
        class="order-1 md:order-none bg-navy text-white rounded-3xl p-7 flex flex-col items-center justify-center text-center shadow-card hover:shadow-card-hover transition-all duration-300 transform hover:-translate-y-1"
      >
        <div class="w-16 h-16 rounded-2xl bg-white/10 flex items-center justify-center mb-4">
          <svg class="w-10 h-10 text-gold" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M19 5h-2V3H7v2H5c-1.1 0-2 .9-2 2v1c0 2.55 1.92 4.63 4.39 4.94A5.01 5.01 0 0011 15.9V19H7v2h10v-2h-4v-3.1a5.01 5.01 0 003.61-2.96C19.08 12.63 21 10.55 21 8V7c0-1.1-.9-2-2-2zM5 8V7h2v3.82C5.84 10.4 5 9.3 5 8zm14 0c0 1.3-.84 2.4-2 2.82V7h2v1z" />
          </svg>
        </div>
        <h3 v-if="fields.subtitle" class="text-xl font-extrabold leading-snug mb-2">{{ fields.subtitle }}</h3>
        <p v-if="fields.promo_subline" class="text-sm font-semibold text-white/80 mb-6">{{ fields.promo_subline }}</p>
        <NuxtLink
          v-if="fields.primary_button_label"
          :to="primaryHref"
          class="inline-flex items-center gap-2 bg-gold hover:bg-gold-light text-navy font-extrabold text-sm px-7 py-3 rounded-full shadow-md transition transform hover:scale-105"
          :class="fields.promo_subline ? '' : 'mt-4'"
        >
          <span>{{ fields.primary_button_label }}</span>
          <span aria-hidden="true">{{ isRtl ? '←' : '→' }}</span>
        </NuxtLink>
      </div>
      <NuxtLink
        v-for="(stage, index) in stages"
        :key="stage.id"
        :to="{ path: localePath('/courses'), query: { educational_stage_id: stage.id } }"
        class="bg-white rounded-3xl overflow-hidden shadow-card border border-slate-100 flex flex-col hover:shadow-card-hover transition"
      >
        <div v-if="stage.image_url" class="relative aspect-video bg-slate-50">
          <img
            :src="stage.image_url"
            :alt="stage.name || ''"
            class="absolute inset-0 w-full h-full object-cover"
            loading="lazy"
          />
          <span
            class="absolute text-white text-sm font-bold px-4 py-1 rounded-lg"
            :class="badgeStyles[index % badgeStyles.length]"
            aria-hidden="true"
          >{{ shortStageName(stage.name) }}</span>
        </div>
        <div class="p-5 text-center">
          <h3 class="text-lg font-extrabold text-navy">{{ stage.name }}</h3>
          <p v-if="stage.description" class="text-sm text-slate-600 mt-2">{{ stage.description }}</p>
        </div>
      </NuxtLink>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { HomepageSection } from '~/composables/usePublicHomepage'
import { resolveHomepagePath } from '~/utils/homepageRoutes'
import { shortStageName } from '~/utils/homepageDesign'

const props = defineProps<{ section: HomepageSection }>()
const { localePath } = useLocalizedRoute()
const { locale } = useContentLocale()

const badgeStyles = ['top-2 end-2 bg-olive', 'bottom-3 end-3 bg-sky-600', 'bottom-3 end-3 bg-violet-700']

const fields = computed(() => props.section.fields || {})
const isRtl = computed(() => (locale.value || 'ar') === 'ar')
const primaryHref = computed(() =>
  resolveHomepagePath(String(props.section.config?.primary_button_route || '/courses'), localePath),
)
const stages = computed(
  () =>
    (props.section.selection?.records || []) as Array<{
      id: number
      name?: string
      description?: string
      image_url?: string | null
    }>,
)
</script>
