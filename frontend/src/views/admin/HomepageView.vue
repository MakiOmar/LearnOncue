<template>
  <div>
    <PageHeader :title="$t('homepage.title')" :subtitle="$t('homepage.subtitle')" />

    <p v-if="loadError" class="text-red-600 mb-4">{{ $t('common.load_error') }}</p>

    <div class="grid gap-6 lg:grid-cols-[minmax(16rem,22rem)_1fr]">
      <aside class="card p-4 space-y-3 h-fit">
        <div class="flex flex-wrap gap-2">
          <button
            v-for="type in addableTypes"
            :key="type.type"
            type="button"
            class="btn-secondary text-sm"
            @click="createSection(type.type)"
          >
            + {{ type.label }}
          </button>
        </div>
        <ul class="space-y-2">
          <li
            v-for="(row, index) in sections"
            :key="row.id"
            class="rounded-lg border p-3 cursor-pointer transition"
            :class="selectedId === row.id ? 'border-teal-500 bg-teal-50' : 'border-slate-200 hover:border-slate-300'"
            @click="selectSection(row.id)"
          >
            <div class="flex items-center justify-between gap-2">
              <span class="font-medium">{{ row.type_meta?.label || row.type }}</span>
              <span class="flex gap-1" @click.stop>
                <button type="button" class="btn-icon text-xs" :disabled="index === 0" :aria-label="$t('homepage.move_up')" @click="moveSection(index, -1)">↑</button>
                <button type="button" class="btn-icon text-xs" :disabled="index === sections.length - 1" :aria-label="$t('homepage.move_down')" @click="moveSection(index, 1)">↓</button>
              </span>
              <CheckboxField
                :model-value="row.is_visible"
                name="visibility"
                :label="$t('common.active')"
                @update:model-value="(v: boolean) => toggleVisibility(row, v)"
              />
            </div>
            <p class="text-xs text-slate-500 mt-1">{{ row.key }} · {{ $t('homepage.order') }} {{ row.sort_order }}</p>
            <p v-if="localeStatusLine(row)" class="text-xs mt-1" :class="localeStatusLine(row)?.visible ? 'text-teal-700' : 'text-amber-800'">
              {{ localeStatusLine(row)?.text }}
            </p>
          </li>
        </ul>
        <button type="button" class="btn-secondary w-full" :disabled="savingOrder" @click="saveOrder">
          {{ $t('homepage.save_order') }}
        </button>
      </aside>

      <section v-if="detail" class="card p-6 space-y-6">
        <div class="flex flex-wrap items-center gap-3">
          <EditableLocaleSwitcher v-model="selectedLocale" :languages="activeLanguages" :aria-label="$t('homepage.content_language')" />
          <button type="button" class="btn-primary" :disabled="saving" @click="saveLocale">
            {{ $t('common.save') }}
          </button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <div v-for="fieldKey in sectionFieldKeys" :key="fieldKey">
            <label class="form-label">{{ fieldLabel('field', fieldKey) }}</label>
            <textarea
              v-if="multilineFields.includes(fieldKey)"
              v-model="currentFields[fieldKey]"
              class="input-field"
              :rows="fieldKey === 'body' ? 4 : 2"
              :dir="selectedLanguage?.is_rtl ? 'rtl' : 'ltr'"
            />
            <input
              v-else
              v-model="currentFields[fieldKey]"
              class="input-field"
              :dir="selectedLanguage?.is_rtl ? 'rtl' : 'ltr'"
            />
          </div>
          <div v-for="cfgKey in sectionConfigFieldKeys" :key="`cfg-${cfgKey}`" class="sm:col-span-2">
            <SettingsImageField
              v-if="cfgKey === 'image_url'"
              v-model="sectionConfig[cfgKey]"
              :label="fieldLabel('config', cfgKey)"
            />
            <template v-else-if="cfgKey.endsWith('_button_route')">
              <label class="form-label">{{ fieldLabel('config', cfgKey) }}</label>
              <input
                v-model.trim="sectionConfig[cfgKey]"
                class="input-field"
                dir="ltr"
                type="text"
                :placeholder="cfgKey === 'secondary_button_route' ? '/register' : detail.type === 'teachers' ? '/teachers' : '/courses'"
              />
            </template>
            <template v-else>
              <label class="form-label">{{ $t(`homepage.config_${cfgKey}`, cfgKey) }}</label>
              <input v-model="sectionConfig[cfgKey]" class="input-field" dir="ltr" type="url" :placeholder="$t('homepage.video_url_placeholder')" />
            </template>
          </div>
        </div>

        <div v-if="recordType" class="space-y-3 border-t pt-4">
          <h3 class="font-semibold">{{ $t('homepage.record_selection') }}</h3>
          <div class="flex flex-wrap gap-4">
            <label class="inline-flex items-center gap-2">
              <input v-model="selectionMode" type="radio" value="manual" />
              {{ $t('homepage.selection_manual') }}
            </label>
            <label class="inline-flex items-center gap-2">
              <input v-model="selectionMode" type="radio" value="auto" />
              {{ $t('homepage.selection_auto') }}
            </label>
          </div>
          <div v-if="selectionMode === 'auto'" class="flex flex-wrap gap-3 items-end">
            <div>
              <label class="form-label">{{ $t('homepage.auto_limit') }}</label>
              <input v-model.number="selectionLimit" type="number" min="1" class="input-field w-28" />
            </div>
            <CheckboxField
              v-if="detail.type === 'subjects'"
              v-model="publishedOnly"
              name="published_only"
              :label="$t('homepage.published_only')"
            />
          </div>
          <div v-else class="space-y-2">
            <label class="form-label">{{ $t('homepage.pick_records') }}</label>
            <select v-model="recordPickId" class="input-field max-w-md" @change="addRecordId">
              <option value="">{{ $t('homepage.choose_record') }}</option>
              <option v-for="opt in recordOptions" :key="opt.id" :value="String(opt.id)">{{ opt.label }}</option>
            </select>
            <ul class="space-y-1">
              <li v-for="(id, idx) in manualRecordIds" :key="id" class="flex items-center gap-2 text-sm">
                <span class="tabular-nums text-slate-500">{{ idx + 1 }}.</span>
                <span>{{ recordLabel(id) }}</span>
                <button type="button" class="text-red-600 text-xs" @click="manualRecordIds.splice(idx, 1)">{{ $t('common.remove') }}</button>
              </li>
            </ul>
          </div>
        </div>

        <div v-if="hasItems" class="space-y-4 border-t pt-4">
          <div class="flex items-center justify-between">
            <h3 class="font-semibold">{{ $t('homepage.items') }}</h3>
            <button type="button" class="btn-secondary" @click="addItem">{{ $t('homepage.add_item') }}</button>
          </div>
          <div v-for="(item, index) in items" :key="item._key" class="rounded-lg border border-slate-200 p-4 space-y-3">
            <div class="flex flex-wrap gap-3 items-end">
              <div class="w-24">
                <label class="form-label">{{ $t('chrome.sort_order') }}</label>
                <input v-model.number="item.sort_order" type="number" min="0" class="input-field" />
              </div>
              <CheckboxField v-model="item.is_visible" name="item_visible" :label="$t('common.active')" />
              <button type="button" class="btn-icon text-red-600" :aria-label="$t('common.delete')" @click="items.splice(index, 1)">
                <TrashIcon class="h-5 w-5" />
              </button>
            </div>
            <div v-if="showItemIconPicker" class="grid gap-1">
              <label class="form-label">{{ $t('homepage.item_icon') }}</label>
              <select v-model="item.icon" class="input-field max-w-xs">
                <option value="">{{ $t('homepage.icon_default') }}</option>
                <option v-for="opt in featureIconOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
              </select>
            </div>
            <div v-for="fk in itemFieldKeys" :key="fk" class="grid gap-1">
              <label class="form-label">{{ $t(`homepage.item_${fk}`, fk) }}</label>
              <textarea
                v-model="item.translations[selectedLocale][fk]"
                rows="2"
                class="input-field"
                :dir="selectedLanguage?.is_rtl ? 'rtl' : 'ltr'"
              />
            </div>
          </div>
        </div>
      </section>

      <p v-else class="text-slate-600">{{ $t('homepage.select_section') }}</p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { TrashIcon } from '@heroicons/vue/24/outline'
