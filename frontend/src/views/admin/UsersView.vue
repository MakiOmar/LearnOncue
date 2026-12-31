<template>
  <div>
    <PageHeader :title="$t('users.title')" :subtitle="$t('users.manage_all_users')">
      <template #actions>
        <RowActions
          :label="$t('users.export_import')"
          :trigger-label="$t('users.export_import')"
          :trigger-icon="ArrowsUpDownIcon"
          :disabled="exporting"
          :actions="transferActions"
          class="max-sm:!flex-none"
        />
        <button type="button" class="btn-primary" @click="startCreate">
          <PlusIcon class="h-5 w-5" aria-hidden="true" />{{ $t('users.add_user') }}
        </button>
      </template>
    </PageHeader>

    <FilterBar
      v-model:search="search"
      :search-label="$t('users.search_users_placeholder')"
      :searching="loading"
      :chips="chips"
      :count="total"
      @clear="clear"
      @remove="removeFilter"
    >
      <FilterSelect v-model="filters.role" :label="$t('common.role')" :options="roleOptions" :all-label="$t('users.all_roles')" />
      <FilterSelect v-model="filters.status" :label="$t('common.status')" :options="statusOptions" :all-label="$t('users.all_statuses')" />
    </FilterBar>

    <DataTable
      v-model:selected="selected"
      v-model:sort="sort"
      :columns="columns"
      :rows="rows"
      :loading="loading"
      :error="error"
      selectable
      @retry="load"
    >
      <template v-if="selectedRows.length" #toolbar>
        <BulkBar :names="selectedRows.map((row) => row.name)" :total="rows.length" @clear="selected = []">
          <RowActions :label="$t('users.bulk_actions')" :trigger-label="$t('users.bulk_actions')" :disabled="busy" :actions="bulkActions" />
        </BulkBar>
      </template>
      <template #empty>
        <EmptyState
          :variant="filtered ? 'no-results' : 'empty'"
          :entity="$t('ui.entities.users')"
          :description="filtered ? undefined : $t('users.no_users_yet_description')"
          @clear="clear"
        >
          <template v-if="!filtered" #action>
            <button type="button" class="btn-secondary" @click="startCreate">{{ $t('users.add_user') }}</button>
          </template>
        </EmptyState>
      </template>
      <template #cell-name="{ row }">
        <div class="flex min-w-0 items-center gap-3">
          <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary-50 text-sm font-semibold text-primary-700" aria-hidden="true">
            {{ initial(row) }}
          </span>
          <div class="min-w-0">
            <p class="truncate font-medium text-slate-900">{{ row.name || $t('users.no_name') }}</p>
            <p class="truncate text-xs font-normal text-slate-600 md:hidden"><bdi dir="ltr">{{ row.email }}</bdi></p>
          </div>
        </div>
      </template>
      <template #cell-email="{ row }">
        <p class="hidden break-all text-slate-900 md:block"><bdi dir="ltr">{{ row.email }}</bdi></p>
        <p class="mt-0.5 flex items-center gap-1 text-xs text-slate-600">
          <CheckBadgeIcon v-if="row.email_verified_at" class="h-4 w-4 text-emerald-600" aria-hidden="true" />
          {{ row.email_verified_at ? $t('users.email_verified') : $t('users.email_unverified') }}
        </p>
      </template>
      <template #cell-role="{ row }"><span class="chip chip-neutral">{{ roleLabel(row.role) }}</span></template>
      <template #cell-status="{ row }"><StatusChip :active="!!row.is_active" /></template>
      <template #cell-created_at="{ row }">
        <span :title="formatAbsoluteDate(row.created_at)">{{ formatDate(row.created_at) }}</span>
      </template>
      <template #actions="{ row }"><RowActions :label="row.name" :actions="actionsFor(row)" /></template>
      <template #footer><Pagination v-model:page="page" v-model:per-page="perPage" :last-page="lastPage" /></template>
    </DataTable>

    <BaseDialog :model-value="!!viewing" :title="$t('users.user_details')" @update:model-value="viewing = null">
      <template v-if="viewing">
        <div class="flex items-center gap-4">
          <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-primary-50 text-lg font-semibold text-primary-700" aria-hidden="true">
            {{ initial(viewing) }}
          </span>
          <div class="min-w-0">
            <p class="text-lg font-semibold text-slate-900">{{ viewing.name }}</p>
            <p class="break-all text-sm text-slate-600"><bdi dir="ltr">{{ viewing.email }}</bdi></p>
          </div>
        </div>
        <dl class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div>
            <dt class="text-xs text-slate-600">{{ $t('common.phone') }}</dt>
            <dd class="mt-1 text-sm"><bdi dir="ltr">{{ viewing.phone || '—' }}</bdi></dd>
          </div>
          <div>
            <dt class="text-xs text-slate-600">{{ $t('common.role') }}</dt>
            <dd class="mt-1"><span class="chip chip-neutral">{{ roleLabel(viewing.role) }}</span></dd>
          </div>
          <div>
            <dt class="text-xs text-slate-600">{{ $t('users.account_status') }}</dt>
            <dd class="mt-1"><StatusChip :active="!!viewing.is_active" /></dd>
          </div>
          <div>
            <dt class="text-xs text-slate-600">{{ $t('common.email') }}</dt>
            <dd class="mt-1 text-sm">{{ viewing.email_verified_at ? $t('users.email_verified') : $t('users.email_unverified') }}</dd>
          </div>
          <div>
            <dt class="text-xs text-slate-600">{{ $t('users.joined_date') }}</dt>
            <dd class="mt-1 text-sm">{{ formatAbsoluteDate(viewing.created_at) }}</dd>
          </div>
          <div v-if="isTeacher(viewing)">
            <dt class="text-xs text-slate-600">{{ $t('users.approval_status') }}</dt>
            <dd class="mt-1 text-sm">{{ $t(`users.approval_${viewing.approval_status || 'approved'}`) }}</dd>
          </div>
          <div v-if="viewing.educational_stages?.length">
            <dt class="text-xs text-slate-600">{{ $t('users.stages') }}</dt>
            <dd class="mt-1 text-sm">{{ names(viewing.educational_stages) }}</dd>
          </div>
          <div v-if="viewing.subjects?.length">
            <dt class="text-xs text-slate-600">{{ $t('users.subjects') }}</dt>
            <dd class="mt-1 text-sm">{{ names(viewing.subjects) }}</dd>
          </div>
        </dl>
      </template>
      <template #footer>
        <button type="button" class="btn-secondary" @click="viewing = null">{{ $t('common.close') }}</button>
        <button type="button" class="btn-primary" @click="editFromDetails">{{ $t('common.edit') }}</button>
      </template>
    </BaseDialog>

    <FormDialog
      v-model="open"
      :title="editing ? $t('users.edit_user_title') : $t('users.create_new_user')"
      :subtitle="editing ? $t('users.edit_user_description') : $t('users.create_user_description')"
      :saving="saving"
      :errors="errors"
      @clear="clearError"
      @submit="save"
    >
      <div class="form-grid">
        <FormField v-slot="{ attrs }" name="name" :label="$t('users.full_name')" required :error="errors.name">
          <input v-model="form.name" v-bind="attrs" class="input-field" autocomplete="off" :placeholder="$t('users.name_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="email" :label="$t('common.email')" required :error="errors.email">
          <input v-model="form.email" v-bind="attrs" type="email" dir="ltr" class="input-field" autocomplete="off" :placeholder="$t('users.email_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="phone" :label="$t('common.phone')" :error="errors.phone">
          <input v-model="form.phone" v-bind="attrs" type="tel" dir="ltr" class="input-field" autocomplete="off" :placeholder="$t('users.phone_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="role" :label="$t('common.role')" required :error="errors.role">
          <select v-model="form.role" v-bind="attrs" class="form-select" :disabled="!!editing && isSelf(editing)">
            <option value="" disabled>{{ $t('users.select_role') }}</option>
            <option v-for="option in roleOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
        </FormField>
        <FormField v-if="!editing" v-slot="{ attrs }" name="password" :label="$t('common.password')" required :hint="$t('users.password_hint')" :error="errors.password">
          <input v-model="form.password" v-bind="attrs" type="password" dir="ltr" class="input-field" autocomplete="new-password" :placeholder="$t('users.password_placeholder')" />
        </FormField>
        <FormField v-if="form.role === 'student' || form.role === 'school_student'" v-slot="{ attrs }" name="educational_stage_id" :label="$t('users.stage')" :error="errors.educational_stage_id">
          <select v-model="form.educational_stage_id" v-bind="attrs" class="form-select" @change="form.level_id = ''">
            <option value="">{{ $t('users.stage') }}</option>
            <option v-for="stage in stages" :key="stage.id" :value="stage.id">{{ localizedName(stage) }}</option>
          </select>
        </FormField>
        <FormField v-if="form.role === 'student' || form.role === 'school_student'" v-slot="{ attrs }" name="level_id" :label="$t('users.level')" :error="errors.level_id">
          <select v-model="form.level_id" v-bind="attrs" class="form-select">
            <option value="">{{ $t('users.level') }}</option>
            <option v-for="level in levelsForStage" :key="level.id" :value="level.id">{{ localizedName(level) }}</option>
          </select>
        </FormField>
      </div>

      <section v-if="editing" class="border-t border-slate-200 pt-4">
        <h3 class="text-sm font-semibold text-slate-900">{{ $t('users.account_actions') }}</h3>
        <div v-if="pending" class="mt-3 rounded-control border border-slate-200 bg-slate-50 p-4" role="alertdialog" :aria-label="pending.title">
          <p class="text-sm font-semibold text-slate-900">{{ pending.title }}</p>
          <p class="mt-1 text-sm text-slate-600">{{ pending.text }}</p>
          <div class="mt-3 flex flex-wrap gap-2">
            <button ref="pendingCancel" type="button" class="btn-secondary" :disabled="busy" @click="pending = null">{{ $t('common.cancel') }}</button>
            <button type="button" :class="[pending.danger ? 'btn-danger' : 'btn-outline', { 'btn-loading': busy }]" :disabled="busy" @click="runPending">
              {{ pending.confirm }}
            </button>
          </div>
        </div>
        <div v-else class="mt-3 flex flex-wrap gap-2">
          <button type="button" class="btn-secondary" @click="confirmAndRun(resetAction(editing))">
            <KeyIcon class="h-5 w-5" aria-hidden="true" />{{ $t('users.reset_password') }}
          </button>
          <button v-if="editing.role === 'student' || editing.role === 'school_student'" type="button" class="btn-secondary" @click="confirmAndRun(resetSessionsAction(editing))">
            {{ $t('users.reset_sessions') }}
          </button>
          <button v-if="!isSelf(editing)" type="button" class="btn-secondary" @click="confirmAndRun(toggleAction(editing))">
            <component :is="editing.is_active ? NoSymbolIcon : CheckCircleIcon" class="h-5 w-5" aria-hidden="true" />
            {{ editing.is_active ? $t('users.deactivate') : $t('users.reactivate') }}
          </button>
        </div>
      </section>
    </FormDialog>

    <UserImportDialog v-model="importing" @imported="refresh" />
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import {
  ArrowDownTrayIcon,
  ArrowUpTrayIcon,
  ArrowsUpDownIcon,
  CheckBadgeIcon,
  CheckCircleIcon,
  EyeIcon,
  KeyIcon,
  NoSymbolIcon,
  PencilSquareIcon,
  PlusIcon,
  TrashIcon,
  XCircleIcon,
} from '@heroicons/vue/24/outline'
import UserImportDialog from '@/components/admin/UserImportDialog.vue'
import EmptyState from '@/components/EmptyState.vue'
import BaseDialog from '@/components/base/BaseDialog.vue'
import BulkBar from '@/components/base/BulkBar.vue'
import DataTable, { type Column } from '@/components/base/DataTable.vue'
import FilterBar from '@/components/base/FilterBar.vue'
import FilterSelect from '@/components/base/FilterSelect.vue'
import FormDialog from '@/components/base/FormDialog.vue'
import FormField from '@/components/base/FormField.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import Pagination from '@/components/base/Pagination.vue'
import RowActions, { type RowAction } from '@/components/base/RowActions.vue'
import StatusChip from '@/components/base/StatusChip.vue'
import { CACHE_INVALIDATION_RULES } from '@/composables/useCache'
import { apiErrorMessage, rules, useFormErrors } from '@/composables/useFormErrors'
import { filterChips, useListQuery } from '@/composables/useListQuery'
import { confirmAction, confirmDelete } from '@/composables/useSwal'
import { useToast } from '@/composables/useToast'
import { ASSIGNABLE_ROLES } from '@/constants/roles'
import api, { educationalStagesAPI, levelsAPI, usersAPI } from '@/services/api'
import { optimizedApiService } from '@/services/optimizedApi'
import { useAuthStore } from '@/stores/auth'
import { downloadBlob } from '@/utils/csv'
import { formatAbsoluteDate, formatDate, localizedName } from '@/utils/format'

