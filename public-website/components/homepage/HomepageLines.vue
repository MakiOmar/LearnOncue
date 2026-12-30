<template>
  <template v-for="(line, index) in lines" :key="index">
    <template v-if="index > 0">{{ ' ' }}<br :class="always || authored ? '' : 'hidden sm:inline'" /></template>{{ line }}
  </template>
</template>

<script setup lang="ts">
import { splitDisplayLines } from '~/utils/homepageDesign'

const props = defineProps<{ text?: string; minWords: number; maxWords: number; always?: boolean }>()

const authored = computed(() => (props.text || '').includes('\n'))
const lines = computed(() => splitDisplayLines(props.text, props.minWords, props.maxWords))
</script>
