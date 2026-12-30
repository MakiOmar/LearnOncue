<template>
  <section id="teachers" class="py-8 md:py-16 lg:py-24 bg-white relative overflow-hidden">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 items-center">
        <div v-if="teacherPhoto" class="lg:col-span-5 order-1 lg:order-2 flex justify-center">
          <div class="pop-stage" :class="{ 'pop-stage--framed': !sectionImage }">
            <div class="pop-panel" />
            <div class="pop-clip">
              <img :src="teacherPhoto" :alt="teacherName" loading="lazy" />
            </div>
            <div
              v-if="fields.badge"
              class="absolute -bottom-8 bg-white rounded-xl shadow-md px-5 py-3 border border-[#E8EDE2]"
              :class="isRtl ? '-left-3' : '-right-3'"
            >
              <div class="text-[#536443] font-extrabold">{{ fields.badge }}</div>
              <div v-if="fields.subtitle" class="text-slate-500 text-xs mt-1">{{ fields.subtitle }}</div>
            </div>
          </div>
        </div>
        <div
          class="order-2 lg:order-1 text-center "
          :class="[teacherPhoto ? 'lg:col-span-7' : 'lg:col-span-12', isRtl ? 'lg:text-right' : 'lg:text-left']"
        >
          <div v-if="fields.eyebrow" class="inline-flex items-center gap-2 text-[#65764F] font-bold text-sm mb-5">
            <span class="w-8 h-0.5 bg-[#9BAA83] rounded-full" />
            <span>{{ fields.eyebrow }}</span>
          </div>
          <h2 v-if="fields.title" class="text-3xl sm:text-4xl font-extrabold text-navy !leading-[1.5] mb-5">
            <HomepageLines :text="fields.title" :min-words="5" :max-words="9" />
          </h2>
          <p v-if="fields.body" class="text-slate-600 text-lg leading-8 mb-7 max-w-2xl mx-auto lg:mx-0 whitespace-pre-line">{{ fields.body }}</p>
          <ul v-if="benefitItems.length" class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-8 text-start max-w-2xl mx-auto lg:mx-0">
            <li v-for="item in benefitItems" :key="item.id" class="flex items-start gap-3">
              <span class="w-10 h-10 shrink-0 rounded-xl bg-[#F1F4EC] text-[#61734A] flex items-center justify-center font-black" aria-hidden="true">✓</span>
              <div>
                <p v-if="item.fields?.title" class="font-extrabold text-navy mb-1">{{ item.fields.title }}</p>
                <p v-if="item.fields?.description" class="text-sm text-slate-500 leading-6">{{ item.fields.description }}</p>
              </div>
            </li>
          </ul>
          <NuxtLink
            v-if="fields.primary_button_label"
            :to="primaryHref"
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
import { resolveHomepagePath } from '~/utils/homepageRoutes'

const props = defineProps<{ section: HomepageSection }>()
const { localePath } = useLocalizedRoute()
const { locale } = useContentLocale()

const fields = computed(() => props.section.fields || {})
const isRtl = computed(() => (locale.value || 'ar') === 'ar')
const benefitItems = computed(() => props.section.items || [])
const config = computed(() => props.section.config || {})
const primaryHref = computed(() => resolveHomepagePath(String(config.value.primary_button_route || '/teachers'), localePath))
const teacher = computed(() => props.section.selection?.records?.[0] as { name?: string; profile_image?: string } | undefined)
const sectionImage = computed(() => String(config.value.image_url || '').trim())
const teacherPhoto = computed(() => sectionImage.value || teacher.value?.profile_image || '')
// The first auto-selected teacher is unrelated to a custom section portrait.
const teacherName = computed(() => (sectionImage.value ? fields.value.title : teacher.value?.name || fields.value.title) || '')
</script>
