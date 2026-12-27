import { i18n } from '@/i18n'

type Control = HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement

const t = (key: string, params: Record<string, unknown> = {}) => i18n.global.t(key, params)
const messages = new WeakMap<Control, HTMLElement>()
let counter = 0
let pendingForm: HTMLFormElement | null = null

function messageFor(control: Control) {
  const state = control.validity
  const input = control as HTMLInputElement
  if (state.valueMissing) return t('validation.required')
  if (state.typeMismatch) return t(input.type === 'email' ? 'validation.email' : input.type === 'url' ? 'validation.url_format' : 'validation.invalid')
  if (state.tooShort) return t(input.type === 'password' ? 'validation.password_min' : 'validation.min_length', { min: input.minLength })
  if (state.tooLong) return t('validation.max_length', { max: input.maxLength })
  if (state.rangeUnderflow) return t('validation.min_value', { min: input.min })
  if (state.rangeOverflow) return t('validation.max_value', { max: input.max })
  if (state.badInput) return t('validation.numeric')
  if (state.customError) return control.validationMessage
  return t('validation.invalid')
}

function clear(control: Control) {
  const message = messages.get(control)
  if (!message) return
  message.remove()
  messages.delete(control)
  control.removeAttribute('aria-invalid')
  const rest = (control.getAttribute('aria-describedby') || '').split(' ').filter((id) => id && id !== message.id)
  if (rest.length) control.setAttribute('aria-describedby', rest.join(' '))
  else control.removeAttribute('aria-describedby')
}

function show(control: Control) {
  let message = messages.get(control)
  if (!message?.isConnected) {
    message = document.createElement('p')
    message.id = `native-error-${++counter}`
    message.className = 'form-error'
    control.insertAdjacentElement('afterend', message)
    messages.set(control, message)
    const described = control.getAttribute('aria-describedby')
    control.setAttribute('aria-describedby', described ? `${described} ${message.id}` : message.id)
  }
  message.textContent = messageFor(control)
  control.setAttribute('aria-invalid', 'true')
}

export function installNativeValidation() {
  document.addEventListener(
    'invalid',
    (event) => {
      const control = event.target as Control
      if (!control.form || control.closest('.swal2-container')) return
      event.preventDefault()
      show(control)
      if (pendingForm !== control.form) {
        pendingForm = control.form
        control.focus()
        queueMicrotask(() => (pendingForm = null))
      }
    },
    true,
  )

  const recheck = (event: Event) => {
    const control = event.target as Control
    if (!messages.has(control)) return
    if (control.validity.valid) clear(control)
    else show(control)
  }
  document.addEventListener('input', recheck, true)
  document.addEventListener('change', recheck, true)
}