type AccountAction = { title: string; text: string; confirm: string; danger?: boolean; run: () => Promise<void> }
type BulkAction = 'verify' | 'unverify' | 'activate' | 'deactivate' | 'delete'

const { t, locale } = useI18n()
const { showToast } = useToast()
const auth = useAuthStore()

const { search, filters, page, perPage, sort, rows, total, lastPage, loading, error, selected, selectedRows, filtered, load, clear, removeFilter, filterParams } =
  useListQuery({
    filters: { role: '', status: '' },
    fetch: usersAPI.getAll,
    sortable: ['name', 'email', 'role', 'created_at'],
  })

const refresh = () => {
  optimizedApiService.invalidateCache([...CACHE_INVALIDATION_RULES.USER_UPDATED])
  return load()
}

const roleLabel = (role: string) => {
  if (!role) return t('users.no_role')
  if (role === 'teacher') return t('users.platform_teacher')
  if (role === 'student') return t('users.platform_student')
  return t(`users.${role}`)
}
const roleOptions = computed(() => ASSIGNABLE_ROLES.map((role) => ({ value: role, label: roleLabel(role) })))
const statusOptions = computed(() => [
  { value: 'active', label: t('common.active') },
  { value: 'inactive', label: t('common.inactive') },
  { value: 'unverified', label: t('users.email_unverified') },
])
const chips = computed(() =>
  filterChips(filters, { role: [t('common.role'), roleOptions.value], status: [t('common.status'), statusOptions.value] }),
)

