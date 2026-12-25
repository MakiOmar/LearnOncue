<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
      <div>
        <h1 class="text-3xl font-bold text-secondary-900">{{ $t('currency.management') }}</h1>
        <p class="mt-2 text-secondary-600">{{ $t('currency.manage_currencies_description') }}</p>
      </div>
      <button type="button" class="btn-primary min-h-10" @click="openCreateModal">
        {{ $t('currency.add_currency') }}
      </button>
    </div>

    <SettingsSection :title="$t('currency.multi_currency_settings')" :description="$t('currency.settings_help')">
      <div v-if="settingsLoading" class="text-sm text-slate-600">{{ $t('common.loading') }}</div>
      <div v-else-if="settingsError" class="space-y-3">
        <p class="text-red-700">{{ $t('currency.settings_load_error') }}</p>
        <button type="button" class="btn-primary" @click="loadSettings">{{ $t('common.retry') }}</button>
      </div>
      <form v-else class="space-y-4" @submit.prevent="saveSettings">
        <SettingsToggle v-model="settings.multi_currency_enabled" :label="$t('currency.multi_currency_enabled')" />

        <div v-if="settings.multi_currency_enabled" class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <SettingsField id="default_currency" :label="$t('currency.default_currency')">
            <select id="default_currency" v-model="settings.default_currency_id" class="form-select w-full">
              <option :value="null">{{ $t('currency.select_default_currency') }}</option>
              <option v-for="currency in currencies" :key="currency.id" :value="currency.id">
                {{ currency.code }} - {{ currency.name }}
              </option>
            </select>
          </SettingsField>
          <SettingsField id="exchange_rate_source" :label="$t('currency.exchange_rate_source')">
            <select id="exchange_rate_source" v-model="settings.exchange_rate_source" class="form-select w-full">
              <option value="manual">{{ $t('currency.manual') }}</option>
              <option value="api">{{ $t('currency.api') }}</option>
            </select>
          </SettingsField>
        </div>

        <div v-if="settings.multi_currency_enabled && settings.exchange_rate_source === 'api'" class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <SettingsField id="api_provider" :label="$t('currency.api_provider')" :error="settingsErrors.api_provider" required>
            <select id="api_provider" v-model="settings.api_provider" class="form-select w-full">
              <option value="">{{ $t('currency.api_provider_placeholder') }}</option>
              <option v-for="(label, key) in apiProviders" :key="key" :value="key">{{ label }}</option>
            </select>
          </SettingsField>
          <SettingsField
            id="api_key"
            :label="$t('currency.api_key')"
            :help="settings.api_key_set ? $t('currency.api_key_saved') : $t('currency.api_key_help')"
            :error="settingsErrors.api_key"
            :required="!settings.api_key_set"
          >
            <input id="api_key" v-model="settings.api_key" type="password" autocomplete="new-password" class="input-field w-full" :placeholder="$t('currency.api_key_placeholder')" />
          </SettingsField>
          <SettingsField id="update_interval" :label="$t('currency.update_interval_hours')">
            <input id="update_interval" v-model.number="settings.update_interval_hours" type="number" min="1" max="168" class="input-field w-full" />
          </SettingsField>
          <div class="flex items-end">
            <SettingsToggle v-model="settings.auto_update_enabled" :label="$t('currency.auto_update_enabled')" />
          </div>
          <div class="md:col-span-2 flex flex-wrap gap-3">
            <button type="button" class="btn-outline min-h-10" :disabled="testingApi || settingsDirty" @click="testApiConnection">
              {{ testingApi ? $t('currency.testing') : $t('currency.test_api') }}
            </button>
            <button type="button" class="btn-secondary min-h-10" :disabled="updatingRates || settingsDirty" @click="updateRatesFromApi">
              {{ updatingRates ? $t('currency.updating') : $t('currency.update_rates') }}
            </button>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
          <button type="submit" class="btn-primary min-h-10" :disabled="savingSettings || !settingsDirty">
            {{ savingSettings ? $t('common.saving') : $t('currency.save_settings') }}
          </button>
          <p v-if="settingsDirty" class="text-sm text-amber-700">{{ $t('common.unsaved_changes') }}</p>
        </div>
      </form>
    </SettingsSection>

    <div class="bg-white rounded-2xl shadow-sm border border-secondary-200 overflow-hidden">
      <div v-if="loading" class="p-8 text-center text-slate-600">{{ $t('common.loading') }}</div>
      <div v-else-if="loadError" class="p-8 text-center space-y-3">
        <p class="text-red-700">{{ $t('currency.load_error') }}</p>
        <button type="button" class="btn-primary" @click="loadCurrencies">{{ $t('common.retry') }}</button>
      </div>
      <div v-else-if="currencies.length === 0">
        <EmptyState :title="$t('currency.no_currencies_found')" :description="$t('currency.empty_action')">
          <template #action>
            <button type="button" class="btn-primary" @click="openCreateModal">{{ $t('currency.add_currency') }}</button>
          </template>
        </EmptyState>
      </div>
      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-4 py-3 text-start text-xs font-medium text-gray-500 uppercase">{{ $t('currency.code') }}</th>
              <th class="px-4 py-3 text-start text-xs font-medium text-gray-500 uppercase">{{ $t('currency.name') }}</th>
              <th class="px-4 py-3 text-start text-xs font-medium text-gray-500 uppercase">{{ $t('currency.symbol') }}</th>
              <th class="px-4 py-3 text-start text-xs font-medium text-gray-500 uppercase">{{ $t('currency.position') }}</th>
              <th class="px-4 py-3 text-start text-xs font-medium text-gray-500 uppercase">{{ $t('currency.status') }}</th>
              <th class="px-4 py-3 text-start text-xs font-medium text-gray-500 uppercase">{{ $t('currency.type') }}</th>
              <th class="px-4 py-3 text-end text-xs font-medium text-gray-500 uppercase">{{ $t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="currency in currencies" :key="currency.id" class="hover:bg-gray-50">
              <td class="px-4 py-4 text-sm font-medium text-gray-900">{{ currency.code }}</td>
              <td class="px-4 py-4">
                <div class="text-sm text-gray-900">{{ currency.name }}</div>
                <div class="text-sm text-gray-500">{{ currency.name_ar }}</div>
              </td>
              <td class="px-4 py-4">
                <div class="text-sm text-gray-900">{{ currency.symbol }}</div>
                <div class="text-sm text-gray-500">{{ currency.symbol_ar || currency.symbol }}</div>
              </td>
              <td class="px-4 py-4 text-sm text-gray-900">{{ $t(`currency.position_${currency.position}`) }}</td>
              <td class="px-4 py-4">
                <span :class="currency.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                  {{ currency.is_active ? $t('common.active') : $t('common.inactive') }}
                </span>
              </td>
              <td class="px-4 py-4">
                <div class="flex flex-col gap-1">
                  <span v-if="currency.is_default" class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">{{ $t('currency.default') }}</span>
                  <span v-if="currency.is_base" class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-800">{{ $t('currency.base') }}</span>
                </div>
              </td>
              <td class="px-4 py-4">
                <div class="flex flex-wrap justify-end gap-2">
                  <button type="button" class="text-sm text-blue-700 min-h-10 px-2" @click="viewExchangeRates(currency)">{{ $t('currency.view_exchange_rates') }}</button>
                  <button type="button" class="text-sm text-indigo-700 min-h-10 px-2" @click="editCurrency(currency)">{{ $t('common.edit') }}</button>
                  <button type="button" class="text-sm text-red-700 min-h-10 px-2" @click="deleteCurrency(currency)">{{ $t('common.delete') }}</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div v-if="showModal" class="fixed inset-0 bg-slate-900/50 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
      <div class="bg-white w-full sm:max-w-2xl sm:rounded-2xl rounded-t-2xl shadow-xl max-h-[90vh] overflow-y-auto">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="text-lg font-bold text-gray-900">{{ isEditing ? $t('currency.edit_currency') : $t('currency.create_currency') }}</h3>
          <button type="button" class="min-h-10 px-2 text-slate-500" @click="closeModal">{{ $t('common.close') }}</button>
        </div>
        <form class="p-5 space-y-4" @submit.prevent="saveCurrency">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <SettingsField :label="$t('currency.code')" required>
              <input v-model="form.code" type="text" required maxlength="3" class="input-field w-full" :placeholder="$t('currency.code_placeholder')" />
            </SettingsField>
            <SettingsField :label="$t('currency.symbol')" required>
              <input v-model="form.symbol" type="text" required maxlength="10" class="input-field w-full" :placeholder="$t('currency.symbol_placeholder')" />
            </SettingsField>
            <SettingsField :label="$t('currency.name_en')" required>
              <input v-model="form.name" type="text" required class="input-field w-full" :placeholder="$t('currency.name_en_placeholder')" />
            </SettingsField>
            <SettingsField :label="$t('currency.name_ar')" required>
              <input v-model="form.name_ar" type="text" required class="input-field w-full" :placeholder="$t('currency.name_ar_placeholder')" />
            </SettingsField>
            <SettingsField :label="$t('currency.symbol_ar')">
              <input v-model="form.symbol_ar" type="text" maxlength="10" class="input-field w-full" :placeholder="$t('currency.symbol_ar_placeholder')" />
            </SettingsField>
            <SettingsField :label="$t('currency.position')" required>
              <select v-model="form.position" required class="form-select w-full">
                <option value="before">{{ $t('currency.position_before') }}</option>
                <option value="after">{{ $t('currency.position_after') }}</option>
              </select>
            </SettingsField>
            <SettingsField :label="$t('currency.decimal_places')">
              <input v-model="form.decimal_places" type="number" min="0" max="4" class="input-field w-full" />
            </SettingsField>
            <SettingsField :label="$t('currency.sort_order')">
              <input v-model="form.sort_order" type="number" min="0" class="input-field w-full" />
            </SettingsField>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <SettingsToggle v-model="form.is_active" :label="$t('currency.is_active')" />
            <SettingsToggle v-model="form.is_default" :label="$t('currency.is_default')" />
            <SettingsToggle v-model="form.is_base" :label="$t('currency.is_base')" />
          </div>
          <div class="flex flex-wrap justify-end gap-3">
            <button type="button" class="btn-secondary min-h-10" @click="closeModal">{{ $t('common.cancel') }}</button>
            <button type="submit" class="btn-primary min-h-10" :disabled="saving">{{ saving ? $t('common.saving') : (isEditing ? $t('common.update') : $t('common.create')) }}</button>
          </div>
        </form>
      </div>
    </div>

    <div v-if="showExchangeRatesModal" class="fixed inset-0 bg-slate-900/50 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
      <div class="bg-white w-full sm:max-w-3xl sm:rounded-2xl rounded-t-2xl shadow-xl max-h-[90vh] overflow-y-auto">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="text-lg font-bold text-gray-900">{{ $t('currency.exchange_rates_for', { currency: selectedCurrency?.code }) }}</h3>
          <button type="button" class="min-h-10 px-2 text-slate-500" @click="closeExchangeRatesModal">{{ $t('common.close') }}</button>
        </div>
        <div class="p-5 space-y-4">
          <form class="grid grid-cols-1 md:grid-cols-4 gap-4" @submit.prevent="addExchangeRate">
            <SettingsField :label="$t('currency.to_currency')">
              <select v-model="exchangeRateForm.to_currency_id" required class="form-select w-full">
                <option value="">{{ $t('currency.select_currency') }}</option>
                <option v-for="currency in currencies.filter(c => c.id !== selectedCurrency?.id)" :key="currency.id" :value="currency.id">{{ currency.code }}</option>
              </select>
            </SettingsField>
            <SettingsField :label="$t('currency.rate')">
              <input v-model="exchangeRateForm.rate" type="number" step="0.00000001" min="0" required class="input-field w-full" :placeholder="$t('currency.rate_placeholder')" />
            </SettingsField>
            <SettingsField :label="$t('currency.source')">
              <select v-model="exchangeRateForm.source" required class="form-select w-full">
                <option value="manual">{{ $t('currency.manual') }}</option>
                <option value="api">{{ $t('currency.api') }}</option>
              </select>
            </SettingsField>
            <div class="flex items-end">
              <button type="submit" class="btn-primary w-full min-h-10" :disabled="addingRate">{{ addingRate ? $t('common.saving') : $t('currency.add_exchange_rate') }}</button>
            </div>
          </form>
          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
              <thead class="bg-gray-50">
                <tr>
                  <th class="px-4 py-3 text-start text-xs font-medium text-gray-500 uppercase">{{ $t('currency.to_currency') }}</th>
                  <th class="px-4 py-3 text-start text-xs font-medium text-gray-500 uppercase">{{ $t('currency.rate') }}</th>
                  <th class="px-4 py-3 text-start text-xs font-medium text-gray-500 uppercase">{{ $t('currency.source') }}</th>
                  <th class="px-4 py-3 text-start text-xs font-medium text-gray-500 uppercase">{{ $t('currency.last_updated') }}</th>
                  <th class="px-4 py-3 text-end text-xs font-medium text-gray-500 uppercase">{{ $t('common.actions') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="rate in exchangeRates" :key="rate.id">
                  <td class="px-4 py-3 text-sm">{{ rate.to_currency?.code || rate.from_currency?.code }}</td>
                  <td class="px-4 py-3 text-sm">{{ formatRate(rate) }}</td>
                  <td class="px-4 py-3 text-sm">{{ $t(`currency.source_${rate.source}`) }}</td>
                  <td class="px-4 py-3 text-sm text-gray-500">{{ formatDate(rate.last_updated) }}</td>
                  <td class="px-4 py-3 text-end">
                    <button type="button" class="text-sm text-red-700 min-h-10" @click="deleteExchangeRate(rate)">{{ $t('common.delete') }}</button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from '@/composables/useToast'
import { useSwal } from '@/composables/useSwal'
import { currenciesAPI } from '@/services/api'
import SettingsSection from '@/components/settings/SettingsSection.vue'
import SettingsField from '@/components/settings/SettingsField.vue'
import SettingsToggle from '@/components/settings/SettingsToggle.vue'
import EmptyState from '@/components/EmptyState.vue'

const { t } = useI18n()
const { showToast } = useToast()
const { showConfirm } = useSwal()

const loading = ref(false)
const loadError = ref(false)
const settingsLoading = ref(true)
const settingsError = ref(false)
const saving = ref(false)
const savingSettings = ref(false)
const testingApi = ref(false)
const updatingRates = ref(false)
const addingRate = ref(false)
const showModal = ref(false)
const showExchangeRatesModal = ref(false)
const isEditing = ref(false)
const currencies = ref<any[]>([])
const apiProviders = ref<Record<string, string>>({})
const selectedCurrency = ref<any>(null)
const exchangeRates = ref<any[]>([])
const savedSettingsSnapshot = ref('')

const blankSettings = () => ({
  multi_currency_enabled: false,
  default_currency_id: null as number | null,
  exchange_rate_source: 'manual',
  api_provider: '',
  api_key: '',
  api_key_set: false,
  update_interval_hours: 24,
  auto_update_enabled: false
})

const settings = reactive(blankSettings())
const settingsErrors = reactive({ api_provider: '', api_key: '' })

const form = ref({
  id: null as number | null,
  code: '',
  name: '',
  name_ar: '',
  symbol: '',
  symbol_ar: '',
  position: 'before',
  decimal_places: 2,
  decimal_separator: '.',
  thousands_separator: ',',
  is_active: true,
  is_default: false,
  is_base: false,
  sort_order: 0
})

const exchangeRateForm = ref({
  to_currency_id: '',
  rate: '',
  source: 'manual'
})

const settingsDirty = computed(() => JSON.stringify(settingsSnapshot()) !== savedSettingsSnapshot.value)

const settingsSnapshot = () => ({
  multi_currency_enabled: settings.multi_currency_enabled,
  default_currency_id: settings.default_currency_id,
  exchange_rate_source: settings.exchange_rate_source,
  api_provider: settings.api_provider,
  api_key: settings.api_key,
  update_interval_hours: settings.update_interval_hours,
  auto_update_enabled: settings.auto_update_enabled
})

const applySettings = (data: any) => {
  Object.assign(settings, blankSettings(), {
    multi_currency_enabled: !!data.multi_currency_enabled,
    default_currency_id: data.default_currency_id ?? data.default_currency?.id ?? null,
    exchange_rate_source: data.exchange_rate_source || 'manual',
    api_provider: data.api_provider || '',
    api_key: '',
    api_key_set: !!data.api_key_set,
    update_interval_hours: data.update_interval_hours || 24,
    auto_update_enabled: !!data.auto_update_enabled
  })
  savedSettingsSnapshot.value = JSON.stringify(settingsSnapshot())
}

const loadCurrencies = async () => {
  loading.value = true
  loadError.value = false
  try {
    const response = await currenciesAPI.getAll()
    currencies.value = response.data.data || []
  } catch {
    loadError.value = true
    showToast(t('currency.load_error'), 'error')
  } finally {
    loading.value = false
  }
}

const loadSettings = async () => {
  settingsLoading.value = true
  settingsError.value = false
  try {
    const response = await currenciesAPI.getSettings()
    applySettings(response.data.data || {})
  } catch {
    settingsError.value = true
  } finally {
    settingsLoading.value = false
  }
}

const loadProviders = async () => {
  try {
    const response = await currenciesAPI.getApiProviders()
    apiProviders.value = response.data.data || {}
  } catch {
    apiProviders.value = {}
  }
}

const saveSettings = async () => {
  settingsErrors.api_provider = ''
  settingsErrors.api_key = ''
  if (settings.exchange_rate_source === 'api' && settings.multi_currency_enabled) {
    if (!settings.api_provider) settingsErrors.api_provider = t('currency.api_provider_required')
    if (!settings.api_key_set && !settings.api_key) settingsErrors.api_key = t('currency.api_key_required')
    if (settingsErrors.api_provider || settingsErrors.api_key) return
  }

  savingSettings.value = true
  try {
    const payload: Record<string, unknown> = {
      multi_currency_enabled: settings.multi_currency_enabled,
      default_currency_id: settings.default_currency_id || null,
      exchange_rate_source: settings.exchange_rate_source,
      api_provider: settings.api_provider || null,
      update_interval_hours: settings.update_interval_hours,
      auto_update_enabled: settings.auto_update_enabled
    }
    if (settings.api_key) payload.api_key = settings.api_key
    const response = await currenciesAPI.updateSettings(payload)
    applySettings(response.data.data || {})
    showToast(t('currency.settings_updated'), 'success')
  } catch (error: any) {
    showToast(error.response?.data?.message || t('currency.settings_update_error'), 'error')
  } finally {
    savingSettings.value = false
  }
}

const testApiConnection = async () => {
  testingApi.value = true
  try {
    const response = await currenciesAPI.testApiConnection()
    showToast(response.data.message, 'success')
  } catch {
    showToast(t('currency.api_test_error'), 'error')
  } finally {
    testingApi.value = false
  }
}

const updateRatesFromApi = async () => {
  updatingRates.value = true
  try {
    const response = await currenciesAPI.updateRatesFromApi()
    showToast(response.data.message, 'success')
  } catch {
    showToast(t('currency.update_rates_error'), 'error')
  } finally {
    updatingRates.value = false
  }
}

const openCreateModal = () => {
  isEditing.value = false
  form.value = {
    id: null,
    code: '',
    name: '',
    name_ar: '',
    symbol: '',
    symbol_ar: '',
    position: 'before',
    decimal_places: 2,
    decimal_separator: '.',
    thousands_separator: ',',
    is_active: true,
    is_default: false,
    is_base: false,
    sort_order: currencies.value.length
  }
  showModal.value = true
}

const editCurrency = (currency: any) => {
  isEditing.value = true
  form.value = { ...currency }
  showModal.value = true
}

const saveCurrency = async () => {
  saving.value = true
  try {
    if (isEditing.value && form.value.id) {
      await currenciesAPI.update(form.value.id, form.value)
      showToast(t('currency.update_success'), 'success')
    } else {
      await currenciesAPI.create(form.value)
      showToast(t('currency.create_success'), 'success')
    }
    closeModal()
    loadCurrencies()
  } catch {
    showToast(t('currency.save_error'), 'error')
  } finally {
    saving.value = false
  }
}

const deleteCurrency = async (currency: any) => {
  const result = await showConfirm({
    title: t('currency.delete_currency'),
    text: t('currency.delete_confirm', { code: currency.code }),
    confirmColor: 'red'
  })
  if (!result.isConfirmed) return
  try {
    await currenciesAPI.delete(currency.id)
    showToast(t('currency.delete_success'), 'success')
    loadCurrencies()
  } catch {
    showToast(t('currency.delete_error'), 'error')
  }
}

const viewExchangeRates = async (currency: any) => {
  selectedCurrency.value = currency
  try {
    const response = await currenciesAPI.getExchangeRates(currency.id)
    exchangeRates.value = response.data.data || []
    showExchangeRatesModal.value = true
  } catch {
    showToast(t('currency.load_exchange_rates_error'), 'error')
  }
}

const addExchangeRate = async () => {
  addingRate.value = true
  try {
    await currenciesAPI.updateExchangeRate({
      from_currency_id: selectedCurrency.value.id,
      to_currency_id: exchangeRateForm.value.to_currency_id,
      rate: exchangeRateForm.value.rate,
      source: exchangeRateForm.value.source
    })
    showToast(t('currency.exchange_rate_added'), 'success')
    exchangeRateForm.value = { to_currency_id: '', rate: '', source: 'manual' }
    viewExchangeRates(selectedCurrency.value)
  } catch {
    showToast(t('currency.add_exchange_rate_error'), 'error')
  } finally {
    addingRate.value = false
  }
}

const deleteExchangeRate = async (rate: any) => {
  const result = await showConfirm({
    title: t('common.delete'),
    text: t('currency.delete_exchange_rate_confirm'),
    confirmColor: 'red'
  })
  if (!result.isConfirmed) return
  showToast(t('currency.delete_exchange_rate_error'), 'error')
}

const closeModal = () => {
  showModal.value = false
  isEditing.value = false
}

const closeExchangeRatesModal = () => {
  showExchangeRatesModal.value = false
  selectedCurrency.value = null
  exchangeRates.value = []
}

const formatRate = (rate: any) => {
  if (rate.from_currency_id === selectedCurrency.value?.id) {
    return `1 ${selectedCurrency.value.code} = ${rate.rate} ${rate.to_currency?.code}`
  }
  return `1 ${rate.from_currency?.code} = ${rate.rate} ${selectedCurrency.value?.code}`
}

const formatDate = (date: string) => new Date(date).toLocaleDateString()

onMounted(() => {
  loadCurrencies()
  loadSettings()
  loadProviders()
})
</script>
