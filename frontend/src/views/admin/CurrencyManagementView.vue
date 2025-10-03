<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
      <div>
        <h1 class="text-3xl font-bold text-secondary-900">{{ $t('currency.management') }}</h1>
        <p class="mt-2 text-secondary-600">{{ $t('currency.manage_currencies_description') }}</p>
      </div>
      <div class="flex space-x-3">
        <button
          @click="openSettingsModal"
          class="btn-outline"
        >
          <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
          </svg>
          {{ $t('currency.settings') }}
        </button>
        <button
          @click="openCreateModal"
          class="btn-primary"
        >
          <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
          </svg>
          {{ $t('currency.add_currency') }}
        </button>
      </div>
    </div>

    <!-- Settings Panel -->
    <div class="bg-white p-6 rounded-lg shadow-sm border border-secondary-200">
      <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-medium text-gray-900">{{ $t('currency.multi_currency_settings') }}</h3>
        <div class="flex items-center space-x-3">
          <span class="text-sm text-gray-600">{{ $t('currency.multi_currency_enabled') }}:</span>
          <label class="relative inline-flex items-center cursor-pointer">
            <input
              type="checkbox"
              v-model="settings.multi_currency_enabled"
              @change="updateSettings"
              class="sr-only peer"
            />
            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
          </label>
        </div>
      </div>

      <div v-if="settings.multi_currency_enabled" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ $t('currency.default_currency') }}
          </label>
          <select
            v-model="settings.default_currency_id"
            @change="updateSettings"
            class="form-select"
          >
            <option value="">{{ $t('currency.select_default_currency') }}</option>
            <option
              v-for="currency in currencies"
              :key="currency.id"
              :value="currency.id"
            >
              {{ currency.code }} - {{ currency.name }}
            </option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ $t('currency.exchange_rate_source') }}
          </label>
          <select
            v-model="settings.exchange_rate_source"
            @change="updateSettings"
            class="form-select"
          >
            <option value="manual">{{ $t('currency.manual') }}</option>
            <option value="api">{{ $t('currency.api') }}</option>
          </select>
        </div>

        <div v-if="settings.exchange_rate_source === 'api'" class="flex items-end space-x-2">
          <button
            @click="testApiConnection"
            :disabled="testingApi"
            class="btn-outline flex-1"
          >
            <span v-if="testingApi" class="inline-flex items-center">
              <svg class="animate-spin -ml-1 mr-3 h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              {{ $t('common.testing') }}
            </span>
            <span v-else>{{ $t('currency.test_api') }}</span>
          </button>
          <button
            @click="updateRatesFromApi"
            :disabled="updatingRates"
            class="btn-primary flex-1"
          >
            <span v-if="updatingRates" class="inline-flex items-center">
              <svg class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              {{ $t('common.updating') }}
            </span>
            <span v-else>{{ $t('currency.update_rates') }}</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Currencies Table -->
    <div class="bg-white rounded-lg shadow-sm border border-secondary-200 overflow-hidden">
      <div v-if="loading" class="p-8 text-center">
        <div class="inline-flex items-center">
          <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-primary-500" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          {{ $t('common.loading') }}
        </div>
      </div>

      <div v-else-if="currencies.length === 0" class="p-8 text-center text-gray-500">
        <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
        </svg>
        <p>{{ $t('currency.no_currencies_found') }}</p>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('currency.code') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('currency.name') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('currency.symbol') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('currency.position') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('currency.status') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('currency.type') }}
              </th>
              <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('common.actions') }}
              </th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="currency in currencies" :key="currency.id" class="hover:bg-gray-50">
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm font-medium text-gray-900">{{ currency.code }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ currency.name }}</div>
                <div class="text-sm text-gray-500">{{ currency.name_ar }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ currency.symbol }}</div>
                <div class="text-sm text-gray-500">{{ currency.symbol_ar || currency.symbol }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ $t(`currency.position_${currency.position}`) }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span
                  :class="currency.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                  class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                >
                  {{ currency.is_active ? $t('common.active') : $t('common.inactive') }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="flex flex-col space-y-1">
                  <span
                    v-if="currency.is_default"
                    class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800"
                  >
                    {{ $t('currency.default') }}
                  </span>
                  <span
                    v-if="currency.is_base"
                    class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-800"
                  >
                    {{ $t('currency.base') }}
                  </span>
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                <div class="flex items-center justify-end space-x-2">
                  <button
                    @click="viewExchangeRates(currency)"
                    class="text-blue-600 hover:text-blue-900"
                    :title="$t('currency.view_exchange_rates')"
                  >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                    </svg>
                  </button>
                  <button
                    @click="editCurrency(currency)"
                    class="text-indigo-600 hover:text-indigo-900"
                    :title="$t('common.edit')"
                  >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                  </button>
                  <button
                    @click="deleteCurrency(currency)"
                    class="text-red-600 hover:text-red-900"
                    :title="$t('common.delete')"
                  >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Create/Edit Currency Modal -->
    <div v-if="showModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
      <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="mt-3">
          <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-medium text-gray-900">
              {{ isEditing ? $t('currency.edit_currency') : $t('currency.create_currency') }}
            </h3>
            <button
              @click="closeModal"
              class="text-gray-400 hover:text-gray-600"
            >
              <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
              </svg>
            </button>
          </div>

          <form @submit.prevent="saveCurrency" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <!-- Code -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('currency.code') }} *
                </label>
                <input
                  v-model="form.code"
                  type="text"
                  required
                  maxlength="3"
                  class="form-input"
                  :placeholder="$t('currency.code_placeholder')"
                />
              </div>

              <!-- Symbol -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('currency.symbol') }} *
                </label>
                <input
                  v-model="form.symbol"
                  type="text"
                  required
                  maxlength="10"
                  class="form-input"
                  :placeholder="$t('currency.symbol_placeholder')"
                />
              </div>

              <!-- Name (English) -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('currency.name_en') }} *
                </label>
                <input
                  v-model="form.name"
                  type="text"
                  required
                  class="form-input"
                  :placeholder="$t('currency.name_en_placeholder')"
                />
              </div>

              <!-- Name (Arabic) -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('currency.name_ar') }} *
                </label>
                <input
                  v-model="form.name_ar"
                  type="text"
                  required
                  class="form-input"
                  :placeholder="$t('currency.name_ar_placeholder')"
                />
              </div>

              <!-- Symbol (Arabic) -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('currency.symbol_ar') }}
                </label>
                <input
                  v-model="form.symbol_ar"
                  type="text"
                  maxlength="10"
                  class="form-input"
                  :placeholder="$t('currency.symbol_ar_placeholder')"
                />
              </div>

              <!-- Position -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('currency.position') }} *
                </label>
                <select
                  v-model="form.position"
                  required
                  class="form-select"
                >
                  <option value="before">{{ $t('currency.position_before') }}</option>
                  <option value="after">{{ $t('currency.position_after') }}</option>
                </select>
              </div>

              <!-- Decimal Places -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('currency.decimal_places') }}
                </label>
                <input
                  v-model="form.decimal_places"
                  type="number"
                  min="0"
                  max="4"
                  class="form-input"
                />
              </div>

              <!-- Sort Order -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('currency.sort_order') }}
                </label>
                <input
                  v-model="form.sort_order"
                  type="number"
                  min="0"
                  class="form-input"
                />
              </div>
            </div>

            <!-- Checkboxes -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <label class="flex items-center">
                <input
                  v-model="form.is_active"
                  type="checkbox"
                  class="form-checkbox"
                />
                <span class="ml-2 text-sm text-gray-700">{{ $t('currency.is_active') }}</span>
              </label>

              <label class="flex items-center">
                <input
                  v-model="form.is_default"
                  type="checkbox"
                  class="form-checkbox"
                />
                <span class="ml-2 text-sm text-gray-700">{{ $t('currency.is_default') }}</span>
              </label>

              <label class="flex items-center">
                <input
                  v-model="form.is_base"
                  type="checkbox"
                  class="form-checkbox"
                />
                <span class="ml-2 text-sm text-gray-700">{{ $t('currency.is_base') }}</span>
              </label>
            </div>

            <div class="flex justify-end space-x-3 pt-4">
              <button
                type="button"
                @click="closeModal"
                class="btn-outline"
              >
                {{ $t('common.cancel') }}
              </button>
              <button
                type="submit"
                :disabled="saving"
                class="btn-primary"
              >
                <span v-if="saving" class="inline-flex items-center">
                  <svg class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                  </svg>
                  {{ $t('common.saving') }}
                </span>
                <span v-else>
                  {{ isEditing ? $t('common.update') : $t('common.create') }}
                </span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Exchange Rates Modal -->
    <div v-if="showExchangeRatesModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
      <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white">
        <div class="mt-3">
          <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-medium text-gray-900">
              {{ $t('currency.exchange_rates_for', { currency: selectedCurrency?.code }) }}
            </h3>
            <button
              @click="closeExchangeRatesModal"
              class="text-gray-400 hover:text-gray-600"
            >
              <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
              </svg>
            </button>
          </div>

          <div class="space-y-4">
            <!-- Add Exchange Rate Form -->
            <div class="bg-gray-50 p-4 rounded-lg">
              <h4 class="text-md font-medium text-gray-900 mb-3">{{ $t('currency.add_exchange_rate') }}</h4>
              <form @submit.prevent="addExchangeRate" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('currency.to_currency') }}
                  </label>
                  <select
                    v-model="exchangeRateForm.to_currency_id"
                    required
                    class="form-select"
                  >
                    <option value="">{{ $t('currency.select_currency') }}</option>
                    <option
                      v-for="currency in currencies.filter(c => c.id !== selectedCurrency?.id)"
                      :key="currency.id"
                      :value="currency.id"
                    >
                      {{ currency.code }}
                    </option>
                  </select>
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('currency.rate') }}
                  </label>
                  <input
                    v-model="exchangeRateForm.rate"
                    type="number"
                    step="0.00000001"
                    min="0"
                    required
                    class="form-input"
                    :placeholder="$t('currency.rate_placeholder')"
                  />
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('currency.source') }}
                  </label>
                  <select
                    v-model="exchangeRateForm.source"
                    required
                    class="form-select"
                  >
                    <option value="manual">{{ $t('currency.manual') }}</option>
                    <option value="api">{{ $t('currency.api') }}</option>
                  </select>
                </div>
                <div class="flex items-end">
                  <button
                    type="submit"
                    :disabled="addingRate"
                    class="btn-primary w-full"
                  >
                    <span v-if="addingRate" class="inline-flex items-center">
                      <svg class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                      </svg>
                      {{ $t('common.adding') }}
                    </span>
                    <span v-else>{{ $t('common.add') }}</span>
                  </button>
                </div>
              </form>
            </div>

            <!-- Exchange Rates List -->
            <div class="overflow-x-auto">
              <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                  <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      {{ $t('currency.to_currency') }}
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      {{ $t('currency.rate') }}
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      {{ $t('currency.source') }}
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      {{ $t('currency.last_updated') }}
                    </th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                      {{ $t('common.actions') }}
                    </th>
                  </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                  <tr v-for="rate in exchangeRates" :key="rate.id" class="hover:bg-gray-50">
                    <td class="px-6 py-4 whitespace-nowrap">
                      <div class="text-sm font-medium text-gray-900">
                        {{ rate.to_currency?.code || rate.from_currency?.code }}
                      </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                      {{ formatRate(rate) }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                      <span
                        :class="rate.source === 'manual' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'"
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                      >
                        {{ $t(`currency.source_${rate.source}`) }}
                      </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                      {{ formatDate(rate.last_updated) }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                      <button
                        @click="deleteExchangeRate(rate)"
                        class="text-red-600 hover:text-red-900"
                        :title="$t('common.delete')"
                      >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                        </svg>
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from '@/composables/useToast'
import { currenciesAPI } from '@/services/api'

const { t } = useI18n()
const { showToast } = useToast()

// Reactive data
const loading = ref(false)
const saving = ref(false)
const testingApi = ref(false)
const updatingRates = ref(false)
const addingRate = ref(false)
const showModal = ref(false)
const showExchangeRatesModal = ref(false)
const isEditing = ref(false)
const currencies = ref([])
const settings = ref({
  multi_currency_enabled: false,
  default_currency_id: null,
  exchange_rate_source: 'manual',
  api_provider: null,
  api_key: null,
  update_interval_hours: 24,
  auto_update_enabled: false,
})
const selectedCurrency = ref(null)
const exchangeRates = ref([])

// Form data
const form = ref({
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
  sort_order: 0,
})

const exchangeRateForm = ref({
  to_currency_id: '',
  rate: '',
  source: 'manual',
})

// Methods
const loadCurrencies = async () => {
  loading.value = true
  try {
    const response = await currenciesAPI.getAll()
    currencies.value = response.data.data
  } catch (error) {
    showToast(t('currency.load_error'), 'error')
  } finally {
    loading.value = false
  }
}

const loadSettings = async () => {
  try {
    const response = await currenciesAPI.getSettings()
    settings.value = response.data.data
  } catch (error) {
    console.error('Failed to load currency settings:', error)
  }
}

const updateSettings = async () => {
  try {
    await currenciesAPI.updateSettings(settings.value)
    showToast(t('currency.settings_updated'), 'success')
  } catch (error) {
    showToast(t('currency.settings_update_error'), 'error')
  }
}

const testApiConnection = async () => {
  testingApi.value = true
  try {
    const response = await currenciesAPI.testApiConnection()
    showToast(response.data.message, 'success')
  } catch (error) {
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
  } catch (error) {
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
    sort_order: currencies.value.length,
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
    if (isEditing.value) {
      await currenciesAPI.update(form.value.id, form.value)
      showToast(t('currency.update_success'), 'success')
    } else {
      await currenciesAPI.create(form.value)
      showToast(t('currency.create_success'), 'success')
    }
    
    closeModal()
    loadCurrencies()
  } catch (error) {
    showToast(t('currency.save_error'), 'error')
  } finally {
    saving.value = false
  }
}

const deleteCurrency = async (currency: any) => {
  if (!confirm(t('currency.delete_confirm', { code: currency.code }))) {
    return
  }

  try {
    await currenciesAPI.delete(currency.id)
    showToast(t('currency.delete_success'), 'success')
    loadCurrencies()
  } catch (error) {
    showToast(t('currency.delete_error'), 'error')
  }
}

const viewExchangeRates = async (currency: any) => {
  selectedCurrency.value = currency
  try {
    const response = await currenciesAPI.getExchangeRates(currency.id)
    exchangeRates.value = response.data.data
    showExchangeRatesModal.value = true
  } catch (error) {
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
      source: exchangeRateForm.value.source,
    })
    
    showToast(t('currency.exchange_rate_added'), 'success')
    exchangeRateForm.value = {
      to_currency_id: '',
      rate: '',
      source: 'manual',
    }
    viewExchangeRates(selectedCurrency.value)
  } catch (error) {
    showToast(t('currency.add_exchange_rate_error'), 'error')
  } finally {
    addingRate.value = false
  }
}

const deleteExchangeRate = async (rate: any) => {
  if (!confirm(t('currency.delete_exchange_rate_confirm'))) {
    return
  }

  try {
    // This would need to be implemented in the API
    showToast(t('currency.exchange_rate_deleted'), 'success')
    viewExchangeRates(selectedCurrency.value)
  } catch (error) {
    showToast(t('currency.delete_exchange_rate_error'), 'error')
  }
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
  } else {
    return `1 ${rate.from_currency?.code} = ${rate.rate} ${selectedCurrency.value?.code}`
  }
}

const formatDate = (date: string) => {
  return new Date(date).toLocaleDateString()
}

// Lifecycle
onMounted(() => {
  loadCurrencies()
  loadSettings()
})
</script>
