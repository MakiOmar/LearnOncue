<template>
  <span class="chip" :class="active ? 'chip-success' : 'chip-neutral'">{{ active ? $t('common.active') : $t('common.inactive') }}</span>
</template>

<script setup lang="ts">
defineProps<{ active: boolean }>()
</script>
