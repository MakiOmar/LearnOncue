<template>
  <div>
    <PageHeader :title="$t('currency.management')" :subtitle="$t('currency.manage_currencies_description')">
      <template #actions>
        <button type="button" class="btn-primary" @click="openCreateModal">
          <PlusIcon class="h-5 w-5" aria-hidden="true" />{{ $t('currency.add_currency') }}
        </button>
      </template>
    </PageHeader>

    <div class="space-y-6">
      <DataTable :columns="columns" :rows="currencies" :loading="loading" :error="loadError ? $t('currency.load_error') : false" :row-label="(row) => row.code" @retry="loadCurrencies">
        <template #empty>
          <EmptyState :title="$t('currency.no_currencies_found')" :description="$t('currency.empty_action')">
            <template #action>
              <button type="button" class="btn-secondary" @click="openCreateModal">{{ $t('currency.add_currency') }}</button>
            </template>
          </EmptyState>
        </template>
        <template #cell-name="{ row }">
          <p class="font-medium text-slate-900">{{ currencyName(row) }}</p>
          <p class="text-xs font-normal text-slate-600"><bdi>{{ alternateTranslationField(row, 'name', locale) }}</bdi></p>
        </template>
        <template #cell-code="{ row }"><bdi dir="ltr" class="font-mono">{{ row.code }}</bdi></template>
        <template #cell-symbol="{ row }"><bdi>{{ row.symbol }}</bdi></template>
        <template #cell-position="{ row }">{{ $t(`currency.position_${row.position}`) }}</template>
        <template #cell-status="{ row }">
          <div class="flex flex-wrap gap-1">
            <StatusChip :active="!!row.is_active" />
            <span v-if="row.is_default" class="chip chip-info">{{ $t('currency.default') }}</span>
            <span v-if="row.is_base" class="chip chip-neutral">{{ $t('currency.base') }}</span>
          </div>
        </template>
        <template #actions="{ row }"><RowActions :label="row.code" :actions="actionsFor(row)" /></template>
      </DataTable>

      <SettingsSection id="currency-settings" :title="$t('currency.multi_currency_settings')" :description="`${$t('currency.settings_help')} ${$t('currency.saved_separately')}`">
        <div v-if="settingsLoading" role="status" :aria-label="$t('ui.loading')" class="space-y-3">
          <Skeleton w="40%" />
          <Skeleton h="40px" />
        </div>
        <ErrorState v-else-if="settingsError" :message="$t('currency.settings_load_error')" @retry="loadSettings" />
        <form v-else novalidate class="space-y-4" @submit.prevent="saveSettings" @input="onSettingsInput">
          <FormErrorSummary :errors="settingsForm.errors.value" />
          <SettingsToggle id="multi_currency_enabled" v-model="settings.multi_currency_enabled" :label="$t('currency.multi_currency_enabled')" />

          <div v-if="settings.multi_currency_enabled" class="form-grid">
            <FormField v-slot="{ attrs }" name="default_currency_id" :label="$t('currency.default_currency')" :error="settingsForm.errors.value.default_currency_id">
              <select v-model="settings.default_currency_id" v-bind="attrs" class="form-select">
                <option :value="null">{{ $t('currency.select_default_currency') }}</option>
                <option v-for="currency in currencies" :key="currency.id" :value="currency.id">{{ currency.code }} - {{ currencyName(currency) }}</option>
              </select>
            </FormField>
            <FormField v-slot="{ attrs }" name="exchange_rate_source" :label="$t('currency.exchange_rate_source')" :error="settingsForm.errors.value.exchange_rate_source">
              <select v-model="settings.exchange_rate_source" v-bind="attrs" class="form-select">
                <option value="manual">{{ $t('currency.manual') }}</option>
                <option value="api">{{ $t('currency.api') }}</option>
              </select>
            </FormField>
          </div>

          <div v-if="settings.multi_currency_enabled && settings.exchange_rate_source === 'api'" class="form-grid">
            <FormField v-slot="{ attrs }" name="api_provider" :label="$t('currency.api_provider')" required :error="settingsForm.errors.value.api_provider">
              <select v-model="settings.api_provider" v-bind="attrs" class="form-select">
                <option value="">{{ $t('currency.api_provider_placeholder') }}</option>
                <option v-for="(label, key) in apiProviders" :key="key" :value="key">{{ label }}</option>
              </select>
            </FormField>
            <FormField
              v-slot="{ attrs }"
              name="api_key"
              :label="$t('currency.api_key')"
              :hint="settings.api_key_set ? $t('currency.api_key_saved') : $t('currency.api_key_help')"
              :error="settingsForm.errors.value.api_key"
              :required="!settings.api_key_set"
            >
              <input v-model="settings.api_key" v-bind="attrs" type="password" autocomplete="new-password" class="input-field" :placeholder="$t('currency.api_key_placeholder')" />
            </FormField>
            <FormField v-slot="{ attrs }" name="update_interval_hours" :label="$t('currency.update_interval_hours')" required :error="settingsForm.errors.value.update_interval_hours">
              <input v-model.number="settings.update_interval_hours" v-bind="attrs" type="number" min="1" max="168" class="input-field" />
            </FormField>
            <div class="flex items-end">
              <SettingsToggle id="auto_update_enabled" v-model="settings.auto_update_enabled" :label="$t('currency.auto_update_enabled')" />
            </div>
            <div class="form-grid-full flex flex-wrap gap-2">
              <button type="button" class="btn-outline" :disabled="testingApi || settingsDirty" @click="testApiConnection">
                {{ testingApi ? $t('currency.testing') : $t('currency.test_api') }}
              </button>
              <button type="button" class="btn-outline" :disabled="updatingRates || settingsDirty" @click="updateRatesFromApi">
                {{ updatingRates ? $t('currency.updating') : $t('currency.update_rates') }}
              </button>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-3 border-t border-slate-200 pt-4">
            <button type="submit" class="btn-secondary" :class="{ 'btn-loading': savingSettings }" :disabled="savingSettings || !settingsDirty">
              {{ savingSettings ? $t('common.saving') : $t('currency.save_settings') }}
            </button>
            <p v-if="settingsDirty" class="text-sm text-amber-800" aria-live="polite">{{ $t('common.unsaved_changes') }}</p>
          </div>
        </form>
      </SettingsSection>
    </div>

    <FormDialog
      v-model="showModal"
      :title="isEditing ? $t('currency.edit_currency') : $t('currency.create_currency')"
      size="lg"
      :saving="saving"
      :errors="currencyForm.errors.value"
      @submit="saveCurrency"
      @clear="currencyForm.clearError"
    >
      <div class="form-grid">
        <FormField v-slot="{ attrs }" name="code" :label="$t('currency.code')" required :error="currencyForm.errors.value.code">
          <input v-model="form.code" v-bind="attrs" dir="ltr" maxlength="3" class="input-field uppercase" :placeholder="$t('currency.code_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="symbol" :label="$t('currency.symbol')" required :error="currencyForm.errors.value.symbol">
          <input v-model="form.symbol" v-bind="attrs" maxlength="10" class="input-field" :placeholder="$t('currency.symbol_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="name_ar" :label="$t('currency.name_ar')" required :error="currencyForm.errors.value.name_ar">
          <input v-model="form.name_ar" v-bind="attrs" dir="rtl" class="input-field" :placeholder="$t('currency.name_ar_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="name_en" :label="$t('currency.name_en')" required :error="currencyForm.errors.value.name_en">
          <input v-model="form.name_en" v-bind="attrs" dir="ltr" class="input-field" :placeholder="$t('currency.name_en_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="symbol_ar" :label="$t('currency.symbol_ar')" :error="currencyForm.errors.value.symbol_ar">
          <input v-model="form.symbol_ar" v-bind="attrs" dir="rtl" maxlength="10" class="input-field" :placeholder="$t('currency.symbol_ar_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="position" :label="$t('currency.position')" required :error="currencyForm.errors.value.position">
          <select v-model="form.position" v-bind="attrs" class="form-select">
            <option value="before">{{ $t('currency.position_before') }}</option>
            <option value="after">{{ $t('currency.position_after') }}</option>
          </select>
        </FormField>
        <FormField v-slot="{ attrs }" name="decimal_places" :label="$t('currency.decimal_places')" required :error="currencyForm.errors.value.decimal_places">
          <input v-model.number="form.decimal_places" v-bind="attrs" type="number" min="0" max="4" class="input-field" />
        </FormField>
        <FormField v-slot="{ attrs }" name="sort_order" :label="$t('currency.sort_order')" required :error="currencyForm.errors.value.sort_order">
          <input v-model.number="form.sort_order" v-bind="attrs" type="number" min="0" class="input-field" />
        </FormField>
      </div>
      <div class="flex flex-wrap gap-x-6">
        <CheckboxField v-model="form.is_active" name="is_active" :label="$t('currency.is_active')" />
        <CheckboxField v-model="form.is_default" name="is_default" :label="$t('currency.is_default')" />
        <CheckboxField v-model="form.is_base" name="is_base" :label="$t('currency.is_base')" />
      </div>
    </FormDialog>

    <FormDialog
      v-model="showExchangeRatesModal"
      :title="$t('currency.exchange_rates_for', { currency: selectedCurrency?.code })"
      size="lg"
      :saving="addingRate"
      :submit-label="$t('currency.add_exchange_rate')"
      :errors="rateForm.errors.value"
      @submit="addExchangeRate"
      @clear="rateForm.clearError"
    >
      <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <FormField v-slot="{ attrs }" name="to_currency_id" :label="$t('currency.to_currency')" required :error="rateForm.errors.value.to_currency_id">
          <select v-model="exchangeRateForm.to_currency_id" v-bind="attrs" class="form-select">
            <option value="">{{ $t('currency.select_currency') }}</option>
            <option v-for="currency in currencies.filter((c) => c.id !== selectedCurrency?.id)" :key="currency.id" :value="currency.id">{{ currency.code }}</option>
          </select>
        </FormField>
        <FormField v-slot="{ attrs }" name="rate" :label="$t('currency.rate')" required :error="rateForm.errors.value.rate">
          <input v-model="exchangeRateForm.rate" v-bind="attrs" type="number" step="any" min="0" inputmode="decimal" class="input-field" :placeholder="$t('currency.rate_placeholder')" />
        </FormField>
        <FormField v-slot="{ attrs }" name="source" :label="$t('currency.source')" required :error="rateForm.errors.value.source">
          <select v-model="exchangeRateForm.source" v-bind="attrs" class="form-select">
            <option value="manual">{{ $t('currency.manual') }}</option>
            <option value="api">{{ $t('currency.api') }}</option>
          </select>
        </FormField>
      </div>
      <div v-if="exchangeRates.length" class="overflow-x-auto">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">{{ $t('currency.rate') }}</th>
              <th scope="col">{{ $t('currency.source') }}</th>
              <th scope="col">{{ $t('currency.last_updated') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="rate in exchangeRates" :key="rate.id">
              <td class="tabular-nums"><bdi dir="ltr">{{ formatRate(rate) }}</bdi></td>
              <td>{{ $t(`currency.source_${rate.source}`) }}</td>
              <td class="text-slate-600">{{ formatDate(rate.last_updated) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-else class="text-sm text-slate-600">{{ $t('currency.no_exchange_rates') }}</p>
    </FormDialog>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { ArrowsRightLeftIcon, PencilSquareIcon, PlusIcon, TrashIcon } from '@heroicons/vue/24/outline'
import EmptyState from '@/components/EmptyState.vue'
import CheckboxField from '@/components/base/CheckboxField.vue'
import DataTable, { type Column } from '@/components/base/DataTable.vue'
import ErrorState from '@/components/base/ErrorState.vue'
import FormDialog from '@/components/base/FormDialog.vue'
import FormErrorSummary from '@/components/base/FormErrorSummary.vue'
import FormField from '@/components/base/FormField.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import RowActions, { type RowAction } from '@/components/base/RowActions.vue'
import Skeleton from '@/components/base/Skeleton.vue'
import StatusChip from '@/components/base/StatusChip.vue'
import SettingsSection from '@/components/settings/SettingsSection.vue'
import SettingsToggle from '@/components/settings/SettingsToggle.vue'
import { useDirtyGuard } from '@/composables/useDirtyGuard'
import { apiErrorMessage, rules, useFormErrors, type Rule } from '@/composables/useFormErrors'
import { confirmDelete } from '@/composables/useSwal'
import { useToast } from '@/composables/useToast'
import { currenciesAPI } from '@/services/api'
import { formatDate, formatNumber, localizedName } from '@/utils/format'
import { alternateTranslationField, namedTranslationsPayload, omitKeys, translationField } from '@/utils/translationPayload'
import { activeSiteLocaleCodes } from '@/composables/useSiteLanguages'

const { t, locale } = useI18n()
const { showToast } = useToast()
const settingsForm = useFormErrors()
const currencyForm = useFormErrors()
const rateForm = useFormErrors()

const loading = ref(true)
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

const form = ref({
  id: null as number | null,
  code: '',
  name_ar: '',
  name_en: '',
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

const settingsDirty = computed(() => !!savedSettingsSnapshot.value && JSON.stringify(settingsSnapshot()) !== savedSettingsSnapshot.value)
useDirtyGuard(settingsDirty)

const currencyName = (currency: any) => localizedName(currency)
const columns = computed<Column[]>(() => [
  { key: 'name', label: t('currency.name') },
  { key: 'code', label: t('currency.code') },
  { key: 'symbol', label: t('currency.symbol') },
  { key: 'position', label: t('currency.position'), hideBelowLg: true },
  { key: 'status', label: t('currency.status') },
])
const max = (limit: number): Rule => (value) => (Number(value) > limit ? t('validation.max_value', { max: limit }) : undefined)
const onSettingsInput = (event: Event) => {
  const name = (event.target as HTMLInputElement).name
  if (name && settingsForm.errors.value[name]) settingsForm.clearError(name)
}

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
  settingsForm.clearError()
  if (settings.exchange_rate_source === 'api' && settings.multi_currency_enabled) {
    const valid = settingsForm.validate(settings, {
      api_provider: [(value) => (value ? undefined : t('currency.api_provider_required'))],
      api_key: [(value) => (value || settings.api_key_set ? undefined : t('currency.api_key_required')), rules.maxLength(255)],
      update_interval_hours: [rules.required, rules.integer, rules.min(1), max(168)],
    })
    if (!valid) return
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
    if (!settingsForm.applyServerErrors(error)) showToast(apiErrorMessage(error, t('currency.settings_update_error')), 'error')
  } finally {
    savingSettings.value = false
  }
}

const testApiConnection = async () => {
  testingApi.value = true
  try {
    await currenciesAPI.testApiConnection()
    showToast(t('currency.api_test_success'), 'success')
  } catch {
    showToast(t('currency.api_test_error'), 'error')
  } finally {
    testingApi.value = false
  }
}

const updateRatesFromApi = async () => {
  updatingRates.value = true
  try {
    await currenciesAPI.updateRatesFromApi()
    showToast(t('currency.rates_updated'), 'success')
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
    name_ar: '',
    name_en: '',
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
  currencyForm.clearError()
  showModal.value = true
}

const editCurrency = (currency: any) => {
  isEditing.value = true
  form.value = {
    ...currency,
    name_ar: translationField(currency, 'ar', 'name'),
    name_en: translationField(currency, 'en', 'name'),
    symbol: translationField(currency, 'ar', 'symbol') || currency.symbol || '',
    symbol_ar: translationField(currency, 'ar', 'symbol'),
  }
  currencyForm.clearError()
  showModal.value = true
}

const saveCurrency = async () => {
  const valid = currencyForm.validate(form.value, {
    code: [rules.required, rules.maxLength(3)],
    symbol: [rules.required, rules.maxLength(10)],
    name_ar: [rules.required, rules.maxLength(255)],
    name_en: [rules.required, rules.maxLength(255)],
    symbol_ar: [rules.maxLength(10)],
    position: [rules.required],
    decimal_places: [rules.required, rules.integer, rules.min(0), max(4)],
    sort_order: [rules.required, rules.integer, rules.min(0)],
  })
  if (!valid) return
  form.value.code = form.value.code.trim().toUpperCase()
  saving.value = true
  try {
    const payload = {
      ...omitKeys(form.value as Record<string, unknown>, ['name', 'name_ar', 'name_en', 'symbol', 'symbol_ar', 'translations']),
      translations: namedTranslationsPayload(
        {
          name_ar: form.value.name_ar,
          name_en: form.value.name_en,
          symbol: form.value.symbol,
          symbol_ar: form.value.symbol_ar,
        },
        ['name', 'symbol'],
        activeSiteLocaleCodes(),
      ),
    }
    if (isEditing.value && form.value.id) {
      await currenciesAPI.update(form.value.id, payload)
      showToast(t('currency.update_success'), 'success')
    } else {
      await currenciesAPI.create(payload)
      showToast(t('currency.create_success'), 'success')
    }
    showModal.value = false
    loadCurrencies()
  } catch (error) {
    if (!currencyForm.applyServerErrors(error)) showToast(apiErrorMessage(error, t('currency.save_error')), 'error')
  } finally {
    saving.value = false
  }
}

const deleteCurrency = async (currency: any) => {
  if (!(await confirmDelete(currency.code, t('currency.delete_confirm', { code: currency.code })))) return
  try {
    await currenciesAPI.delete(currency.id)
    showToast(t('currency.delete_success'), 'success')
    loadCurrencies()
  } catch (error) {
    showToast(apiErrorMessage(error, t('currency.delete_error')), 'error')
  }
}

const viewExchangeRates = async (currency: any) => {
  if (!showExchangeRatesModal.value) {
    exchangeRateForm.value = { to_currency_id: '', rate: '', source: 'manual' }
    rateForm.clearError()
  }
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
  if (!rateForm.validate(exchangeRateForm.value, { to_currency_id: [rules.required], rate: [rules.required, rules.min(0)], source: [rules.required] })) return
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
  } catch (error) {
    if (!rateForm.applyServerErrors(error)) showToast(apiErrorMessage(error, t('currency.add_exchange_rate_error')), 'error')
  } finally {
    addingRate.value = false
  }
}

const actionsFor = (currency: any): RowAction[] => [
  { key: 'edit', label: t('common.edit'), icon: PencilSquareIcon, onSelect: () => editCurrency(currency) },
  { key: 'rates', label: t('currency.view_exchange_rates'), icon: ArrowsRightLeftIcon, onSelect: () => viewExchangeRates(currency) },
  { key: 'delete', label: t('common.delete'), icon: TrashIcon, danger: true, hidden: currency.is_default || currency.is_base, onSelect: () => deleteCurrency(currency) },
]

const formatRate = (rate: any) => {
  if (rate.from_currency_id === selectedCurrency.value?.id) {
    return `1 ${selectedCurrency.value.code} = ${formatNumber(rate.rate, { maximumFractionDigits: 8 })} ${rate.to_currency?.code}`
  }
  return `1 ${rate.from_currency?.code} = ${formatNumber(rate.rate, { maximumFractionDigits: 8 })} ${selectedCurrency.value?.code}`
}


onMounted(() => {
  loadCurrencies()
  loadSettings()
  loadProviders()
})
</script>