import PageHeader from '@/components/base/PageHeader.vue'
import SettingsImageField from '@/components/settings/SettingsImageField.vue'
import CheckboxField from '@/components/base/CheckboxField.vue'
import EditableLocaleSwitcher from '@/components/base/EditableLocaleSwitcher.vue'
import { coursesAPI, educationalStagesAPI, homepageAPI, usersAPI } from '@/services/api'
import { useEditableContentLocale } from '@/composables/useEditableContentLocale'
import { useToast } from '@/composables/useToast'
import { apiErrorMessage } from '@/composables/useFormErrors'
import { localizedName } from '@/utils/format'

type SectionRow = {
  id: number
  key: string
  type: string
  sort_order: number
  is_visible: boolean
  locale_status: Record<string, { visible: boolean; reason: string | null }>
  type_meta: { label: string; section_fields: string[]; item_fields: string[]; has_items: boolean; record_type: string | null }
}

type ItemForm = {
  _key: string
  id?: number
  sort_order: number
  is_visible: boolean
  icon?: string
  translations: Record<string, Record<string, string>>
}

const { t, te } = useI18n()
const { showToast } = useToast()
const {
  selectedLocale,
  selectedLanguage,
  activeLanguages,
  init: initLocales,
} = useEditableContentLocale({ syncQueryLang: true })

