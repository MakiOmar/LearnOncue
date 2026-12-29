<template>
  <section id="courses" class="relative z-20 px-4 sm:px-6 lg:px-8 max-w-6xl mx-auto py-10">
    <h2 v-if="fields.title" class="text-2xl sm:text-3xl font-extrabold text-navy text-center mb-8">
      {{ fields.title }}
    </h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
      <div
        v-if="fields.subtitle || fields.primary_button_label"
        class="bg-navy text-white rounded-3xl p-7 flex flex-col items-center justify-center text-center shadow-card hover:shadow-card-hover transition-all duration-300"
      >
        <h3 v-if="fields.subtitle" class="text-xl font-extrabold leading-snug mb-2">{{ fields.subtitle }}</h3>
        <p v-if="fields.promo_subline" class="text-sm text-white/85 leading-snug mb-2">{{ fields.promo_subline }}</p>
        <NuxtLink
          v-if="fields.primary_button_label"
          :to="localePath('/courses')"
          class="inline-flex items-center gap-2 bg-gold hover:bg-gold-light text-navy font-extrabold text-sm px-7 py-3 rounded-full shadow-md transition mt-4"
        >
          <span>{{ fields.primary_button_label }}</span>
        </NuxtLink>
      </div>
      <NuxtLink
        v-for="stage in stages"
        :key="stage.id"
        :to="{ path: localePath('/courses'), query: { educational_stage_id: stage.id } }"
        class="bg-white rounded-3xl overflow-hidden shadow-card border border-slate-100 flex flex-col hover:shadow-card-hover transition"
      >
        <div v-if="stage.image_url" class="relative aspect-video bg-slate-50">
          <img
            :src="stage.image_url"
            :alt="stage.name || ''"
            class="absolute inset-0 w-full h-full object-cover"
          />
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

const props = defineProps<{ section: HomepageSection }>()
const { localePath } = useLocalizedRoute()
const fields = computed(() => props.section.fields || {})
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