const columns = computed<Column[]>(() => [
  { key: 'name', label: t('common.user'), sortable: true },
  { key: 'email', label: t('common.email'), sortable: true },
  { key: 'role', label: t('common.role'), sortable: true },
  { key: 'status', label: t('common.status') },
  { key: 'created_at', label: t('users.joined_date'), sortable: true, hideBelowLg: true },
])

const initial = (user: any) => (user.name || user.email || '?').trim().charAt(0).toUpperCase()
const names = (items: any[]) => items.map((item) => localizedName(item)).join(locale.value === 'ar' ? '، ' : ', ')
const isSelf = (user: any) => user.id === auth.user?.id
const isTeacher = (user: any) => ['teacher', 'school_teacher'].includes(user.role)

const viewing = ref<any>(null)
const open = ref(false)
const editing = ref<any>(null)
const saving = ref(false)
const busy = ref(false)
const importing = ref(false)
const exporting = ref(false)
const pending = ref<AccountAction | null>(null)
const pendingCancel = ref<HTMLButtonElement | null>(null)
const blank = () => ({ name: '', email: '', phone: '', role: '', password: '', educational_stage_id: '' as number | '', level_id: '' as number | '' })
const form = ref(blank())
const stages = ref<any[]>([])
const levels = ref<any[]>([])
const levelsForStage = computed(() => levels.value.filter((level) => !form.value.educational_stage_id || Number(level.educational_stage_id) === Number(form.value.educational_stage_id)))
const { errors, validate, clearError, applyServerErrors } = useFormErrors()

