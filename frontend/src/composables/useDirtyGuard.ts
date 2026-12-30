import { onBeforeUnmount, onMounted, type Ref } from 'vue'
import { onBeforeRouteLeave } from 'vue-router'
import { confirmAction } from '@/composables/useSwal'
import { i18n } from '@/i18n'

export function useDirtyGuard(dirty: Ref<boolean>) {
  const onBeforeUnload = (event: BeforeUnloadEvent) => {
    if (!dirty.value) return
    event.preventDefault()
    event.returnValue = ''
  }
  onMounted(() => window.addEventListener('beforeunload', onBeforeUnload))
  onBeforeUnmount(() => window.removeEventListener('beforeunload', onBeforeUnload))

  onBeforeRouteLeave(async () => {
    if (!dirty.value) return true
    const t = i18n.global.t
    const result = await confirmAction({
      title: t('common.unsaved_changes'),
      text: t('ui.leave_unsaved'),
      confirmText: t('common.leave_page'),
      confirmColor: 'red',
    })
    return result.isConfirmed
  })
}
