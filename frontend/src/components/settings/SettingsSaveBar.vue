<template>
  <div class="sticky bottom-0 z-30 py-3 bg-white/95 border-t border-slate-200 shadow-[0_-4px_12px_rgba(15,23,42,0.06)]">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <p class="text-sm" :class="dirty ? 'text-amber-700' : 'text-slate-500'">
        {{ dirty ? $t('common.unsaved_changes') : $t('common.all_saved') }}
      </p>
      <div class="flex flex-wrap gap-3">
        <button
          type="button"
          class="btn-secondary min-h-10"
          :disabled="saving || !dirty"
          @click="$emit('discard')"
        >
          {{ $t('common.discard') }}
        </button>
        <button
          type="button"
          class="btn-primary min-h-10"
          :disabled="saving || !dirty"
          @click="$emit('save')"
        >
          {{ saving ? $t('common.saving') : $t('common.save') }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  dirty: boolean
  saving: boolean
}>()

defineEmits<{
  save: []
  discard: []
}>()
</script>
