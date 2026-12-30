import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { i18n } from '@/i18n'
import api from '@/services/api'
import { optimizedApiService } from '@/services/optimizedApi'
import { CACHE_INVALIDATION_RULES } from '@/composables/useCache'
import { apiErrorMessage } from '@/composables/useFormErrors'
import { filterChips } from '@/composables/useListQuery'
import { confirmAction } from '@/composables/useSwal'
import { useToast } from '@/composables/useToast'

export type QueueCounts = {
  pending_teacher_approvals: number
  pending_payment_requests: number
  ungraded_essays: number
  draft_courses: number
}

const counts = ref<Partial<QueueCounts>>({})

export function useQueueCounts() {
  const refresh = async () => {
    try {
      counts.value = (await api.get('/dashboard/queue-counts')).data.data
    } catch {
      counts.value = {}
    }
  }
  const set = (next: Partial<QueueCounts>) => (counts.value = next)
  return { counts, refresh, set }
}

export const queueChanged = () => {
  optimizedApiService.invalidateCache([...CACHE_INVALIDATION_RULES.USER_UPDATED, ...CACHE_INVALIDATION_RULES.COURSE_UPDATED])
  if (Object.keys(counts.value).length) useQueueCounts().refresh()
}

export const REVIEW_CHIPS: Record<string, string> = { pending: 'chip-warning', approved: 'chip-success', rejected: 'chip-danger' }

export const pendingFirst = (params: Record<string, any>, status?: string) =>
  !status && params.sort_by === 'created_at' && params.sort_order === 'desc' ? { ...params, sort_by: 'pending' } : params

export function queueChips(filters: Record<string, string>, key: string, fallback: string, definitions: Parameters<typeof filterChips>[1]) {
  const chips = filterChips(filters, definitions).filter((chip) => chip.key !== key || filters[key] !== fallback)
  if (filters[key] === '' && definitions[key]) chips.unshift({ key, label: `${definitions[key][0]}: ${i18n.global.t('ui.all')}` })
  return chips
}

export function useQueueReview(options: {
  kind: 'teacher' | 'payment'
  name: (row: any) => string
  approve: (row: any) => Promise<unknown>
  reject: (row: any, reason: string) => Promise<unknown>
  bulk: (action: 'approve' | 'reject', ids: number[], reason?: string) => Promise<any>
  reload: () => Promise<void>
}) {
  const { t } = useI18n()
  const { showToast } = useToast()
  const busy = ref(false)
  const rejecting = ref<any[]>([])
  const rejectOpen = ref(false)
  const rejectTarget = computed(() =>
    rejecting.value.length === 1 ? options.name(rejecting.value[0]) : t('queues.selected_items', { count: rejecting.value.length }),
  )

  const run = async (rows: any[], action: 'approve' | 'reject', reason = '') => {
    busy.value = true
    try {
      if (rows.length === 1) {
        await (action === 'approve' ? options.approve(rows[0]) : options.reject(rows[0], reason))
        showToast(t(`queues.${action === 'approve' ? 'approved_named' : 'rejected_named'}`, { name: options.name(rows[0]) }), 'success')
      } else {
        const response = await options.bulk(action, rows.map((row) => row.id), reason || undefined)
        showToast(t(`queues.bulk_${action}_done`, { count: response.data.data.affected_count }), 'success')
      }
      queueChanged()
      await options.reload()
      return true
    } catch (err) {
      showToast(apiErrorMessage(err), 'error')
      return false
    } finally {
      busy.value = false
    }
  }

  const approve = async (rows: any[]) => {
    if (busy.value || !rows.length) return
    const name = rows.length === 1 ? options.name(rows[0]) : t('queues.selected_items', { count: rows.length })
    const result = await confirmAction({
      title: t('queues.approve_title', { name }),
      text: t(`queues.${options.kind}_approve_text`),
      icon: 'question',
      confirmText: t(`queues.${options.kind}_approve`),
    })
    if (result.isConfirmed) await run(rows, 'approve')
  }

  const reject = (rows: any[]) => {
    if (busy.value || !rows.length) return
    rejecting.value = rows
    rejectOpen.value = true
  }

  const confirmReject = async (reason: string) => {
    if (await run(rejecting.value, 'reject', reason)) rejectOpen.value = false
  }

  return { busy, approve, reject, rejectOpen, rejectTarget, confirmReject }
}
