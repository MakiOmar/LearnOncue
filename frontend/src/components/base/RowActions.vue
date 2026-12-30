<template>
  <div class="inline-flex">
    <button
      ref="trigger"
      type="button"
      :class="triggerLabel ? 'btn-secondary' : 'btn-icon'"
      :aria-label="triggerLabel || $t('ui.actions_for', { name: label })"
      :title="triggerLabel || $t('common.actions')"
      :disabled="disabled"
      aria-haspopup="menu"
      :aria-expanded="open"
      @click="toggle"
      @keydown.down.prevent="show"
    >
      <component :is="triggerIcon || EllipsisHorizontalIcon" class="h-5 w-5" aria-hidden="true" />
      <span v-if="triggerLabel" class="max-sm:sr-only">{{ triggerLabel }}</span>
    </button>
    <Teleport to="body">
      <div
        v-if="open"
        ref="menu"
        role="menu"
        :aria-label="triggerLabel || $t('ui.actions_for', { name: label })"
        class="fixed z-[70] min-w-48 rounded-control border border-slate-200 bg-white py-1 shadow-overlay"
        :style="position"
        @keydown="onKeydown"
      >
        <template v-for="(action, index) in visible" :key="action.key">
          <div v-if="action.danger && index > 0 && !visible[index - 1].danger" role="separator" class="my-1 border-t border-slate-200" />
          <a
            v-if="action.href"
            role="menuitem"
            :href="action.href"
            target="_blank"
            rel="noopener noreferrer"
            class="flex min-h-10 w-full items-center gap-2 px-3 text-start text-sm text-slate-700 hover:bg-slate-50"
            @click="hide()"
          >
            <component :is="action.icon" v-if="action.icon" class="h-5 w-5 text-slate-500" aria-hidden="true" />
            {{ action.label }}
          </a>
          <button
            v-else
            type="button"
            role="menuitem"
            class="flex min-h-10 w-full items-center gap-2 px-3 text-start text-sm hover:bg-slate-50"
            :class="action.danger ? 'text-red-700' : 'text-slate-700'"
            @click="run(action)"
          >
            <component :is="action.icon" v-if="action.icon" class="h-5 w-5" :class="action.danger ? '' : 'text-slate-500'" aria-hidden="true" />
            {{ action.label }}
          </button>
        </template>
      </div>
    </Teleport>
  </div>
</template>

<script lang="ts">
import type { Component } from 'vue'

export type RowAction = {
  key: string
  label: string
  icon?: Component
  danger?: boolean
  hidden?: boolean
  href?: string
  onSelect?: () => void
}
</script>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref } from 'vue'
import { EllipsisHorizontalIcon } from '@heroicons/vue/24/outline'

const props = defineProps<{ label: string; actions: RowAction[]; triggerLabel?: string; triggerIcon?: Component; disabled?: boolean }>()

const open = ref(false)
const trigger = ref<HTMLButtonElement | null>(null)
const menu = ref<HTMLElement | null>(null)
const position = ref<Record<string, string>>({})
const visible = computed(() => props.actions.filter((action) => !action.hidden))

const items = () => Array.from(menu.value?.querySelectorAll<HTMLElement>('[role="menuitem"]') || [])

const place = () => {
  const rect = trigger.value!.getBoundingClientRect()
  const height = menu.value?.offsetHeight || 0
  const width = menu.value?.offsetWidth || 192
  const rtl = document.documentElement.dir === 'rtl'
  const left = Math.min(Math.max(8, rtl ? rect.left : rect.right - width), window.innerWidth - width - 8)
  const below = rect.bottom + 4
  const top = below + height > window.innerHeight - 8 ? Math.max(8, rect.top - height - 4) : below
  position.value = { top: `${top}px`, left: `${left}px` }
}

const onOutside = (event: Event) => {
  const target = event.target as Node
  if (!menu.value?.contains(target) && !trigger.value?.contains(target)) hide()
}
const onScroll = () => hide()

const show = async () => {
  if (open.value) return
  open.value = true
  await nextTick()
  place()
  items()[0]?.focus()
  document.addEventListener('pointerdown', onOutside)
  window.addEventListener('scroll', onScroll, true)
  window.addEventListener('resize', onScroll)
}

const hide = (restore = false) => {
  if (!open.value) return
  open.value = false
  document.removeEventListener('pointerdown', onOutside)
  window.removeEventListener('scroll', onScroll, true)
  window.removeEventListener('resize', onScroll)
  if (restore) trigger.value?.focus()
}

const toggle = () => (open.value ? hide(true) : show())

const run = (action: RowAction) => {
  hide(true)
  action.onSelect?.()
}

const onKeydown = (event: KeyboardEvent) => {
  const list = items()
  const index = list.indexOf(document.activeElement as HTMLElement)
  if (event.key === 'Escape') {
    event.preventDefault()
    hide(true)
  } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
    event.preventDefault()
    const step = event.key === 'ArrowDown' ? 1 : -1
    list[(index + step + list.length) % list.length]?.focus()
  } else if (event.key === 'Tab') {
    hide(true)
  }
}

onBeforeUnmount(() => hide())
</script>
