<template>
  <section id="levels" class="py-10 pb-16 bg-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-center gap-4 mb-10">
        <span class="h-0.5 w-14 sm:w-28 bg-olive/70 rounded-full" />
        <h2 v-if="fields.title" class="text-2xl sm:text-3xl font-extrabold text-navy whitespace-nowrap">
          {{ fields.title }}
        </h2>
        <span class="h-0.5 w-14 sm:w-28 bg-olive/70 rounded-full" />
      </div>
      <div ref="trackEl" class="subj-track" :dir="isRtl ? 'rtl' : 'ltr'">
        <NuxtLink
          v-for="course in courses"
          :key="course.id"
          :to="localePath(`/courses/${course.slug}`)"
          class="subj-bg rounded-3xl overflow-hidden shadow-card block"
        >
          <img
            v-if="course.thumbnail"
            :src="courseThumbnailSrc(course.thumbnail)"
            :alt="course.title || ''"
            @error="onThumbError"
          />
          <h3>{{ course.title }}</h3>
        </NuxtLink>
      </div>
      <div v-if="courses.length > 1" class="flex items-center justify-center gap-4 mt-2" :dir="isRtl ? 'rtl' : 'ltr'">
        <button type="button" class="subj-nav rounded-full border border-slate-200 w-10 h-10 font-bold text-navy" @click="scrollBy(-1)">
          {{ isRtl ? '→' : '←' }}
        </button>
        <button type="button" class="subj-nav rounded-full border border-slate-200 w-10 h-10 font-bold text-navy" @click="scrollBy(1)">
          {{ isRtl ? '←' : '→' }}
        </button>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { HomepageSection } from '~/composables/usePublicHomepage'

const props = defineProps<{ section: HomepageSection }>()
const { localePath } = useLocalizedRoute()
const { locale } = useContentLocale()
import { courseThumbnailSrc } from '~/composables/useCourseThumbnail'

const fields = computed(() => props.section.fields || {})
const isRtl = computed(() => (locale.value || 'ar') === 'ar')
const courses = computed(
  () => (props.section.selection?.records || []) as Array<{ id: number; slug?: string; title?: string; thumbnail?: string | null }>,
)

const trackEl = ref<HTMLElement | null>(null)

const scrollBy = (dir: number) => {
  const el = trackEl.value
  if (!el) return
  const amount = el.clientWidth * 0.75 * dir * (isRtl.value ? -1 : 1)
  el.scrollBy({ left: amount, behavior: 'smooth' })
}

const onThumbError = (event: Event) => {
  const img = event.target as HTMLImageElement
  img.remove()
}
</script>