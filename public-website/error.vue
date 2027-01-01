<template>
  <div class="min-h-screen bg-slate-50 flex flex-col" :dir="pageDir">
    <header class="bg-white border-b border-slate-100">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center">
        <NuxtLink to="/" class="font-extrabold text-lg text-primary-900">
          <SiteBrand name-class="font-extrabold text-lg text-primary-900" surface="light" />
        </NuxtLink>
      </div>
    </header>
    <main class="flex-1 flex items-center justify-center px-4 py-16">
      <div class="text-center max-w-md">
        <p class="text-6xl font-extrabold text-slate-300 mb-4">{{ statusCode }}</p>
        <h1 class="text-2xl font-bold text-slate-900 mb-2">
          {{ $t('errors.page_not_found_title') }}
        </h1>
        <p class="text-slate-600 mb-8">
          {{ $t('errors.page_not_found_message') }}
        </p>
        <NuxtLink to="/" class="btn-primary inline-block">
          {{ $t('errors.go_home') }}
        </NuxtLink>
      </div>
    </main>
  </div>
</template>

<script setup lang="ts">
import { siteFaviconLinks } from '~/lib/siteFavicon'

const props = defineProps<{
  error: { statusCode?: number; statusMessage?: string }
}>()

const statusCode = computed(() => props.error?.statusCode ?? 500)
const route = useRoute()
const { settings, brandName, load } = useSiteSettings()
const { localeFromPath } = useContentLocale()
const { setLocale, t } = useLocale()

/** Route-based locale only — stored UI language must not disagree with dir/lang on errors. */
const errorLocale = computed(() => localeFromPath(route.path))
setLocale(errorLocale.value)

await load()

const pageDir = computed(() => (errorLocale.value === 'ar' ? 'rtl' : 'ltr'))

useHead({
  title: () => {
    const notFound = t('errors.page_not_found_title')
    const brand = brandName.value
    if (!brand) return notFound
    if (notFound === brand || notFound.endsWith(` - ${brand}`)) return notFound
    return `${notFound} - ${brand}`
  },
  link: () => siteFaviconLinks(settings.value.favicon_url),
  htmlAttrs: {
    lang: () => errorLocale.value,
    dir: () => pageDir.value,
  },
})
</script>