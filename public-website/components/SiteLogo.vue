<script setup lang="ts">
import { computed } from 'vue'
import {
  logoDesktopSrc,
  logoHeights,
  logoMobileSrc,
  logoShowsImage,
  logoUsesDistinctMobileAsset,
  type LogoPresentationSettings,
  type LogoSurface,
} from '~/lib/siteLogo'

const props = withDefaults(
  defineProps<{
    settings: LogoPresentationSettings
    alt: string
    singleSize?: boolean
    /** `dark` uses the light logo; `light` uses the dark logo on pale screens. */
    surface?: LogoSurface
    imgClass?: string
    tileClass?: string
    tileBackground?: string
  }>(),
  {
    singleSize: false,
    surface: 'dark',
    imgClass: 'shrink-0 object-contain object-left',
    tileClass: 'shrink-0 flex items-center justify-center rounded-xl font-bold text-white',
    tileBackground: '',
  },
)

const showImage = computed(() => logoShowsImage(props.settings, props.surface))
const heights = computed(() => logoHeights(props.settings))
const distinctMobile = computed(() => logoUsesDistinctMobileAsset(props.settings, props.surface))

const desktopStyle = computed(() => ({
  height: `${heights.value.desktop}px`,
  width: 'auto',
  maxWidth: 'min(240px, 45vw)',
}))

const mobileStyle = computed(() => ({
  height: `${heights.value.mobile}px`,
  width: 'auto',
  maxWidth: 'min(200px, 42vw)',
}))

const desktopSrc = computed(() => logoDesktopSrc(props.settings, props.surface))
const mobileSrc = computed(() =>
  distinctMobile.value ? logoMobileSrc(props.settings, props.surface) : desktopSrc.value,
)
</script>

<template>
  <template v-if="showImage">
    <img
      v-if="singleSize"
      :src="desktopSrc"
      :alt="alt"
      :class="imgClass"
      :style="desktopStyle"
    />
    <template v-else>
      <img
        :src="mobileSrc"
        :alt="alt"
        :class="imgClass"
        :style="mobileStyle"
        class="md:hidden"
      />
      <img
        :src="desktopSrc"
        :alt="alt"
        :class="imgClass"
        :style="desktopStyle"
        class="hidden md:block"
      />
    </template>
  </template>
  <div
    v-else
    :class="tileClass"
    :style="{
      height: `${singleSize ? heights.desktop : heights.mobile}px`,
      width: `${singleSize ? heights.desktop : heights.mobile}px`,
      background: tileBackground || settings.primary_color || '#1E1B4B',
    }"
    aria-hidden="true"
  >
    {{ alt.charAt(0) }}
  </div>
</template>
