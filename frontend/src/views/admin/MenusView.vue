<template>
  <div>
    <PageHeader :title="$t('chrome.menus_title')" :subtitle="$t('chrome.menus_subtitle')" />

    <label class="sr-only" for="menu-select">{{ $t('chrome.select_menu') }}</label>
    <select id="menu-select" v-model.number="selectedMenuId" class="input-field max-w-md mb-6" @change="loadMenu">
      <option v-for="menu in menus" :key="menu.id" :value="menu.id">{{ menu.name }}</option>
    </select>

    <p v-if="loadError" class="text-red-600 mb-4">{{ $t('common.load_error') }}</p>
    <p v-if="menuDetail?.referenced_by_variants?.length" class="text-sm text-slate-600 mb-4">
      {{ $t('chrome.menu_used_by_variants', { names: referencedVariantNames }) }}
    </p>

    <div v-if="menuDetail && !loadError" class="space-y-4">
      <div class="flex flex-wrap items-center gap-3">
        <EditableLocaleSwitcher v-model="selectedLocale" :languages="activeLanguages" :aria-label="$t('chrome.item_language')" />
        <button type="button" class="btn-secondary" @click="addItem">{{ $t('chrome.add_item') }}</button>
        <button v-if="menuDetail?.key === 'footer_social'" type="button" class="btn-secondary" :disabled="checking" @click="runLinkCheck">
          {{ $t('chrome.link_check') }}
        </button>
        <button type="button" class="btn-primary" :disabled="saving || !items.length" @click="save">{{ $t('common.save') }}</button>
      </div>

      <div v-for="item in items" :key="item._key" class="card p-4 space-y-3" :class="item._parent ? 'ms-8' : ''">
        <div class="flex flex-wrap gap-3 items-end">
          <div class="w-28">
            <label class="form-label">{{ $t('chrome.sort_order') }}</label>
            <input v-model.number="item.sort_order" type="number" min="0" class="input-field" />
          </div>
          <div class="min-w-[10rem]">
            <label class="form-label">{{ $t('chrome.target_type') }}</label>
            <select v-model="item.target_type" class="input-field">
              <option value="page">{{ $t('chrome.type_page') }}</option>
              <option value="course">{{ $t('chrome.type_course') }}</option>
              <option value="stage">{{ $t('chrome.type_stage') }}</option>
              <option value="custom">{{ $t('chrome.type_custom') }}</option>
            </select>
          </div>
          <div v-if="item.target_type === 'page'">
            <label class="form-label">{{ $t('chrome.page') }}</label>
            <select v-model="item.target_ref" class="input-field">
              <option v-for="page in pages" :key="page.key" :value="page.key">{{ page.key }} ({{ page.path }})</option>
            </select>
          </div>
          <div v-else-if="item.target_type === 'stage'">
            <label class="form-label">{{ $t('chrome.stage') }}</label>
            <select v-model="item.target_ref" class="input-field">
              <option v-for="stage in stages" :key="stage.id" :value="String(stage.id)">{{ localizedName(stage) }}</option>
            </select>
          </div>
          <div v-else-if="item.target_type === 'course'">
            <label class="form-label">{{ $t('chrome.course') }}</label>
            <input v-model="item.target_ref" class="input-field" :placeholder="$t('chrome.course_id')" />
          </div>
          <div v-else>
            <label class="form-label">{{ $t('chrome.custom_url') }}</label>
            <input v-model="item.custom_url" class="input-field" dir="ltr" />
          </div>
          <div>
            <label class="form-label">{{ $t('chrome.label') }}</label>
            <input v-model="item.translations[selectedLocale].label" class="input-field" :dir="selectedLanguage?.is_rtl ? 'rtl' : 'ltr'" />
          </div>
          <div v-if="supportsSubmenus" class="max-w-[14rem]">
            <label class="form-label" :for="`parent-${item._key}`">{{ $t('chrome.submenu_of') }}</label>
            <select :id="`parent-${item._key}`" v-model="item._parent" class="input-field" :disabled="hasChildren(item)">
              <option value="">{{ $t('chrome.submenu_none') }}</option>
              <option v-for="parent in parentOptions(item)" :key="parent._key" :value="parent._key">
                {{ parent.translations[selectedLocale]?.label || parent.target_ref || parent.custom_url }}
              </option>
            </select>
          </div>
          <CheckboxField v-model="item.is_visible" name="is_visible" :label="$t('common.active')" />
          <button type="button" class="btn-icon text-red-600" :aria-label="$t('common.delete')" @click="removeItem(item)">
            <TrashIcon class="h-5 w-5" />
          </button>
        </div>
        <p v-if="item.target_missing" class="text-sm text-amber-800 font-medium">
          {{ $t('chrome.target_missing') }}
        </p>
        <p v-if="item.config?.link_check && item.config.link_check.ok === false" class="text-sm text-amber-700">
          {{ $t('chrome.link_check_failed', { date: item.config.link_check.checked_at, message: item.config.link_check.message || '' }) }}
        </p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { TrashIcon } from '@heroicons/vue/24/outline'
