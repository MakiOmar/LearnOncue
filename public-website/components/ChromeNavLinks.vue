<template>
  <template v-for="item in items" :key="item.id">
    <template v-if="item.children?.length && mobile">
      <NuxtLink :to="localePath(item.href)" :class="linkClass" @click="$emit('navigate')">{{ item.label }}</NuxtLink>
      <div class="ps-4">
        <ChromeNavLinks :items="item.children" :link-class="linkClass" mobile @navigate="$emit('navigate')" />
      </div>
    </template>
    <div v-else-if="item.children?.length" class="relative group" @keydown.esc="blurFocus" @click="blurFocus">
      <NuxtLink :to="localePath(item.href)" class="flex items-center gap-1" :class="[linkClass, isActive(item.href) ? activeClass : '']" @click="$emit('navigate')">
        <span>{{ item.label }}</span>
        <svg class="w-4 h-4 transition-transform group-hover:rotate-180" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M19 9l-7 7-7-7" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
      </NuxtLink>
      <div class="absolute start-0 top-full pt-2 min-w-[12rem] opacity-0 invisible group-hover:opacity-100 group-hover:visible group-focus-within:opacity-100 group-focus-within:visible transition-all duration-200 z-50">
        <div class="bg-white text-navy rounded-xl shadow-card-hover border border-slate-100 overflow-hidden py-1.5">
          <ChromeNavLinks
            :items="item.children"
            nested
            link-class="block px-4 py-2 text-sm font-semibold whitespace-nowrap hover:bg-gold-soft hover:text-navy transition"
            @navigate="$emit('navigate')"
          />
        </div>
      </div>
    </div>
    <a
      v-else-if="chromeLinkIsExternal(item.href)"
      :href="item.href"
      :class="linkClass"
      rel="noopener noreferrer"
      target="_blank"
    >{{ item.label }}</a>
    <NuxtLink
      v-else
      :to="localePath(item.href)"
      :class="[linkClass, !nested && isActive(item.href) ? activeClass : '']"
      @click="onNavigate(item.href)"
    >{{ item.label }}</NuxtLink>
  </template>
</template>

<script setup lang="ts">
import { chromeLinkIsExternal, type ChromeMenuItem } from '~/composables/useSiteChrome'

defineProps<{
  items: ChromeMenuItem[]
  linkClass?: string
  activeClass?: string
  mobile?: boolean
  nested?: boolean
}>()

const emit = defineEmits<{ navigate: [] }>()

const route = useRoute()
const { localePath, pathWithoutLocalePrefix } = useLocalizedRoute()

const isActive = (href: string) => {
  if (/[?#]/.test(href)) return false
  const current = pathWithoutLocalePrefix(route.path)
  return href === '/' ? current === '/' : current === href || current.startsWith(`${href}/`)
}

const onNavigate = (href: string) => {
  emit('navigate')
  // The router ignores a second click on the hash it is already at.
  const hash = href.includes('#') ? href.slice(href.indexOf('#')) : ''
  if (hash && hash === route.hash) document.getElementById(hash.slice(1))?.scrollIntoView()
}

const blurFocus = () => (document.activeElement as HTMLElement | null)?.blur()
</script>