const sections = ref<SectionRow[]>([])
const addableTypes = ref<{ type: string; label: string }[]>([])
const selectedId = ref<number | null>(null)
const detail = ref<Record<string, any> | null>(null)
const currentFields = ref<Record<string, string>>({})
const items = ref<ItemForm[]>([])
const loadError = ref(false)
const saving = ref(false)
const savingOrder = ref(false)

const selectionMode = ref<'manual' | 'auto'>('manual')
const manualRecordIds = ref<number[]>([])
const selectionLimit = ref(6)
const publishedOnly = ref(true)
const recordPickId = ref('')

const stageOptions = ref<{ id: number; label: string }[]>([])
const teacherOptions = ref<{ id: number; label: string }[]>([])
const courseOptions = ref<{ id: number; label: string }[]>([])

const sectionFieldKeys = computed(() => detail.value?.type_meta?.section_fields ?? [])
const sectionConfigFieldKeys = computed(() => detail.value?.type_meta?.section_config_fields ?? [])
const itemFieldKeys = computed(() => detail.value?.type_meta?.item_fields ?? [])
const hasItems = computed(() => Boolean(detail.value?.type_meta?.has_items))
const showItemIconPicker = computed(() => Boolean(detail.value?.type_meta?.item_config_fields?.includes('icon')))
const multilineFields = ['title', 'subtitle', 'body']

function fieldLabel(kind: 'field' | 'config', key: string) {
  const specific = `homepage.${kind}_${detail.value?.type}_${key}`
  return te(specific) ? t(specific) : t(`homepage.${kind}_${key}`, key)
}

const recordType = computed(() => detail.value?.type_meta?.record_type as string | null)
const sectionConfig = ref<Record<string, string>>({})
const featureIconOptions = computed(() => [
  { value: 'play', label: t('homepage.icon_play') },
  { value: 'chart', label: t('homepage.icon_chart') },
  { value: 'document', label: t('homepage.icon_document') },
  { value: 'clipboard', label: t('homepage.icon_clipboard') },
])