import PageHeader from '@/components/base/PageHeader.vue'
import CheckboxField from '@/components/base/CheckboxField.vue'
import EditableLocaleSwitcher from '@/components/base/EditableLocaleSwitcher.vue'
import { chromeAPI, educationalStagesAPI } from '@/services/api'
import { useEditableContentLocale } from '@/composables/useEditableContentLocale'
import { useToast } from '@/composables/useToast'
import { apiErrorMessage } from '@/composables/useFormErrors'
import { localizedName } from '@/utils/format'
import { activeSiteLocaleCodes } from '@/composables/useSiteLanguages'

type MenuRow = { id: number; key: string; name: string }
type MenuItemForm = {
  _key: string
  _parent: string
  sort_order: number
  is_visible: boolean
  target_type: string
  target_ref: string | null
  custom_url: string | null
  target_missing?: boolean
  config: {
    link_check?: { ok?: boolean; checked_at?: string; message?: string }
    [key: string]: unknown
  }
  translations: Record<string, { label: string }>
}

const { showToast } = useToast()
const { t } = useI18n()
const {
  selectedLocale,
  selectedLanguage,
  activeLanguages,
  init: initLocales,
} = useEditableContentLocale({ syncQueryLang: true })

const menus = ref<MenuRow[]>([])
const selectedMenuId = ref<number | null>(null)
const menuDetail = ref<Record<string, any> | null>(null)
const items = ref<MenuItemForm[]>([])
const pages = ref<{ key: string; path: string }[]>([])
const stages = ref<any[]>([])
const saving = ref(false)
const checking = ref(false)
const loadError = ref(false)

const blankTranslations = () => {
  const map: Record<string, { label: string }> = {}
  for (const code of activeSiteLocaleCodes()) {
    map[code] = { label: '' }
  }
  return map
}

const referencedVariantNames = computed(() =>
  (menuDetail.value?.referenced_by_variants || []).map((variant: { name: string }) => variant.name).join(', '),
)
const supportsSubmenus = computed(() => !String(menuDetail.value?.key || '').startsWith('footer'))
const hasChildren = (item: MenuItemForm) => items.value.some((other) => other._parent === item._key)
const parentOptions = (item: MenuItemForm) => items.value.filter((other) => other._key !== item._key && !other._parent)

const removeItem = (item: MenuItemForm) => {
  items.value = items.value.filter((other) => other._key !== item._key)
  for (const other of items.value) {
    if (other._parent === item._key) other._parent = ''
  }
}

const mapItems = (rows: any[], parent = ''): MenuItemForm[] =>
  rows.flatMap((row) => {
    const key = `item-${row.id || Math.random()}`
    return [{
      _key: key,
      _parent: parent,
      sort_order: row.sort_order,
      is_visible: row.is_visible,
      target_type: row.target_type,
      target_ref: row.target_ref,
      custom_url: row.custom_url,
      target_missing: Boolean(row.target_missing),
      config: row.config || {},
      translations: {
        ...blankTranslations(),
        ...row.translations,
      },
      }, ...mapItems(row.children || [], key)]
  })

const loadMenu = async () => {
  if (!selectedMenuId.value) return
  loadError.value = false
  try {
    const response = await chromeAPI.getMenu(selectedMenuId.value)
    menuDetail.value = response.data.data
    items.value = mapItems(menuDetail.value?.items || [])
  } catch {
    loadError.value = true
  }
}

const addItem = () => {
  items.value.push({
    _key: `new-${Date.now()}`,
    _parent: '',
    sort_order: (items.value.length + 1) * 10,
    is_visible: true,
    target_type: 'page',
    target_ref: 'home',
    custom_url: null,
    config: {},
    translations: blankTranslations(),
  })
}

const save = async () => {
  if (!selectedMenuId.value) return
  saving.value = true
  try {
    const toPayload = ({ _key, _parent, ...item }: MenuItemForm) => item
    const payload = items.value
      .filter((item) => !item._parent)
      .map((item) => ({
        ...toPayload(item),
        children: items.value.filter((child) => child._parent === item._key).map(toPayload),
      }))
    await chromeAPI.saveMenuItems(selectedMenuId.value, payload)
    showToast(t('chrome.menu_saved'), 'success')
    await loadMenu()
  } catch (error) {
    showToast(apiErrorMessage(error, t('chrome.save_failed')), 'error')
  } finally {
    saving.value = false
  }
}

const runLinkCheck = async () => {
  if (!selectedMenuId.value) return
  checking.value = true
  try {
    await chromeAPI.linkCheck(selectedMenuId.value)
    await loadMenu()
    showToast(t('chrome.link_check_done'), 'success')
  } catch (error) {
    showToast(apiErrorMessage(error, t('chrome.link_check_error')), 'error')
  } finally {
    checking.value = false
  }
}

onMounted(async () => {
  await initLocales()
  try {
    const [menuRes, metaRes, stageRes] = await Promise.all([
      chromeAPI.listMenus(),
      chromeAPI.meta(),
      educationalStagesAPI.getAll(),
    ])
    menus.value = menuRes.data.data || []
    pages.value = metaRes.data.data?.pages || []
    stages.value = stageRes.data?.data || []
    selectedMenuId.value = menus.value[0]?.id ?? null
    await loadMenu()
  } catch {
    loadError.value = true
  }
})
</script>