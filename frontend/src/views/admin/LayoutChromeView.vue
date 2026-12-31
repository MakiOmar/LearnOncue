<template>
  <div>
    <PageHeader :title="regionTitle" :subtitle="$t('chrome.layout_subtitle')" />

    <p v-if="loadError" class="text-red-600">{{ $t('common.load_error') }}</p>

    <div v-if="region" class="grid gap-6 lg:grid-cols-2">
      <div class="card p-4">
        <h2 class="text-lg font-semibold mb-3">{{ $t('chrome.variants') }}</h2>
        <ul class="space-y-2">
          <li v-for="variant in region.variants" :key="variant.id" class="flex items-center justify-between gap-2 border border-slate-200 rounded-lg px-3 py-2">
            <div>
              <span class="font-medium">{{ variant.name }}</span>
              <span v-if="variant.is_active" class="ms-2 text-xs text-teal-700">{{ $t('chrome.active') }}</span>
            </div>
            <div class="flex gap-2">
              <button type="button" class="btn-secondary text-sm" @click="openVariant(variant.id)">{{ $t('common.edit') }}</button>
              <button v-if="!variant.is_active" type="button" class="btn-secondary text-sm" @click="activate(variant.id)">{{ $t('chrome.activate') }}</button>
            </div>
          </li>
        </ul>
        <button type="button" class="btn-primary mt-4" @click="createVariant">{{ $t('chrome.add_variant') }}</button>
      </div>

      <div v-if="variantDetail" class="card p-4 space-y-4">
        <h2 class="text-lg font-semibold">{{ variantDetail.name }}</h2>
        <div>
          <label class="form-label">{{ $t('chrome.variant_name') }}</label>
          <input v-model="form.name" class="input-field" />
        </div>
        <div v-if="regionKey === 'header'" class="space-y-3">
          <div>
            <label class="form-label">{{ $t('chrome.primary_menu') }}</label>
            <select v-model.number="form.config.primary_menu_id" class="input-field">
              <option v-for="menu in variantDetail.menus" :key="menu.id" :value="menu.id">{{ menu.name }}</option>
            </select>
          </div>
          <div>
            <label class="form-label">{{ $t('chrome.mobile_menu') }}</label>
            <select v-model.number="form.config.mobile_menu_id" class="input-field">
              <option v-for="menu in variantDetail.menus" :key="`m-${menu.id}`" :value="menu.id">{{ menu.name }}</option>
            </select>
          </div>
          <div v-for="code in localeCodes" :key="`tag-${code}`">
            <label class="form-label">{{ $t('chrome.tagline', { locale: code }) }}</label>
            <input v-model="form.translations[code].tagline" class="input-field" />
          </div>
        </div>
        <div v-else class="space-y-3">
          <div>
            <label class="form-label">{{ $t('chrome.social_menu') }}</label>
            <select v-model.number="form.config.social_menu_id" class="input-field">
              <option v-for="menu in variantDetail.menus" :key="menu.id" :value="menu.id">{{ menu.name }}</option>
            </select>
          </div>
          <div>
            <label class="form-label">{{ $t('chrome.legal_menu') }}</label>
            <select v-model.number="form.config.legal_menu_id" class="input-field">
              <option v-for="menu in variantDetail.menus" :key="`l-${menu.id}`" :value="menu.id">{{ menu.name }}</option>
            </select>
          </div>
          <div v-for="code in localeCodes" :key="`foot-${code}`">
            <label class="form-label">{{ $t('chrome.footer_line', { locale: code }) }}</label>
            <textarea v-model="form.translations[code].footer_line" class="form-textarea" rows="2" />
          </div>
        </div>
        <p class="text-sm text-slate-600">{{ $t('chrome.menu_preview_hint') }}</p>
        <pre class="text-xs bg-slate-50 p-3 rounded-lg overflow-auto max-h-48">{{ JSON.stringify(variantDetail.menu_previews, null, 2) }}</pre>
        <div class="flex gap-2">
          <button type="button" class="btn-primary" :disabled="saving" @click="saveVariant">{{ $t('common.save') }}</button>
          <router-link class="btn-secondary" to="/admin/menus">{{ $t('chrome.edit_menus') }}</router-link>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import PageHeader from '@/components/base/PageHeader.vue'
import { chromeAPI } from '@/services/api'
import { activeSiteLocaleCodes } from '@/composables/useSiteLanguages'
import { useToast } from '@/composables/useToast'
import { apiErrorMessage } from '@/composables/useFormErrors'

const props = defineProps<{ regionKey: 'header' | 'footer' }>()

const { t } = useI18n()
const { showToast } = useToast()
const route = useRoute()

const region = ref<any>(null)
const variantDetail = ref<any>(null)
const loadError = ref(false)
const saving = ref(false)
const localeCodes = activeSiteLocaleCodes()

const regionTitle = computed(() => (props.regionKey === 'header' ? t('chrome.header_title') : t('chrome.footer_title')))

const blankTranslations = () => {
  const map: Record<string, { tagline?: string; footer_line?: string }> = {}
  for (const code of localeCodes) {
    map[code] = { tagline: '', footer_line: '' }
  }
  return map
}

const form = reactive({
  name: '',
  config: {} as Record<string, number>,
  translations: blankTranslations(),
})

const loadRegions = async () => {
  loadError.value = false
  try {
    const response = await chromeAPI.listRegions()
    const regions = response.data.data || []
    region.value = regions.find((r: { key: string }) => r.key === props.regionKey) || null
    const active = region.value?.variants?.find((v: { is_active: boolean }) => v.is_active)
    if (active) {
      await openVariant(active.id)
    }
  } catch {
    loadError.value = true
  }
}

const openVariant = async (id: number) => {
  const response = await chromeAPI.getVariant(id)
  variantDetail.value = response.data.data
  form.name = variantDetail.value.name
  form.config = { ...(variantDetail.value.config || {}) }
  form.translations = { ...blankTranslations(), ...(variantDetail.value.translations || {}) }
}

const saveVariant = async () => {
  if (!variantDetail.value) return
  saving.value = true
  try {
    await chromeAPI.updateVariant(variantDetail.value.id, {
      name: form.name,
      config: form.config,
      translations: form.translations,
    })
    showToast(t('common.saved'), 'success')
    await loadRegions()
  } catch (error) {
    showToast(apiErrorMessage(error, t('common.save_failed')), 'error')
  } finally {
    saving.value = false
  }
}

const activate = async (id: number) => {
  try {
    await chromeAPI.activateVariant(id)
    await loadRegions()
  } catch (error) {
    showToast(apiErrorMessage(error, t('chrome.activate_failed')), 'error')
  }
}

const createVariant = async () => {
  if (!region.value) return
  const name = window.prompt(t('chrome.variant_name'))
  if (!name) return
  try {
    const response = await chromeAPI.createVariant(region.value.id, { name, sort_order: (region.value.variants?.length || 0) + 1, config: {}, translations: blankTranslations() })
    await openVariant(response.data.data.id)
    await loadRegions()
  } catch (error) {
    showToast(apiErrorMessage(error, t('chrome.create_failed')), 'error')
  }
}

onMounted(loadRegions)
</script>