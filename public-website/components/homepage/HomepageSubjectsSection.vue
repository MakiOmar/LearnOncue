<template>
  <section id="levels" class="py-10 pb-16 bg-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
      <div v-if="fields.title" class="flex items-center justify-center gap-4 mb-10">
        <span class="h-[2.5px] w-14 sm:w-28 bg-olive/70 rounded-full" />
        <h2 class="text-2xl sm:text-3xl font-extrabold text-navy text-center sm:whitespace-nowrap">
          {{ fields.title }}
        </h2>
        <span class="h-[2.5px] w-14 sm:w-28 bg-olive/70 rounded-full" />
      </div>
      <p v-if="fields.subtitle" class="text-center text-slate-600 -mt-6 mb-8 whitespace-pre-line">{{ fields.subtitle }}</p>
      <div ref="trackEl" class="subj-track" :dir="isRtl ? 'rtl' : 'ltr'">
        <NuxtLink
          v-for="card in cards"
          :key="card.key"
          :to="card.to"
          class="subj-bg rounded-3xl overflow-hidden shadow-card block"
        >
          <img
            v-if="card.image && !failedImages[card.key]"
            :src="card.image"
            alt=""
            loading="lazy"
            @error="failedImages[card.key] = true"
          />
          <h3>{{ card.title }}</h3>
        </NuxtLink>
      </div>
      <div v-if="cards.length > 1" class="flex items-center justify-center gap-4" :dir="isRtl ? 'rtl' : 'ltr'">
        <button type="button" class="subj-nav" :aria-label="$t('common.previous')" @click="move(-1)">
          {{ isRtl ? '→' : '←' }}
        </button>
        <button type="button" class="subj-nav" :aria-label="$t('common.next')" @click="move(1)">
          {{ isRtl ? '←' : '→' }}
        </button>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { HomepageSection } from '~/composables/usePublicHomepage'
import { courseThumbnailSrc } from '~/composables/useCourseThumbnail'
import { prefersReducedMotion } from '~/utils/homepageDesign'

type SubjectRecord = {
  id: number
  type?: string
  slug?: string
  title?: string
  name?: string
  thumbnail?: string | null
  image_url?: string | null
}

const GAP = 20
const EDGE = 8

const props = defineProps<{ section: HomepageSection }>()
const { localePath } = useLocalizedRoute()
const { locale } = useContentLocale()

const fields = computed(() => props.section.fields || {})
const isRtl = computed(() => (locale.value || 'ar') === 'ar')
const offset = ref(0)
const failedImages = reactive<Record<string, boolean>>({})
const trackEl = ref<HTMLElement | null>(null)

const cards = computed(() => {
  const list = ((props.section.selection?.records || []) as SubjectRecord[]).map((record) => {
    const image = record.thumbnail || record.image_url
    return {
      key: `${record.type || 'course'}-${record.id}`,
      title: record.title || record.name || '',
      image: image ? courseThumbnailSrc(image) : '',
      to: record.slug
        ? localePath(`/courses/${record.slug}`)
        : { path: localePath('/courses'), query: { category: record.id } },
    }
  })
  if (!list.length) return list
  const start = ((offset.value % list.length) + list.length) % list.length
  return [...list.slice(start), ...list.slice(0, start)]
})

const move = async (dir: 1 | -1) => {
  const el = trackEl.value
  const first = el?.firstElementChild as HTMLElement | null
  if (!el || !first) return

  // A running rotation transform inflates scrollWidth.
  for (const child of Array.from(el.children)) child.getAnimations().forEach((animation) => animation.cancel())

  const sign = isRtl.value ? -1 : 1
  const step = first.offsetWidth + GAP
  const max = el.scrollWidth - el.clientWidth
  const calm = prefersReducedMotion()
  const behavior: ScrollBehavior = calm ? 'auto' : 'smooth'

  // Every card already fits, so rotate the order instead of scrolling.
  if (max < EDGE) {
    offset.value += dir
    await nextTick()
    if (calm) return
    for (const child of Array.from(el.children)) {
      child.animate([{ transform: `translateX(${dir * sign * step}px)` }, { transform: 'none' }], {
        duration: 350,
        easing: 'ease',
      })
    }
    return
  }

  const position = Math.abs(el.scrollLeft)
  if (dir > 0 && position > max - EDGE) el.scrollTo({ left: 0, behavior })
  else if (dir < 0 && position < EDGE) el.scrollTo({ left: sign * max, behavior })
  else el.scrollBy({ left: dir * sign * step, behavior })
}
</script>
