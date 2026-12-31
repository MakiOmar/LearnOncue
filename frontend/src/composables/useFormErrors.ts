import { computed, nextTick, ref } from 'vue'
import { i18n } from '@/i18n'

export type Rule = (value: any, values: Record<string, any>) => string | undefined

const t = (key: string, params: Record<string, unknown> = {}) => i18n.global.t(key, params)
const isEmpty = (value: any) => value === null || value === undefined || String(value).trim() === ''

export const rules = {
  required: (value: any) => (isEmpty(value) ? t('validation.required') : undefined),
  email: (value: any) => (!isEmpty(value) && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(value).trim()) ? t('validation.email') : undefined),
  minLength: (min: number, key = 'validation.min_length'): Rule => (value) =>
    !isEmpty(value) && String(value).length < min ? t(key, { min }) : undefined,
  maxLength: (max: number): Rule => (value) =>
    !isEmpty(value) && String(value).length > max ? t('validation.max_length', { max }) : undefined,
  min: (min: number): Rule => (value) =>
    !isEmpty(value) && (Number.isNaN(Number(value)) || Number(value) < min) ? t('validation.min_value', { min }) : undefined,
  integer: (value: any) => (!isEmpty(value) && !Number.isInteger(Number(value)) ? t('validation.integer') : undefined),
  phone: (value: any) => (!isEmpty(value) && !/^\+?[\d\s()-]{6,20}$/.test(String(value)) ? t('validation.phone_format') : undefined),
  matches: (other: string, key = 'validation.password_match'): Rule => (value, values) =>
    value !== values[other] ? t(key) : undefined,
}

export function apiErrorMessage(error: any, fallback = t('ui.generic_error')): string {
  const status = error?.response?.status
  if (!error?.response) return error?.code === 'ERR_NETWORK' || error?.code === 'ECONNABORTED' ? t('ui.network_error') : fallback
  if (status === 429) return t('ui.too_many_requests')
  if (status === 403) return t('ui.forbidden')
  if (status === 404) return t('ui.not_found')
  if (status >= 500) return fallback
  const errors = error.response.data?.errors
  const first = errors && Object.values(errors)[0]
  if (Array.isArray(first) && first[0]) return String(first[0])
  if (error.response.data?.message) return String(error.response.data.message)
  return fallback
}

export function useFormErrors() {
  const errors = ref<Record<string, string>>({})
  const hasErrors = computed(() => Object.values(errors.value).some(Boolean))

  const focusFirst = async () => {
    await nextTick()
    const scope = document.querySelector('[role="dialog"]') || document
    scope.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus()
  }

  const setErrors = (next: Record<string, string | string[]>) => {
    const mapped: Record<string, string> = {}
    for (const [field, message] of Object.entries(next || {})) {
      const key = field.split('.')[0]
      mapped[key] ??= Array.isArray(message) ? message[0] : message
    }
    errors.value = mapped
    focusFirst()
  }

  const clearError = (field?: string) => {
    if (!field) {
      errors.value = {}
      return
    }
    const { [field]: _removed, ...rest } = errors.value
    errors.value = rest
  }

  const validate = (values: Record<string, any>, schema: Record<string, Rule[]>) => {
    const next: Record<string, string> = {}
    for (const [field, fieldRules] of Object.entries(schema)) {
      for (const rule of fieldRules) {
        const message = rule(values[field], values)
        if (message) {
          next[field] = message
          break
        }
      }
    }
    errors.value = next
    if (Object.keys(next).length) {
      focusFirst()
      return false
    }
    return true
  }

  const applyServerErrors = (error: any) => {
    const serverErrors = error?.response?.data?.errors
    if (error?.response?.status !== 422 || !serverErrors || !Object.keys(serverErrors).length) return false
    setErrors(serverErrors)
    return true
  }

  return { errors, hasErrors, setErrors, clearError, validate, applyServerErrors, focusFirst }
}