const recordOptions = computed(() => {
  if (detail.value?.type === 'teachers') return teacherOptions.value
  if (detail.value?.type === 'stages') return stageOptions.value
  if (detail.value?.type === 'subjects') return courseOptions.value
  return []
})

function localeStatusLine(row: SectionRow) {
  const st = row.locale_status?.[selectedLocale.value]
  if (!st) return null
  if (st.visible) return { visible: true, text: t('homepage.status_visible') }
  if (st.reason === 'hidden') return { visible: false, text: t('homepage.status_hidden') }
  return { visible: false, text: t('homepage.status_no_content') }
}

function moveSection(index: number, delta: number) {
  const next = index + delta
  if (next < 0 || next >= sections.value.length) return
  const copy = [...sections.value]
  const [row] = copy.splice(index, 1)
  copy.splice(next, 0, row)
  sections.value = copy
}

function recordLabel(id: number) {
  return recordOptions.value.find((o) => o.id === id)?.label ?? String(id)
}

function blankItemTranslations(keys: string[]) {
  const locales: Record<string, Record<string, string>> = {}
  for (const lang of activeLanguages.value) {
    locales[lang.code] = Object.fromEntries(keys.map((k) => [k, '']))
  }
  return locales
}

async function loadIndex() {
  loadError.value = false
  try {
    const { data } = await homepageAPI.list()
    const body = data.data
    sections.value = body.sections
    addableTypes.value = body.addable_types.map((t: { type: string; label: string }) => ({ type: t.type, label: t.label }))
    if (!selectedId.value && sections.value.length) {
      await selectSection(sections.value[0].id)
    }
  } catch (e) {
    loadError.value = true
    showToast(apiErrorMessage(e), 'error')
  }
}

async function selectSection(id: number) {
  selectedId.value = id
  try {
    const { data } = await homepageAPI.show(id)
    detail.value = data.data
    hydrateEditor()
  } catch (e) {
    showToast(apiErrorMessage(e), 'error')
  }
}

function hydrateEditor() {
  if (!detail.value) return
  const tr = detail.value.translations?.[selectedLocale.value] ?? {}
  const keys = sectionFieldKeys.value as string[]
  currentFields.value = Object.fromEntries(keys.map((k) => [k, String(tr[k] ?? '')]))

  const cfgKeys = sectionConfigFieldKeys.value as string[]
  sectionConfig.value = Object.fromEntries(
    cfgKeys.map((k) => [k, String(detail.value?.config?.[k] ?? '')]),
  )

  const sel = detail.value.config?.selection
  selectionMode.value = sel?.mode === 'auto' ? 'auto' : 'manual'
  manualRecordIds.value = [...(sel?.record_ids ?? [])].map((x: number) => Number(x))
  selectionLimit.value = Number(sel?.limit ?? 6)
  publishedOnly.value = Boolean(sel?.filter?.published_only)

  const iKeys = itemFieldKeys.value as string[]
  items.value = (detail.value.items ?? []).map((item: any) => ({
    _key: `item-${item.id ?? Math.random()}`,
    id: item.id,
    sort_order: item.sort_order,
    is_visible: item.is_visible,
    icon: item.icon ?? '',
    translations: {
      ...blankItemTranslations(iKeys),
      ...Object.fromEntries(
        Object.entries(item.translations ?? {}).map(([loc, row]) => [
          loc,
          {
            ...Object.fromEntries(iKeys.map((k) => [k, ''])),
            ...(row as Record<string, string>),
          },
        ]),
      ),
    },
  }))
}

watch(selectedLocale, () => hydrateEditor())

async function toggleVisibility(row: SectionRow, visible: boolean) {
  try {
    await homepageAPI.update(row.id, { is_visible: visible })
    row.is_visible = visible
    await loadIndex()
  } catch (e) {
    showToast(apiErrorMessage(e), 'error')
  }
}

