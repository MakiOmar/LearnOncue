<template>
  <div class="flex flex-col items-center justify-center px-4 py-12 text-center">
    <div class="mb-4" :class="variant === 'clear' ? 'text-emerald-600' : 'text-slate-400'">
      <slot name="icon">
        <component :is="icon || icons[variant]" class="h-10 w-10" aria-hidden="true" />
      </slot>
    </div>
    <p class="text-base font-semibold text-slate-900">{{ heading }}</p>
    <p v-if="body" class="mt-1 max-w-md text-sm text-slate-600">{{ body }}</p>
    <div v-if="$slots.action || variant === 'no-results'" class="mt-4">
      <slot name="action">
        <button type="button" class="btn-secondary" @click="$emit('clear')">{{ $t('common.clear_filters') }}</button>
      </slot>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, type Component } from 'vue'
import { useI18n } from 'vue-i18n'
import { CheckCircleIcon, InboxIcon, MagnifyingGlassIcon } from '@heroicons/vue/24/outline'

const props = withDefaults(
  defineProps<{
    variant?: 'empty' | 'no-results' | 'clear'
    entity?: string
    title?: string
    description?: string
    icon?: Component
  }>(),
  { variant: 'empty' },
)
defineEmits<{ clear: [] }>()

const { t } = useI18n()
const icons = { empty: InboxIcon, 'no-results': MagnifyingGlassIcon, clear: CheckCircleIcon }

const heading = computed(() => {
  if (props.title) return props.title
  const entity = props.entity || t('empty.records')
  return t(`empty.${props.variant.replace('-', '_')}_title`, { entity })
})

const body = computed(() => {
  if (props.description) return props.description
  if (props.variant === 'no-results') return t('empty.no_results_body')
  if (props.variant === 'clear') return t('empty.clear_body')
  return ''
})
</script>
