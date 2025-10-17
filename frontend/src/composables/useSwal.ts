import Swal from 'sweetalert2'
import { useI18n } from 'vue-i18n'

export function useSwal() {
  const { t } = useI18n()

  const showToast = (message: string, type: 'success' | 'error' | 'warning' | 'info' = 'success') => {
    return Swal.fire({
      icon: type,
      title: type === 'error' ? t('common.error') : type === 'warning' ? t('common.warning') : type === 'info' ? t('common.info') : t('common.success'),
      text: message,
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 3000,
      timerProgressBar: true,
      customClass: {
        popup: 'swal2-toast-custom'
      },
      didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer)
        toast.addEventListener('mouseleave', Swal.resumeTimer)
      }
    })
  }

  const showConfirm = (options: {
    title: string
    text: string
    confirmText?: string
    cancelText?: string
    icon?: 'warning' | 'question' | 'info'
    confirmColor?: 'blue' | 'red' | 'purple' | 'green'
  }) => {
    const confirmColorMap = {
      blue: '#3b82f6',
      red: '#dc2626',
      purple: '#9333ea',
      green: '#16a34a'
    }

    return Swal.fire({
      title: options.title,
      text: options.text,
      icon: options.icon || 'warning',
      showCancelButton: true,
      confirmButtonText: options.confirmText || t('common.confirm'),
      cancelButtonText: options.cancelText || t('common.cancel'),
      customClass: {
        confirmButton: 'swal2-confirm-custom',
        cancelButton: 'swal2-cancel-custom'
      },
      buttonsStyling: false,
      reverseButtons: true
    })
  }

  const showSuccess = (title: string, text?: string) => {
    return Swal.fire({
      icon: 'success',
      title: title,
      text: text,
      customClass: {
        confirmButton: 'swal2-confirm-custom'
      },
      buttonsStyling: false
    })
  }

  const showError = (title: string, text?: string) => {
    return Swal.fire({
      icon: 'error',
      title: title,
      text: text,
      customClass: {
        confirmButton: 'swal2-confirm-custom'
      },
      buttonsStyling: false
    })
  }

  const showInfo = (title: string, text?: string) => {
    return Swal.fire({
      icon: 'info',
      title: title,
      text: text,
      customClass: {
        confirmButton: 'swal2-confirm-custom'
      },
      buttonsStyling: false
    })
  }

  return {
    showToast,
    showConfirm,
    showSuccess,
    showError,
    showInfo,
    Swal // Export raw Swal for custom usage
  }
}

