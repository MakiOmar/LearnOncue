<template>
  <section id="teachers" class="py-16 lg:py-24 bg-white relative overflow-hidden">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 items-center">
        <div class="lg:col-span-5 order-1 lg:order-2 flex justify-center">
          <div v-if="teacherPhoto" class="pop-stage">
            <div class="pop-clip">
              <img :src="teacherPhoto" :alt="teacherName" />
            </div>
          </div>
        </div>
        <div class="lg:col-span-7 order-2 lg:order-1 text-center" :class="isRtl ? 'lg:text-right' : 'lg:text-left'">
          <div v-if="eyebrow" class="inline-flex items-center gap-2 text-olive font-bold text-sm mb-5">
            <span class="w-8 h-0.5 bg-olive/70 rounded-full" />
            <span>{{ eyebrow }}</span>
          </div>
          <h2 v-if="fields.title" class="text-3xl sm:text-4xl font-extrabold text-navy leading-snug mb-5 whitespace-pre-line">
            {{ fields.title }}
          </h2>
          <p v-if="fields.body" class="text-slate-600 text-lg leading-8 mb-7 max-w-2xl mx-auto lg:mx-0 whitespace-pre-line">
            {{ fields.body }}
          </p>
          <ul v-if="benefitItems.length" class="space-y-4 mb-7 max-w-2xl mx-auto lg:mx-0 text-start">
            <li v-for="item in benefitItems" :key="item.id" class="text-slate-700">
              <p v-if="item.fields?.title" class="font-bold text-navy">{{ item.fields.title }}</p>
              <p v-if="item.fields?.description" class="text-sm leading-7 text-slate-600 mt-1">{{ item.fields.description }}</p>
            </li>
          </ul>
          <NuxtLink
            v-if="fields.primary_button_label"
            :to="localePath('/teachers')"
            class="inline-flex items-center gap-2 bg-olive hover:bg-olive-hover text-white font-bold px-7 py-3.5 rounded-full shadow-sm transition"
          >
            {{ fields.primary_button_label }}
            <span aria-hidden="true">{{ isRtl ? '←' : '→' }}</span>
          </NuxtLink>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { HomepageSection } from '~/composables/usePublicHomepage'

const props = defineProps<{ section: HomepageSection }>()
const { localePath } = useLocalizedRoute()
const { locale } = useContentLocale()

const fields = computed(() => props.section.fields || {})
const isRtl = computed(() => (locale.value || 'ar') === 'ar')
const eyebrow = computed(() => fields.value.badge || fields.value.eyebrow || '')
const benefitItems = computed(() => props.section.items || [])
const config = computed(() => props.section.config || {})
const teacher = computed(() => props.section.selection?.records?.[0] as { name?: string; profile_image?: string } | undefined)
const teacherPhoto = computed(() => {
  const fromSection = String(config.value.image_url || '').trim()
  if (fromSection !== '') {
    return fromSection
  }

  return teacher.value?.profile_image || ''
})
const teacherName = computed(() => teacher.value?.name || fields.value.title || '')
</script>