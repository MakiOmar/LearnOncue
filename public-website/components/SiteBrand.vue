<script setup lang="ts">
import { shouldShowSiteNameBesideLogo } from '~/lib/siteLogo'

withDefaults(
  defineProps<{
    nameClass?: string
    singleSize?: boolean
    surface?: 'dark' | 'light'
  }>(),
  {
    nameClass: 'text-2xl font-extrabold text-slate-900',
    singleSize: true,
    surface: 'light',
  },
)

const { settings, brandName } = useSiteSettings()
const showName = computed(() => shouldShowSiteNameBesideLogo(settings.value) && Boolean(brandName.value))
</script>

<template>
  <span class="inline-flex items-center gap-2 min-w-0">
    <SiteLogo
      :settings="settings"
      :alt="brandName"
      :single-size="singleSize"
      :surface="surface"
      :tile-background="settings.primary_color || '#1E1B4B'"
    />
    <span v-if="showName" :class="nameClass">{{ brandName }}</span>
  </span>
</template>
