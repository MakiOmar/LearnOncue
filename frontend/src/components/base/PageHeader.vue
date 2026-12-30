<template>
  <header class="mb-6">
    <nav v-if="breadcrumbs?.length" :aria-label="$t('ui.breadcrumbs')" class="mb-2 text-sm text-slate-600">
      <ol class="flex flex-wrap items-center gap-2">
        <li v-for="(crumb, index) in breadcrumbs" :key="index" class="flex items-center gap-2">
          <router-link v-if="crumb.to" :to="crumb.to" class="btn-link inline-flex min-h-10 items-center font-medium">{{ crumb.label }}</router-link>
          <span v-else aria-current="page">{{ crumb.label }}</span>
          <span v-if="index < breadcrumbs.length - 1" aria-hidden="true">/</span>
        </li>
      </ol>
    </nav>
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
      <div class="min-w-0">
        <h1 class="text-2xl font-bold leading-8 text-slate-900">{{ title }}</h1>
        <p v-if="subtitle" class="mt-1 text-sm text-slate-600">{{ subtitle }}</p>
      </div>
      <div
        v-if="$slots.actions"
        class="flex flex-wrap items-center gap-2 max-md:[&>*]:flex-1 md:shrink-0"
      >
        <slot name="actions" />
      </div>
    </div>
    <div v-if="$slots.tabs" class="mt-4">
      <slot name="tabs" />
    </div>
  </header>
</template>

<script setup lang="ts">
import type { RouteLocationRaw } from 'vue-router'

defineProps<{
  title: string
  subtitle?: string
  breadcrumbs?: { label: string; to?: RouteLocationRaw }[]
}>()
</script>