async function saveOrder() {
  savingOrder.value = true
  try {
    const order = sections.value.map((row, index) => ({ id: row.id, sort_order: (index + 1) * 10 }))
    await homepageAPI.reorder(order)
    showToast(t('homepage.order_saved'), 'success')
    await loadIndex()
  } catch (e) {
    showToast(apiErrorMessage(e), 'error')
  } finally {
    savingOrder.value = false
  }
}

async function createSection(type: string) {
  try {
    const { data } = await homepageAPI.create({ type })
    await loadIndex()
    await selectSection(data.data.id)
  } catch (e) {
    showToast(apiErrorMessage(e), 'error')
  }
}

function addRecordId() {
  const id = Number(recordPickId.value)
  if (!id || manualRecordIds.value.includes(id)) return
  manualRecordIds.value.push(id)
  recordPickId.value = ''
}

function addItem() {
  items.value.push({
    _key: `new-${Date.now()}`,
    sort_order: (items.value.length + 1) * 10,
    is_visible: true,
    translations: blankItemTranslations(itemFieldKeys.value as string[]),
    icon: '',
  })
}

function buildSelectionConfig() {
  const base: Record<string, unknown> = { ...(detail.value?.config ?? {}) }
  for (const [key, value] of Object.entries(sectionConfig.value)) {
    base[key] = value
  }
  if (!recordType.value) return base
  if (selectionMode.value === 'auto') {
    base.selection = {
      mode: 'auto',
      record_ids: [],
      filter: detail.value?.type === 'subjects' ? { published_only: publishedOnly.value } : { approved_only: true },
      limit: selectionLimit.value,
    }
  } else {
    base.selection = {
      mode: 'manual',
      record_ids: manualRecordIds.value,
      filter: {},
      limit: null,
    }
  }
  return base as Record<string, unknown>
}

async function saveLocale() {
  if (!detail.value) return
  saving.value = true
  try {
    await homepageAPI.update(detail.value.id, { config: buildSelectionConfig() })
    const payload: { locale: string; fields: Record<string, string>; items?: unknown[] } = {
      locale: selectedLocale.value,
      fields: currentFields.value,
    }
    if (hasItems.value) {
      payload.items = items.value.map((item, index) => ({
        id: item.id,
        sort_order: item.sort_order ?? (index + 1) * 10,
        is_visible: item.is_visible,
        icon: item.icon ?? '',
        fields: item.translations[selectedLocale.value],
      }))
    }
    await homepageAPI.saveLocale(detail.value.id, payload)
    showToast(t('homepage.section_saved'), 'success')
    await loadIndex()
    await selectSection(detail.value.id)
  } catch (e) {
    showToast(apiErrorMessage(e), 'error')
  } finally {
    saving.value = false
  }
}

async function loadRecordOptions() {
  try {
    const [stagesRes, usersRes, coursesRes] = await Promise.all([
      educationalStagesAPI.getAll(),
      usersAPI.getAll({ role: 'teacher', approval_status: 'approved', per_page: 200 }),
      coursesAPI.getAll({ status: 'published', per_page: 200 }),
    ])
    stageOptions.value = (stagesRes.data.data ?? stagesRes.data).map((s: any) => ({
      id: s.id,
      label: localizedName(s),
    }))
    const users = usersRes.data.data?.data ?? usersRes.data.data ?? usersRes.data
    teacherOptions.value = (users as any[]).map((u) => ({ id: u.id, label: u.name }))
    const courses = coursesRes.data.data?.data ?? coursesRes.data.data ?? coursesRes.data
    courseOptions.value = (courses as any[]).map((c) => ({
      id: c.id,
      label: c.title ?? c.translations?.[selectedLocale.value]?.title ?? String(c.id),
    }))
  } catch {
    // optional pickers
  }
}

onMounted(async () => {
  await initLocales()
  await Promise.all([loadIndex(), loadRecordOptions()])
})
</script>