const startCreate = () => {
  editing.value = null
  form.value = blank()
  pending.value = null
  clearError()
  open.value = true
}

const startEdit = (user: any) => {
  editing.value = user
  form.value = { name: user.name || '', email: user.email || '', phone: user.phone || '', role: user.role || '', password: '', educational_stage_id: user.educational_stage_id || '', level_id: user.level_id || '' }
  pending.value = null
  clearError()
  open.value = true
}

const editFromDetails = () => {
  const user = viewing.value
  viewing.value = null
  startEdit(user)
}

const save = async () => {
  if (saving.value) return
  const valid = validate(form.value, {
    name: [rules.required, rules.maxLength(255)],
    email: [rules.required, rules.email, rules.maxLength(255)],
    phone: [rules.phone],
    role: [rules.required],
    ...(editing.value ? {} : { password: [rules.required, rules.minLength(8, 'validation.password_min')] }),
  })
  if (!valid) return
  saving.value = true
  try {
    const { password, educational_stage_id, level_id, ...data } = form.value
    const payload = {
      ...data,
      ...(form.value.role === 'student' || form.value.role === 'school_student'
        ? { educational_stage_id: educational_stage_id || null, level_id: level_id || null }
        : {}),
    }
    if (editing.value) await optimizedApiService.users.update(editing.value.id, payload)
    else await optimizedApiService.users.create({ ...payload, password })
    showToast(t('ui.saved', { name: data.name }), 'success')
    open.value = false
    await load()
  } catch (err) {
    if (!applyServerErrors(err)) showToast(apiErrorMessage(err), 'error')
  } finally {
    saving.value = false
  }
}

