import Swal from 'sweetalert2'
import { i18n } from '@/i18n'
import { useToast } from '@/composables/useToast'

type ConfirmOptions = {
  title: string
  text: string
  confirmText?: string
  cancelText?: string
  icon?: 'warning' | 'question' | 'info' | 'error'
  confirmColor?: 'blue' | 'red' | 'purple' | 'green' | 'warning'
}

const t = (key: string, params: Record<string, unknown> = {}) => i18n.global.t(key, params)

export function confirmAction(options: ConfirmOptions) {
  const danger = options.confirmColor === 'red'
  return Swal.fire({
    title: options.title,
    text: options.text,
    icon: options.icon || 'warning',
    showCancelButton: true,
    confirmButtonText: options.confirmText || t(danger ? 'common.yes_delete' : 'common.confirm'),
    cancelButtonText: options.cancelText || t('common.cancel'),
    focusCancel: danger,
    customClass: {
      confirmButton: danger ? 'swal-confirm-delete' : options.confirmColor === 'warning' ? 'swal-confirm-warning' : '',
    },
  })
}

export async function confirmDelete(name: string, text?: string) {
  const result = await confirmAction({
    title: t('common.delete_named', { name }),
    text: text || t('common.delete_irreversible'),
    confirmColor: 'red',
  })
  return result.isConfirmed
}

export function useSwal() {
  const { showToast } = useToast()

  const alert = (icon: 'success' | 'error' | 'info') => (title: string, text?: string) =>
    Swal.fire({ icon, title, text, confirmButtonText: t('common.ok') })

  return {
    showToast: (message: string, type: 'success' | 'error' | 'warning' | 'info' = 'success') => showToast(message, type),
    showConfirm: confirmAction,
    showSuccess: alert('success'),
    showError: alert('error'),
    showInfo: alert('info'),
    Swal,
  }
}
