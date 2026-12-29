<template>
  <template v-for="item in items" :key="item.id">
    <div v-if="item.children?.length" class="relative group">
      <button type="button" class="px-3 py-2 text-sm font-medium text-slate-700 hover:text-slate-950 flex items-center gap-1">
        {{ item.label }}
      </button>
      <div class="absolute hidden group-hover:block top-full start-0 min-w-[12rem] bg-white border border-slate-100 rounded-xl shadow-lg py-1 z-50">
        <ChromeNavLinks :items="item.children" link-class="block px-3 py-2 text-sm text-slate-700 hover:bg-slate-50" @navigate="$emit('navigate')" />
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
      :class="linkClass"
      @click="$emit('navigate')"
    >{{ item.label }}</NuxtLink>
  </template>
</template>

<script setup lang="ts">
import { chromeLinkIsExternal, type ChromeMenuItem } from '~/composables/useSiteChrome'

defineProps<{
  items: ChromeMenuItem[]
  linkClass?: string
}>()

defineEmits<{ navigate: [] }>()

const { localePath } = useLocalizedRoute()
</script>