const perform = async (request: () => Promise<any>, message: string, reload = true) => {
  busy.value = true
  try {
    await request()
    showToast(message, 'success')
    if (reload) await refresh()
  } catch (err) {
    showToast(apiErrorMessage(err), 'error')
  } finally {
    busy.value = false
  }
}

const resetSessionsAction = (user: any): AccountAction => ({
  title: t('users.reset_sessions'),
  text: t('users.reset_sessions_text'),
  confirm: t('users.reset_sessions'),
  run: () => perform(() => api.post(`/admin/users/${user.id}/reset-sessions`), t('users.reset_sessions_done'), false),
})

const resetAction = (user: any): AccountAction => ({
  title: t('users.reset_confirm', { name: user.name }),
  text: t('users.reset_warning', { email: user.email }),
  confirm: t('users.reset_password'),
  run: () => perform(() => usersAPI.sendPasswordReset(user.id), t('users.reset_sent', { email: user.email }), false),
})

const toggleAction = (user: any): AccountAction => {
  const active = !!user.is_active
  return {
    title: t(active ? 'users.deactivate_confirm' : 'users.reactivate_confirm', { name: user.name }),
    text: t(active ? 'users.deactivate_warning' : 'users.reactivate_warning'),
    confirm: t(active ? 'users.deactivate' : 'users.reactivate'),
    danger: active,
    run: () =>
      perform(async () => {
        await (active ? usersAPI.deactivate(user.id) : usersAPI.activate(user.id))
        if (editing.value?.id === user.id) editing.value = { ...editing.value, is_active: !active }
      }, t(active ? 'users.deactivated' : 'users.reactivated', { name: user.name })),
  }
}

const ask = async (action: AccountAction) => {
  pending.value = action
  await nextTick()
  pendingCancel.value?.focus()
}
const runPending = async () => {
  await pending.value?.run()
  pending.value = null
}
const confirmAndRun = async (action: AccountAction) => {
  const result = await confirmAction({
    title: action.title,
    text: action.text,
    confirmText: action.confirm,
    confirmColor: action.danger ? 'red' : 'blue',
  })
  if (result.isConfirmed) await action.run()
}

const toggleVerified = (user: any) =>
  user.email_verified_at
    ? perform(() => usersAPI.unverify(user.id), t('users.user_unverified'))
    : perform(() => usersAPI.verify(user.id), t('users.user_verified'))

const remove = async (user: any) => {
  if (!(await confirmDelete(`${user.name} (${user.email})`, t('users.delete_user_warning')))) return
  await perform(() => optimizedApiService.users.delete(user.id), t('ui.deleted', { name: user.name }))
}

