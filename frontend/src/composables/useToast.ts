import { ref } from 'vue'

export interface Toast {
  id: number
  message: string
  type: 'success' | 'error' | 'info' | 'warning'
  duration?: number
}

const MAX_TOASTS = 3
const toasts = ref<Toast[]>([])
const timers = new Map<number, { handle?: ReturnType<typeof setTimeout>; remaining: number; started: number }>()
let nextId = 1

const removeToast = (id: number) => {
  clearTimeout(timers.get(id)?.handle)
  timers.delete(id)
  toasts.value = toasts.value.filter((toast) => toast.id !== id)
}

const resumeToast = (id: number) => {
  const timer = timers.get(id)
  if (!timer || timer.handle) return
  timer.started = Date.now()
  timer.handle = setTimeout(() => removeToast(id), timer.remaining)
}

const pauseToast = (id: number) => {
  const timer = timers.get(id)
  if (!timer?.handle) return
  clearTimeout(timer.handle)
  timer.handle = undefined
  timer.remaining = Math.max(1000, timer.remaining - (Date.now() - timer.started))
}

const showToast = (message: string, type: Toast['type'] = 'info', duration: number = 5000) => {
  const duplicate = toasts.value.find((toast) => toast.message === message && toast.type === type)
  if (duplicate) removeToast(duplicate.id)
  while (toasts.value.length >= MAX_TOASTS) removeToast(toasts.value[0].id)

  const toast: Toast = { id: nextId++, message, type, duration }
  toasts.value.push(toast)
  if (duration > 0) {
    timers.set(toast.id, { remaining: duration, started: Date.now() })
    resumeToast(toast.id)
  }
}

const clearToasts = () => {
  for (const toast of [...toasts.value]) removeToast(toast.id)
}

export function useToast() {
  return { toasts, showToast, removeToast, clearToasts, pauseToast, resumeToast }
}
