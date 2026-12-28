import { computed, onMounted, ref, type Ref } from 'vue'
import { i18n } from '@/i18n'
import { apiErrorMessage, useFormErrors, type Rule } from '@/composables/useFormErrors'
import { confirmDelete } from '@/composables/useSwal'
import { useToast } from '@/composables/useToast'
import { localizedName } from '@/utils/format'

const t = (key: string, params: Record<string, unknown> = {}) => i18n.global.t(key, params)

export const listFrom = (response: any): any[] => {
  const data = response?.data?.data?.data ?? response?.data?.data ?? response?.data
  return Array.isArray(data) ? data : []
}

export const matchesSearch = (record: any, query: string, fields = ['name', 'description', 'code']) => {
  const needle = query.trim().toLowerCase()
  if (!needle) return true
  if (fields.some((field) => String(record[field] ?? '').toLowerCase().includes(needle))) return true
  const translations = record?.translations
  if (!translations || typeof translations !== 'object') return false
  return Object.values(translations).some((localeFields) =>
    localeFields && typeof localeFields === 'object'
      ? Object.values(localeFields as Record<string, unknown>).some((value) => String(value ?? '').toLowerCase().includes(needle))
      : false,
  )
}

export const relationIds = (items?: any[]) => (items || []).map((item) => item.id)
export const requiredIds = (items?: any[]) => (items || []).filter((item) => item.pivot?.is_required).map((item) => item.id)
export const toOptions = (items: any[]) => items.map((item) => ({ value: item.id, label: localizedName(item) }))

type Api = {
  getAll: () => Promise<any>
  create: (data: any) => Promise<any>
  update: (id: number, data: any) => Promise<any>
  delete: (id: number) => Promise<any>
}

export function useReferenceCrud<F extends Record<string, any>>(options: {
  api: Api
  blank: () => F
  toForm: (record: any) => F
  schema: Record<string, Rule[]>
  toPayload?: (form: F) => any
  beforeSave?: (form: F) => Promise<Record<string, string> | void>
  deleteText?: string
  deleteError?: string
}) {
  const { showToast } = useToast()
  const formErrors = useFormErrors()
  const rows = ref<any[]>([])
  const loading = ref(true)
  const loadError = ref(false)
  const search = ref('')
  const open = ref(false)
  const saving = ref(false)
  const editing = ref<any>(null)
  const form = ref(options.blank()) as Ref<F>

  const load = async () => {
    loading.value = true
    loadError.value = false
    try {
      rows.value = listFrom(await options.api.getAll())
    } catch {
      loadError.value = true
    } finally {
      loading.value = false
    }
  }

  const startCreate = () => {
    editing.value = null
    form.value = options.blank()
    formErrors.clearError()
    open.value = true
  }

  const startEdit = (record: any) => {
    editing.value = record
    form.value = options.toForm(record)
    formErrors.clearError()
    open.value = true
  }

  const save = async () => {
    if (saving.value || !formErrors.validate(form.value, options.schema)) return
    saving.value = true
    try {
      const extra = await options.beforeSave?.(form.value)
      if (extra && Object.keys(extra).length) {
        formErrors.setErrors(extra)
        return
      }
      const payload = options.toPayload ? options.toPayload(form.value) : form.value
      const response = editing.value ? await options.api.update(editing.value.id, payload) : await options.api.create(payload)
      showToast(t('ui.saved', { name: localizedName(response.data?.data || form.value) }), 'success')
      open.value = false
      await load()
    } catch (error) {
      if (!formErrors.applyServerErrors(error)) showToast(apiErrorMessage(error), 'error')
    } finally {
      saving.value = false
    }
  }

  const remove = async (record: any) => {
    const name = localizedName(record)
    if (!(await confirmDelete(name, options.deleteText))) return
    try {
      await options.api.delete(record.id)
      rows.value = rows.value.filter((row) => row.id !== record.id)
      showToast(t('ui.deleted', { name }), 'success')
    } catch (error: any) {
      const status = error?.response?.status
      showToast(status === 400 || status === 422 ? options.deleteError || t('ui.in_use') : apiErrorMessage(error), 'error')
    }
  }

  const count = computed(() => (loading.value && !rows.value.length ? null : rows.value.length))

  onMounted(load)

  return { rows, loading, loadError, search, open, saving, editing, form, load, startCreate, startEdit, save, remove, count, ...formErrors }
}

export function useLookup(fetcher: () => Promise<any>) {
  const items = ref<any[]>([])
  const load = async () => {
    try {
      items.value = listFrom(await fetcher())
    } catch (error) {
      useToast().showToast(apiErrorMessage(error, t('ui.load_error')), 'error')
    }
  }
  onMounted(load)
  return { items, load }
}