const actionsFor = (user: any): RowAction[] => [
  { key: 'edit', label: t('common.edit'), icon: PencilSquareIcon, onSelect: () => startEdit(user) },
  { key: 'view', label: t('ui.view'), icon: EyeIcon, onSelect: () => (viewing.value = user) },
  {
    key: 'verify',
    label: user.email_verified_at ? t('users.mark_unverified') : t('users.mark_verified'),
    icon: user.email_verified_at ? XCircleIcon : CheckBadgeIcon,
    onSelect: () => toggleVerified(user),
  },
  { key: 'reset', label: t('users.reset_password'), icon: KeyIcon, onSelect: () => confirmAndRun(resetAction(user)) },
  {
    key: 'sessions',
    label: t('users.reset_sessions'),
    icon: KeyIcon,
    hidden: user.role !== 'student' && user.role !== 'school_student',
    onSelect: () => confirmAndRun(resetSessionsAction(user)),
  },
  {
    key: 'toggle',
    label: user.is_active ? t('users.deactivate') : t('users.reactivate'),
    icon: user.is_active ? NoSymbolIcon : CheckCircleIcon,
    hidden: isSelf(user),
    onSelect: () => confirmAndRun(toggleAction(user)),
  },
  { key: 'delete', label: t('common.delete'), icon: TrashIcon, danger: true, hidden: isSelf(user), onSelect: () => remove(user) },
]

const bulk = async (action: BulkAction) => {
  const targets = selectedRows.value
  if (!targets.length || busy.value) return
  const ids = targets.map((row) => row.id)
  const listed = targets.map((row) => row.name).join(locale.value === 'ar' ? '، ' : ', ')
  if (action !== 'activate') {
    const result = await confirmAction({
      title: t(action === 'delete' ? 'users.delete_selected_confirm' : `users.bulk_${action}_confirm`, { count: ids.length }),
      text: action === 'delete' ? `${listed}. ${t('users.delete_selected_warning')}` : listed,
      confirmText: action === 'delete' ? undefined : t('common.confirm'),
      confirmColor: action === 'delete' ? 'red' : action === 'deactivate' ? 'warning' : 'blue',
    })
    if (!result.isConfirmed) return
  }
  busy.value = true
  try {
    const response = await usersAPI.bulkOperations({ action, user_ids: ids })
    showToast(t(`users.bulk_${action}_success`, { count: response.data.data.affected_count }), 'success')
    await refresh()
  } catch (err) {
    showToast(apiErrorMessage(err), 'error')
  } finally {
    busy.value = false
  }
}

onMounted(async () => {
  try {
    const [stageResponse, levelResponse] = await Promise.all([educationalStagesAPI.getAll(), levelsAPI.getAll()])
    stages.value = stageResponse.data?.data?.data || stageResponse.data?.data || []
    levels.value = levelResponse.data?.data?.data || levelResponse.data?.data || []
  } catch {
    stages.value = []
    levels.value = []
  }
})

const exportUsers = async (ids?: number[]) => {
  exporting.value = true
  try {
    const response = await usersAPI.export(ids ? { ids } : { filters: filterParams() })
    downloadBlob(response.data, `users-${new Date().toISOString().slice(0, 10)}.csv`)
    showToast(t('users.export_success'), 'success')
  } catch (err) {
    showToast(apiErrorMessage(err, t('users.error_exporting')), 'error')
  } finally {
    exporting.value = false
  }
}

const bulkActions = computed<RowAction[]>(() => [
  { key: 'activate', label: t('users.activate_selected'), icon: CheckCircleIcon, onSelect: () => bulk('activate') },
  { key: 'deactivate', label: t('users.deactivate_selected'), icon: NoSymbolIcon, onSelect: () => bulk('deactivate') },
  { key: 'verify', label: t('users.mark_verified'), icon: CheckBadgeIcon, onSelect: () => bulk('verify') },
  { key: 'unverify', label: t('users.mark_unverified'), icon: XCircleIcon, onSelect: () => bulk('unverify') },
  { key: 'export', label: t('users.export_selected'), icon: ArrowDownTrayIcon, onSelect: () => exportUsers(selectedRows.value.map((row) => row.id)) },
  { key: 'delete', label: t('users.delete_selected'), icon: TrashIcon, danger: true, onSelect: () => bulk('delete') },
])

const transferActions = computed<RowAction[]>(() => [
  { key: 'export', label: t('users.export_users'), icon: ArrowDownTrayIcon, onSelect: () => exportUsers() },
  { key: 'import', label: t('users.import_users'), icon: ArrowUpTrayIcon, onSelect: () => (importing.value = true) },
])
</script>
