<template>
  <section class="card min-w-0">
    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
      <div>
        <h2 class="text-base font-semibold text-slate-900">{{ title }}</h2>
        <p class="text-xs text-slate-600">{{ $t('dashboard.last_30_days') }}</p>
      </div>
      <p v-if="total" class="text-lg font-bold tabular-nums text-slate-900">{{ format(total) }}</p>
    </div>

    <div v-if="!total" class="flex h-52 flex-col items-center justify-center rounded-control bg-slate-50 text-center">
      <ChartBarIcon class="mb-2 h-8 w-8 text-slate-400" aria-hidden="true" />
      <p class="text-sm font-medium text-slate-700">{{ $t('dashboard.not_enough_data') }}</p>
    </div>

    <div v-else dir="ltr" class="relative">
      <svg :viewBox="`0 0 ${W} ${H}`" class="h-52 w-full" preserveAspectRatio="none" role="img" :aria-label="`${title}: ${format(total)}`" @mouseleave="hover = null">
        <line v-for="tick in ticks" :key="tick" x1="0" :x2="W" :y1="y(tick)" :y2="y(tick)" stroke="#e2e8f0" stroke-width="1" vector-effect="non-scaling-stroke" />
        <path :d="area" fill="var(--accent)" fill-opacity="0.12" />
        <path :d="line" fill="none" stroke="var(--accent)" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
        <line v-if="hover !== null" :x1="x(hover)" :x2="x(hover)" y1="0" :y2="H" stroke="#94a3b8" stroke-dasharray="3 3" vector-effect="non-scaling-stroke" />
        <rect
          v-for="(point, index) in points"
          :key="point.date"
          :x="x(index) - step / 2"
          y="0"
          :width="step"
          :height="H"
          fill="transparent"
          @mouseenter="hover = index"
        />
      </svg>
      <div class="pointer-events-none absolute inset-x-0 top-0 h-52" aria-hidden="true">
        <span v-for="tick in ticks.slice(1)" :key="tick" class="absolute left-0 -translate-y-full bg-white/80 px-1 text-[11px] tabular-nums text-slate-600" :style="{ top: `${(y(tick) / H) * 100}%` }">
          {{ format(tick) }}
        </span>
        <div v-if="hover !== null" class="absolute top-0 rounded-control bg-slate-900 px-2 py-1 text-xs text-white" :style="tooltipStyle">
          <bdi>{{ formatAbsoluteDate(points[hover].date) }}</bdi> · <bdi>{{ format(points[hover].value) }}</bdi>
        </div>
      </div>
      <div class="mt-2 flex justify-between text-xs text-slate-600" aria-hidden="true">
        <bdi>{{ formatAbsoluteDate(points[0].date) }}</bdi>
        <bdi>{{ formatAbsoluteDate(points[points.length - 1].date) }}</bdi>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { ChartBarIcon } from '@heroicons/vue/24/outline'
import { formatAbsoluteDate, formatNumber } from '@/utils/format'

const props = withDefaults(defineProps<{ title: string; points: { date: string; value: number }[]; format?: (value: number) => string }>(), {
  format: (value: number) => formatNumber(value),
})

const W = 600
const H = 200
const hover = ref<number | null>(null)

const total = computed(() => props.points.reduce((sum, point) => sum + Number(point.value), 0))
const max = computed(() => {
  const peak = Math.max(1, ...props.points.map((point) => Number(point.value)))
  const magnitude = 10 ** Math.floor(Math.log10(peak))
  const nice = [1, 2, 4, 5, 10].map((n) => n * magnitude).find((n) => n >= peak) || peak
  return Math.max(2, nice)
})
const ticks = computed(() => [0, max.value / 2, max.value])
const step = computed(() => W / Math.max(1, props.points.length - 1))
const x = (index: number) => index * step.value
const y = (value: number) => H - 4 - (Number(value) / max.value) * (H - 24)
const line = computed(() => props.points.map((point, index) => `${index ? 'L' : 'M'}${x(index)},${y(point.value)}`).join(' '))
const area = computed(() => `${line.value} L${W},${H} L0,${H} Z`)
const tooltipStyle = computed(() => {
  const ratio = (hover.value || 0) / Math.max(1, props.points.length - 1)
  return ratio > 0.5 ? { right: `${(1 - ratio) * 100}%` } : { left: `${ratio * 100}%` }
})
</script>
