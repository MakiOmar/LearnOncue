<template>
  <div class="pointer-events-none fixed end-4 top-20 z-[80] flex w-[360px] max-w-[calc(100vw-2rem)] flex-col">
    <button
      v-if="toasts.length > 1"
      type="button"
      class="btn-secondary pointer-events-auto mb-2 self-end"
      @click="clearToasts"
    >
      {{ $t('ui.clear_all') }}
    </button>
    <TransitionGroup
      v-for="group in groups"
      :key="group.role"
      name="toast"
      tag="div"
      :role="group.role"
      :aria-live="group.live"
      aria-atomic="true"
      class="flex flex-col gap-2"
      :class="{ 'mb-2': group.role === 'alert' && group.items.length }"
    >
      <div
        v-for="toast in group.items"
        :key="toast.id"
        class="pointer-events-auto flex items-start gap-3 rounded-container border border-s-4 border-slate-200 bg-white p-3 text-slate-900 shadow-overlay"
        :class="styles[toast.type].border"
        @mouseenter="pauseToast(toast.id)"
        @mouseleave="resumeToast(toast.id)"
        @focusin="pauseToast(toast.id)"
        @focusout="resumeToast(toast.id)"
      >
        <component :is="styles[toast.type].icon" class="mt-2 h-5 w-5 shrink-0" :class="styles[toast.type].color" aria-hidden="true" />
        <p class="min-w-0 flex-1 break-words py-2 text-sm font-medium">{{ toast.message }}</p>
        <button type="button" class="btn-icon -me-1" :aria-label="$t('common.close')" @click="removeToast(toast.id)">
          <XMarkIcon class="h-5 w-5" aria-hidden="true" />
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import {
  CheckCircleIcon,
  ExclamationCircleIcon,
  ExclamationTriangleIcon,
  InformationCircleIcon,
  XMarkIcon,
} from '@heroicons/vue/24/outline'
import { useToast } from '@/composables/useToast'

const { toasts, removeToast, clearToasts, pauseToast, resumeToast } = useToast()

const groups = computed(() => [
  { role: 'alert', live: 'assertive' as const, items: toasts.value.filter((toast) => toast.type === 'error') },
  { role: 'status', live: 'polite' as const, items: toasts.value.filter((toast) => toast.type !== 'error') },
])

const styles = {
  success: { icon: CheckCircleIcon, color: 'text-emerald-700', border: 'border-s-emerald-600' },
  error: { icon: ExclamationCircleIcon, color: 'text-red-700', border: 'border-s-red-600' },
  warning: { icon: ExclamationTriangleIcon, color: 'text-amber-700', border: 'border-s-amber-600' },
  info: { icon: InformationCircleIcon, color: 'text-blue-700', border: 'border-s-blue-600' },
}
</script>

<style scoped>
.toast-enter-active,
.toast-leave-active {
  transition: opacity 0.2s ease-out;
}

.toast-enter-from,
.toast-leave-to {
  opacity: 0;
}
</style>
