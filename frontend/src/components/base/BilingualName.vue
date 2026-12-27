<template>
  <div class="min-w-0">
    <div class="truncate font-medium text-slate-900">{{ primary }}</div>
    <div v-if="alternate && alternate !== primary" class="truncate text-xs text-slate-600"><bdi>{{ alternate }}</bdi></div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { localizedName } from '@/utils/format'

const props = withDefaults(defineProps<{ record: any; field?: string }>(), { field: 'name' })
const { locale } = useI18n()
const primary = computed(() => localizedName(props.record, props.field))
const alternate = computed(() => props.record?.[`${props.field}_${locale.value === 'ar' ? 'en' : 'ar'}`] || '')
</script>
