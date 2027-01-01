<template>
  <div>
    <PageHeader :title="$t('site_settings.title')" :subtitle="$t('site_settings.description')">
      <template v-if="!loading && !loadError" #tabs>
        <div role="tablist" :aria-label="$t('site_settings.sections')" class="flex flex-wrap gap-1 border-b border-slate-200">
          <button
            v-for="section in sections"
            :id="`settings-tab-${section.id}`"
            :key="section.id"
            type="button"
            role="tab"
            :aria-selected="activeTab === section.id"
            aria-controls="settings-tab-panel"
            class="-mb-px inline-flex min-h-10 items-center gap-1.5 border-b-2 px-3 text-sm font-medium transition-colors"
            :class="activeTab === section.id ? 'border-primary-700 text-primary-800' : 'border-transparent text-slate-600 hover:text-slate-900'"
            @click="switchTab(section.id)"
          >
            {{ section.label }}
            <template v-if="dirtySections.has(section.id)">
              <span class="h-1.5 w-1.5 rounded-full bg-amber-600" aria-hidden="true" />
              <span class="sr-only">{{ $t('common.unsaved_changes') }}</span>
            </template>
          </button>
        </div>
      </template>
    </PageHeader>

    <div v-if="loading" class="space-y-6" role="status" :aria-label="$t('ui.loading')">
      <div v-for="n in 2" :key="n" class="card space-y-4">
        <Skeleton w="30%" h="20px" />
        <Skeleton h="40px" />
        <Skeleton h="40px" />
      </div>
    </div>

    <div v-else-if="loadError" class="panel">
      <ErrorState :message="loadErrorMessage" @retry="() => loadSettings()" />
    </div>

    <form v-else id="site-settings-form" novalidate @submit.prevent="save" @input="onInput">
      <FormErrorSummary :errors="errors" class="mb-6" />
      <div id="settings-tab-panel" role="tabpanel" :aria-labelledby="`settings-tab-${activeTab}`" class="space-y-6">
        <SettingsSection
          v-show="activeTab === 'identity'"
          id="identity"
          :title="$t('site_settings.identity')"
          :description="$t('site_settings.identity_help')"
        >
          <div v-if="activeLanguages.length > 1" class="mb-4">
            <EditableLocaleSwitcher
              v-model="selectedLocale"
              :languages="activeLanguages"
              :aria-label="$t('site_settings.content_language')"
              @update:model-value="setLocale"
            />
          </div>
          <div v-if="currentLocaleFields" :key="selectedLocale" class="grid grid-cols-1 gap-4 md:grid-cols-2">
              <SettingsField
                id="site_name"
                :label="$t('site_settings.site_name_label')"
                :required="selectedLocale === defaultSiteLanguage?.code"
                :error="errors.site_name"
                :warning="latinScriptWarning(currentLocaleFields.site_name)"
              >
                <input
                  v-model="currentLocaleFields.site_name"
                  v-bind="attrs('site_name')"
                  class="input-field"
                  :dir="fieldDirection"
                />
              </SettingsField>
              <SettingsField
                id="site_tagline"
                :label="$t('site_settings.site_tagline_label')"
                :error="errors.site_tagline"
                :warning="latinScriptWarning(currentLocaleFields.site_tagline)"
              >
                <input
                  v-model="currentLocaleFields.site_tagline"
                  v-bind="attrs('site_tagline')"
                  class="input-field"
                  :dir="fieldDirection"
                />
              </SettingsField>
          </div>
          <SettingsField id="default_language" :label="$t('site_settings.default_language')" :error="errors.default_language">
            <select v-bind="attrs('default_language')" v-model="form.default_language" class="form-select">
              <option v-for="language in activeLanguages" :key="language.code" :value="language.code">
                {{ language.native_name || language.name || language.code }}
              </option>
            </select>
          </SettingsField>
        </SettingsSection>

        <SettingsSection
          v-show="activeTab === 'appearance'"
          id="appearance"
          :title="$t('site_settings.appearance')"
          :description="$t('site_settings.appearance_help')"
        >
          <SettingsField id="logo_display_mode" :label="$t('site_settings.logo_display_mode')" :error="errors.logo_display_mode">
            <select v-bind="attrs('logo_display_mode')" v-model="form.logo_display_mode" class="input-field">
              <option value="image">{{ $t('site_settings.logo_display_image') }}</option>
              <option value="text">{{ $t('site_settings.logo_display_text') }}</option>
            </select>
          </SettingsField>
          <SettingsImageField
            v-show="form.logo_display_mode === 'image'"
            v-model="form.logo_url"
            :label="$t('site_settings.logo')"
            :help="$t('site_settings.logo_help')"
          />
          <SettingsImageField
            v-show="form.logo_display_mode === 'image'"
            v-model="form.mobile_logo_url"
            :label="$t('site_settings.mobile_logo')"
            :help="$t('site_settings.mobile_logo_help')"
          />
          <SettingsImageField
            v-show="form.logo_display_mode === 'image'"
            v-model="form.dark_logo_url"
            :label="$t('site_settings.dark_logo')"
            :help="$t('site_settings.dark_logo_help')"
          />
          <SettingsImageField
            v-show="form.logo_display_mode === 'image'"
            v-model="form.dark_mobile_logo_url"
            :label="$t('site_settings.dark_mobile_logo')"
            :help="$t('site_settings.dark_mobile_logo_help')"
          />
          <div v-show="form.logo_display_mode === 'image'" class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <SettingsField id="logo_height_desktop" :label="$t('site_settings.logo_height_desktop')" :error="errors.logo_height_desktop">
              <input
                v-bind="attrs('logo_height_desktop')"
                v-model.number="form.logo_height_desktop"
                type="number"
                min="16"
                max="96"
                class="input-field"
                dir="ltr"
              />
            </SettingsField>
            <SettingsField id="logo_height_mobile" :label="$t('site_settings.logo_height_mobile')" :error="errors.logo_height_mobile">
              <input
                v-bind="attrs('logo_height_mobile')"
                v-model.number="form.logo_height_mobile"
                type="number"
                min="16"
                max="96"
                class="input-field"
                dir="ltr"
              />
            </SettingsField>
          </div>
          <SettingsToggle
            v-show="form.logo_display_mode === 'image'"
            v-model="form.logo_show_site_name"
            :label="$t('site_settings.logo_show_site_name')"
            :help="$t('site_settings.logo_show_site_name_help')"
          />
          <SettingsImageField
            v-model="form.favicon_url"
            :label="$t('site_settings.favicon')"
            :help="$t('site_settings.favicon_help')"
          />
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <SettingsField id="primary_color" :label="$t('site_settings.primary_color')" :error="errors.primary_color">
              <div class="flex items-center gap-3">
                <input
                  v-model="form.primary_color"
                  type="color"
                  :aria-label="$t('site_settings.color_picker', { name: $t('site_settings.primary_color') })"
                  class="h-10 w-14 shrink-0 rounded-control border border-slate-200 bg-white"
                />
                <input v-bind="attrs('primary_color')" v-model="form.primary_color" dir="ltr" class="input-field" maxlength="7" />
              </div>
            </SettingsField>
            <SettingsField id="accent_color" :label="$t('site_settings.accent_color')" :error="errors.accent_color">
              <div class="flex items-center gap-3">
                <input
                  v-model="form.accent_color"
                  type="color"
                  :aria-label="$t('site_settings.color_picker', { name: $t('site_settings.accent_color') })"
                  class="h-10 w-14 shrink-0 rounded-control border border-slate-200 bg-white"
                />
                <input v-bind="attrs('accent_color')" v-model="form.accent_color" dir="ltr" class="input-field" maxlength="7" />
              </div>
            </SettingsField>
          </div>
          <div class="overflow-hidden rounded-xl border border-slate-200">
            <div class="border-b border-slate-200">
              <p class="px-4 pt-2 text-xs font-medium text-slate-600">{{ $t('site_settings.preview_desktop') }}</p>
              <div class="flex items-center gap-3 px-4 py-3" :style="{ background: previewPrimary, color: previewForeground }">
                <SiteLogo
                  :settings="previewLogoSettings"
                  :alt="previewName"
                  viewport="desktop"
                  :surface="previewHeaderSurface"
                  :tile-background="previewTileColor"
                />
                <span v-if="showPreviewName" class="font-bold">{{ previewName }}</span>
              </div>
            </div>
            <div>
              <p class="px-4 pt-2 text-xs font-medium text-slate-600">{{ $t('site_settings.preview_mobile') }}</p>
              <div class="flex items-center gap-3 px-4 py-3" :style="{ background: previewPrimary, color: previewForeground }">
                <SiteLogo
                  :settings="previewLogoSettings"
                  :alt="previewName"
                  viewport="mobile"
                  :surface="previewHeaderSurface"
                  :tile-background="previewTileColor"
                />
                <span v-if="showPreviewName" class="font-bold">{{ previewName }}</span>
              </div>
            </div>
            <div class="border-t border-slate-200">
              <p class="px-4 pt-2 text-xs font-medium text-slate-600">{{ $t('site_settings.preview_light_desktop') }}</p>
              <div class="flex items-center gap-3 bg-white px-4 py-3 text-slate-900">
                <SiteLogo
                  :settings="previewLogoSettings"
                  :alt="previewName"
                  viewport="desktop"
                  surface="light"
                  :tile-background="previewTileColor"
                />
                <span v-if="showPreviewName" class="font-bold">{{ previewName }}</span>
              </div>
            </div>
            <div>
              <p class="px-4 pt-2 text-xs font-medium text-slate-600">{{ $t('site_settings.preview_light_mobile') }}</p>
              <div class="flex items-center gap-3 bg-white px-4 py-3 text-slate-900">
                <SiteLogo
                  :settings="previewLogoSettings"
                  :alt="previewName"
                  viewport="mobile"
                  surface="light"
                  :tile-background="previewTileColor"
                />
                <span v-if="showPreviewName" class="font-bold">{{ previewName }}</span>
              </div>
            </div>
            <p class="px-4 py-2 text-xs text-slate-600">{{ $t('site_settings.color_preview') }}</p>
          </div>
        </SettingsSection>

        <SettingsSection
          v-show="activeTab === 'homepage'"
          id="homepage"
          :title="$t('site_settings.homepage')"
          :description="$t('site_settings.homepage_help')"
        >
          <div v-if="activeLanguages.length > 1" class="mb-4">
            <EditableLocaleSwitcher
              v-model="selectedLocale"
              :languages="activeLanguages"
              :aria-label="$t('site_settings.content_language')"
              @update:model-value="setLocale"
            />
          </div>
          <div v-if="currentLocaleFields" :key="`home-${selectedLocale}`" class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <SettingsField
              id="hero_title"
              :label="$t('site_settings.hero_title_label')"
              :error="errors.hero_title"
              :warning="latinScriptWarning(currentLocaleFields.hero_title)"
            >
              <input
                v-model="currentLocaleFields.hero_title"
                v-bind="attrs('hero_title')"
                class="input-field"
                :dir="fieldDirection"
              />
            </SettingsField>
            <SettingsField id="hero_subtitle" :label="$t('site_settings.hero_subtitle_label')" :error="errors.hero_subtitle">
              <textarea
                v-model="currentLocaleFields.hero_subtitle"
                v-bind="attrs('hero_subtitle')"
                class="form-textarea"
                rows="3"
                :dir="fieldDirection"
              />
            </SettingsField>
          </div>
          <SettingsImageField
            v-model="form.hero_image_url"
            :label="$t('site_settings.hero_image')"
            :help="$t('site_settings.hero_image_help')"
          />
        </SettingsSection>

        <SettingsSection
          v-show="activeTab === 'footer'"
          id="footer"
          :title="$t('site_settings.footer')"
          :description="$t('site_settings.footer_help')"
        >
          <div v-if="activeLanguages.length > 1" class="mb-4">
            <EditableLocaleSwitcher
              v-model="selectedLocale"
              :languages="activeLanguages"
              :aria-label="$t('site_settings.content_language')"
              @update:model-value="setLocale"
            />
          </div>
          <div v-if="currentLocaleFields" :key="`footer-${selectedLocale}`" class="grid grid-cols-1 gap-4 md:grid-cols-2">
              <SettingsField
                id="footer_text"
                :label="$t('site_settings.footer_text_label')"
                :error="errors.footer_text"
                :warning="latinScriptWarning(currentLocaleFields.footer_text)"
              >
                <textarea
                  v-model="currentLocaleFields.footer_text"
                  v-bind="attrs('footer_text')"
                  class="form-textarea"
                  rows="3"
                  :dir="fieldDirection"
                />
              </SettingsField>
          </div>
        </SettingsSection>

        <SettingsSection
          v-show="activeTab === 'contact'"
          id="contact"
          :title="$t('site_settings.contact')"
          :description="$t('site_settings.contact_help')"
        >
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <SettingsField id="contact_phone" :label="$t('site_settings.contact_phone')" :error="errors.contact_phone">
              <input dir="ltr" v-bind="attrs('contact_phone')" v-model="form.contact_phone" class="input-field" />
            </SettingsField>
            <SettingsField
              id="contact_email"
              :label="$t('site_settings.contact_email')"
              :help="$t('site_settings.contact_email_help')"
              :error="errors.contact_email"
            >
              <input dir="ltr" v-bind="attrs('contact_email')" v-model="form.contact_email" type="email" class="input-field" />
            </SettingsField>
          </div>
        </SettingsSection>

        <SettingsSection
          v-show="activeTab === 'video-search'"
          id="video-search"
          :title="$t('site_settings.video_search')"
          :description="$t('site_settings.video_search_help')"
        >
          <SettingsToggle
            id="video_self_hosted"
            :model-value="form.video_providers.includes('self_hosted')"
            :label="$t('site_settings.video_self_hosted')"
            @update:model-value="setProvider('self_hosted', $event)"
          />
          <SettingsToggle
            id="video_gumlet"
            :model-value="form.video_providers.includes('gumlet')"
            :label="$t('site_settings.video_gumlet')"
            @update:model-value="setProvider('gumlet', $event)"
          />
          <SettingsToggle
            id="search_indexing"
            v-model="form.search_indexing_enabled"
            :label="$t('site_settings.search_indexing')"
            :help="$t('site_settings.search_indexing_help')"
          />
        </SettingsSection>

        <SettingsSection
          v-show="activeTab === 'users'"
          id="users"
          :title="$t('site_settings.users')"
          :description="$t('site_settings.users_help')"
        >
          <SettingsToggle
            id="delete_user_content"
            v-model="form.delete_user_content"
            :label="$t('site_settings.delete_user_content')"
            :help="$t('site_settings.delete_user_content_help')"
          />
        </SettingsSection>

        <SettingsSection
          v-show="activeTab === 'academic-year'"
          id="academic-year"
          :title="$t('site_settings.academic_year')"
          :description="$t('site_settings.academic_year_help')"
        >
          <p class="text-sm text-slate-700">
            {{ $t('site_settings.academic_year_current') }}:
            <strong>{{ academicYear || $t('site_settings.academic_year_unset') }}</strong>
          </p>
          <button type="button" class="btn-secondary mt-4" :disabled="startingYear" @click="startNextYear">
            {{ $t('site_settings.academic_year_start_next') }}
          </button>
        </SettingsSection>
      </div>
      <SaveBar :dirty="dirty" :message="$t('site_settings.unsaved_count', { count: formatNumber(changedCount) })">
        <button type="button" class="btn-secondary" :disabled="saving || !dirty" @click="discard">{{ $t('common.discard') }}</button>
        <button type="submit" class="btn-primary" :class="{ 'btn-loading': saving }" :disabled="saving || !dirty">
          {{ saving ? $t('common.saving') : $t('common.save') }}
        </button>
      </SaveBar>
    </form>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import api from '@/services/api'
import SiteLogo from '@/components/SiteLogo.vue'
import EditableLocaleSwitcher from '@/components/base/EditableLocaleSwitcher.vue'
import ErrorState from '@/components/base/ErrorState.vue'
import FormErrorSummary from '@/components/base/FormErrorSummary.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import SaveBar from '@/components/base/SaveBar.vue'
import Skeleton from '@/components/base/Skeleton.vue'
import SettingsField from '@/components/settings/SettingsField.vue'
import SettingsImageField from '@/components/settings/SettingsImageField.vue'
import SettingsSection from '@/components/settings/SettingsSection.vue'
import SettingsToggle from '@/components/settings/SettingsToggle.vue'
import { useDirtyGuard } from '@/composables/useDirtyGuard'
import { useEditableContentLocale } from '@/composables/useEditableContentLocale'
import { apiErrorMessage, rules, useFormErrors, type Rule } from '@/composables/useFormErrors'
import { PLATFORM_COLOR_DEFAULTS, foregroundOnBackground } from '@/lib/brandColors'
import { contrastWithWhite, useSiteBrand } from '@/composables/useSiteBrand'
import { logoSurfaceFromHeaderForeground, shouldShowSiteNameBesideLogo, type LogoPresentationSettings } from '@/lib/siteLogo'
import { requestContentLocale, setStoredContentLocale } from '@/lib/contentLocale'
import { confirmAction } from '@/composables/useSwal'
import { useToast } from '@/composables/useToast'
import { activeSiteLocaleCodes } from '@/composables/useSiteLanguages'
import { formatNumber } from '@/utils/format'
import {
  SETTINGS_TRANSLATED_FIELD_KEYS,
  type SettingsTranslatedFieldKey,
  singleLocaleTranslationsPayload,
  translationField,
  translationMap,
} from '@/utils/translationPayload'

type LocaleFields = Record<SettingsTranslatedFieldKey, string>

type SiteSettingsScalars = {
  logo_url: string
  mobile_logo_url: string
  dark_logo_url: string
  dark_mobile_logo_url: string
  favicon_url: string
  logo_display_mode: 'image' | 'text'
  logo_height_desktop: number
  logo_height_mobile: number
  logo_show_site_name: boolean
  primary_color: string
  accent_color: string
  hero_image_url: string
  contact_phone: string
  contact_email: string
  default_language: string
  video_providers: string[]
  search_indexing_enabled: boolean
  delete_user_content: boolean
}

const emptyLocaleFields = (): LocaleFields => ({
  site_name: '',
  site_tagline: '',
  hero_title: '',
  hero_subtitle: '',
  footer_text: '',
})

const emptyScalars = (): SiteSettingsScalars => ({
  logo_url: '',
  mobile_logo_url: '',
  dark_logo_url: '',
  dark_mobile_logo_url: '',
  favicon_url: '',
  logo_display_mode: 'image',
  logo_height_desktop: 40,
  logo_height_mobile: 28,
  logo_show_site_name: false,
  primary_color: PLATFORM_COLOR_DEFAULTS.primary,
  accent_color: PLATFORM_COLOR_DEFAULTS.accent,
  hero_image_url: '',
  contact_phone: '',
  contact_email: '',
  default_language: 'ar',
  video_providers: ['self_hosted', 'gumlet'],
  search_indexing_enabled: true,
  delete_user_content: false,
})

const SECTION_SCALAR_FIELDS: Record<string, (keyof SiteSettingsScalars)[]> = {
  identity: ['default_language'],
  appearance: [
    'logo_url',
    'mobile_logo_url',
    'dark_logo_url',
    'dark_mobile_logo_url',
    'favicon_url',
    'logo_display_mode',
    'logo_height_desktop',
    'logo_height_mobile',
    'logo_show_site_name',
    'primary_color',
    'accent_color',
  ],
  homepage: ['hero_image_url'],
  footer: [],
  contact: ['contact_phone', 'contact_email'],
  'video-search': ['video_providers', 'search_indexing_enabled'],
  users: ['delete_user_content'],
}

const TRANSLATION_FIELD_SECTION: Record<SettingsTranslatedFieldKey, string> = {
  site_name: 'identity',
  site_tagline: 'identity',
  hero_title: 'homepage',
  hero_subtitle: 'homepage',
  footer_text: 'footer',
}

const TAB_IDS = ['identity', 'appearance', 'homepage', 'footer', 'contact', 'video-search', 'users', 'academic-year'] as const
type TabId = (typeof TAB_IDS)[number]

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const { showToast } = useToast()
const { reload } = useSiteBrand()
const { errors, validate, clearError, applyServerErrors } = useFormErrors()
const {
  selectedLocale,
  selectedLanguage,
  activeLanguages,
  defaultSiteLanguage,
  init: initLocales,
  setLocale,
} = useEditableContentLocale({ syncQueryLang: true })

const loading = ref(true)
const loadError = ref(false)
const loadErrorMessage = ref('')
const saving = ref(false)
const academicYear = ref('')
const startingYear = ref(false)
const requestedTab = String(route.query.tab || '')
const activeTab = ref<TabId>(TAB_IDS.includes(requestedTab as TabId) ? (requestedTab as TabId) : 'identity')
const form = reactive<SiteSettingsScalars>(emptyScalars())
const savedScalars = ref<SiteSettingsScalars>(emptyScalars())
const translationsByLocale = reactive<Record<string, LocaleFields>>({})
const savedTranslations = ref<Record<string, LocaleFields>>({})

const sections = computed(() => [
  { id: 'identity' as const, label: t('site_settings.identity') },
  { id: 'appearance' as const, label: t('site_settings.appearance') },
  { id: 'homepage' as const, label: t('site_settings.homepage') },
  { id: 'footer' as const, label: t('site_settings.footer') },
  { id: 'contact' as const, label: t('site_settings.contact') },
  { id: 'video-search' as const, label: t('site_settings.video_search') },
  { id: 'users' as const, label: t('site_settings.users') },
  { id: 'academic-year' as const, label: t('site_settings.academic_year') },
])

const currentLocaleFields = computed(() => {
  const code = selectedLocale.value
  if (!code) {
    return null
  }
  if (!translationsByLocale[code]) {
    translationsByLocale[code] = emptyLocaleFields()
  }
  return translationsByLocale[code]
})

const fieldDirection = computed(() => (selectedLanguage.value?.is_rtl ? 'rtl' : 'ltr'))

const scalarChanged = computed(() =>
  (Object.keys(form) as (keyof SiteSettingsScalars)[]).filter((key) => JSON.stringify(form[key]) !== JSON.stringify(savedScalars.value[key])),
)

const translationLocalesChanged = computed(() => {
  const changed: string[] = []
  for (const code of Object.keys(translationsByLocale)) {
    const current = translationsByLocale[code]
    const saved = savedTranslations.value[code]
    if (!saved) {
      if (SETTINGS_TRANSLATED_FIELD_KEYS.some((field) => current[field]?.trim())) {
        changed.push(code)
      }
      continue
    }
    if (SETTINGS_TRANSLATED_FIELD_KEYS.some((field) => current[field] !== saved[field])) {
      changed.push(code)
    }
  }
  return changed
})

const changedCount = computed(() => scalarChanged.value.length + translationLocalesChanged.value.length)
const dirty = computed(() => !loading.value && !loadError.value && changedCount.value > 0)

const dirtySections = computed(() => {
  const ids = new Set<string>()
  for (const [sectionId, keys] of Object.entries(SECTION_SCALAR_FIELDS)) {
    if (keys.some((key) => scalarChanged.value.includes(key))) {
      ids.add(sectionId)
    }
  }
  const localeCodesWithTranslationChanges = new Set(translationLocalesChanged.value)
  if (localeCodesWithTranslationChanges.size > 0) {
    for (const field of SETTINGS_TRANSLATED_FIELD_KEYS) {
      ids.add(TRANSLATION_FIELD_SECTION[field])
    }
  }
  return ids
})

useDirtyGuard(dirty)

const hexPattern = /^#[0-9A-Fa-f]{6}$/
const previewPrimary = computed(() => (hexPattern.test(form.primary_color) ? form.primary_color : PLATFORM_COLOR_DEFAULTS.primary))
const previewAccent = computed(() => (hexPattern.test(form.accent_color) ? form.accent_color : PLATFORM_COLOR_DEFAULTS.accent))
const previewForeground = computed(() => foregroundOnBackground(previewPrimary.value))
const previewHeaderSurface = computed(() => logoSurfaceFromHeaderForeground(previewForeground.value))
const previewTileColor = computed(() => contrastWithWhite(previewAccent.value))

const previewLogoSettings = computed<LogoPresentationSettings>(() => ({
  logo_url: form.logo_url,
  mobile_logo_url: form.mobile_logo_url,
  dark_logo_url: form.dark_logo_url,
  dark_mobile_logo_url: form.dark_mobile_logo_url,
  logo_display_mode: form.logo_display_mode,
  logo_height_desktop: form.logo_height_desktop,
  logo_height_mobile: form.logo_height_mobile,
  logo_show_site_name: form.logo_show_site_name,
}))

const previewName = computed(() => {
  const fields = translationsByLocale[selectedLocale.value]
  return fields?.site_name?.trim() || ''
})
const showPreviewName = computed(() => shouldShowSiteNameBesideLogo(previewLogoSettings.value) && Boolean(previewName.value))

const snapshot = () => {
  savedScalars.value = { ...form, video_providers: [...form.video_providers] }
  const copy: Record<string, LocaleFields> = {}
  for (const code of Object.keys(translationsByLocale)) {
    copy[code] = { ...translationsByLocale[code] }
  }
  savedTranslations.value = copy
}

const loadTranslationsFromRecord = (data: Record<string, unknown>) => {
  const map = translationMap(data)
  const codes = new Set([...Object.keys(map), ...activeSiteLocaleCodes()])
  for (const code of codes) {
    translationsByLocale[code] = {
      site_name: translationField(data, code, 'site_name'),
      site_tagline: translationField(data, code, 'site_tagline'),
      hero_title: translationField(data, code, 'hero_title'),
      hero_subtitle: translationField(data, code, 'hero_subtitle'),
      footer_text: translationField(data, code, 'footer_text'),
    }
  }
}

const applyData = (data: Record<string, any>) => {
  Object.assign(form, emptyScalars(), {
    logo_url: data.logo_url || '',
    mobile_logo_url: data.mobile_logo_url || '',
    dark_logo_url: data.dark_logo_url || '',
    dark_mobile_logo_url: data.dark_mobile_logo_url || '',
    favicon_url: data.favicon_url || '',
    logo_display_mode: data.logo_display_mode === 'text' ? 'text' : 'image',
    logo_height_desktop: Number(data.logo_height_desktop) || 40,
    logo_height_mobile: Number(data.logo_height_mobile) || 28,
    logo_show_site_name: data.logo_show_site_name === true,
    primary_color: data.primary_color || PLATFORM_COLOR_DEFAULTS.primary,
    accent_color: data.accent_color || PLATFORM_COLOR_DEFAULTS.accent,
    hero_image_url: data.hero_image_url || '',
    contact_phone: data.contact_phone || '',
    contact_email: data.contact_email || '',
    default_language: data.default_language || 'ar',
    video_providers: Array.isArray(data.video_providers) ? ['self_hosted', 'gumlet'].filter((item) => data.video_providers.includes(item)) : [],
    search_indexing_enabled: data.search_indexing_enabled !== false,
    delete_user_content: data.delete_user_content === true,
  })
  loadTranslationsFromRecord(data)
  snapshot()
}

const inactiveLocaleError = (error: unknown) => {
  const response = (error as { response?: { status?: number; data?: { errors?: { content_locale?: unknown } } } })?.response
  return response?.status === 422 && Boolean(response.data?.errors?.content_locale)
}

const loadSettings = async (retried = false) => {
  loading.value = true
  loadError.value = false
  loadErrorMessage.value = ''
  try {
    await initLocales()
    const response = await api.get('/settings')
    applyData(response.data.data || {})
    const year = await api.get('/admin/academic-year')
    academicYear.value = year.data.data?.current_academic_year || response.data.data?.current_academic_year || ''
  } catch (error) {
    if (!retried && inactiveLocaleError(error)) {
      const fallback = defaultSiteLanguage.value?.code || 'ar'
      setStoredContentLocale(fallback)
      await loadSettings(true)
      return
    }
    loadError.value = true
    const locale = requestContentLocale()
    loadErrorMessage.value = inactiveLocaleError(error)
      ? t('site_settings.load_error_locale', { locale })
      : t('site_settings.load_error')
  } finally {
    loading.value = false
  }
}

const startNextYear = async () => {
  const result = await confirmAction({
    title: t('site_settings.academic_year_start_next'),
    text: t('site_settings.academic_year_start_next_text'),
    confirmText: t('site_settings.academic_year_start_next'),
    confirmColor: 'warning',
  })
  if (!result.isConfirmed) return
  startingYear.value = true
  try {
    const response = await api.post('/admin/academic-year/start-next', { confirm: true })
    academicYear.value = response.data.data.current_academic_year
    showToast(t('site_settings.academic_year_started'), 'success')
  } catch (error) {
    showToast(apiErrorMessage(error), 'error')
  } finally {
    startingYear.value = false
  }
}

const switchTab = (id: TabId) => {
  activeTab.value = id
  router.replace({ query: { ...route.query, tab: id } })
}

watch(
  () => route.query.tab,
  (tab) => {
    const next = String(tab || '')
    if (TAB_IDS.includes(next as TabId)) {
      activeTab.value = next as TabId
    }
  },
)

const setProvider = (provider: string, enabled: boolean) => {
  const next = new Set(form.video_providers)
  if (enabled) next.add(provider)
  else next.delete(provider)
  form.video_providers = ['self_hosted', 'gumlet'].filter((item) => next.has(item))
}

const latinScriptWarning = (value: string) =>
  fieldDirection.value === 'ltr' && /[\u0600-\u06FF]/.test(value) ? t('site_settings.english_warning') : undefined

type ValidatableField = keyof SiteSettingsScalars | SettingsTranslatedFieldKey

const attrs = (id: ValidatableField) => ({
  id,
  name: id,
  'aria-invalid': errors.value[id] ? ('true' as const) : undefined,
  'aria-describedby': errors.value[id] ? `${id}-error` : undefined,
})

const onInput = (event: Event) => {
  const name = (event.target as HTMLInputElement).name
  if (name && errors.value[name]) clearError(name)
}

const hex: Rule = (value) => (hexPattern.test(value) ? undefined : t('site_settings.hex_invalid'))

const validationSlice = () => {
  const localeFields = translationsByLocale[selectedLocale.value] || emptyLocaleFields()
  return { ...form, ...localeFields }
}

const buildSchema = (): Record<string, Rule[]> => {
  const requireName = selectedLocale.value === defaultSiteLanguage.value?.code
  return {
    site_name: [...(requireName ? [rules.required] : []), rules.maxLength(255)],
    site_tagline: [rules.maxLength(255)],
    primary_color: [hex],
    accent_color: [hex],
    hero_title: [rules.maxLength(255)],
    hero_subtitle: [rules.maxLength(500)],
    footer_text: [rules.maxLength(500)],
    contact_phone: [rules.maxLength(40)],
    contact_email: [rules.email, rules.maxLength(255)],
  }
}

const tabForErrorKey = (key: string): TabId | undefined => {
  if (key in TRANSLATION_FIELD_SECTION) {
    return TRANSLATION_FIELD_SECTION[key as SettingsTranslatedFieldKey] as TabId
  }
  for (const [sectionId, keys] of Object.entries(SECTION_SCALAR_FIELDS)) {
    if (keys.includes(key as keyof SiteSettingsScalars)) {
      return sectionId as TabId
    }
  }
  if (key.startsWith('translations.')) {
    const field = key.split('.').pop() || ''
    if (field in TRANSLATION_FIELD_SECTION) {
      return TRANSLATION_FIELD_SECTION[field as SettingsTranslatedFieldKey] as TabId
    }
  }
  return undefined
}

const focusErrorTab = () => {
  const key = Object.keys(errors.value)[0]
  if (!key) return
  const tab = tabForErrorKey(key)
  if (tab) switchTab(tab)
}

const discard = () => {
  Object.assign(form, { ...savedScalars.value, video_providers: [...savedScalars.value.video_providers] })
  for (const code of Object.keys(savedTranslations.value)) {
    translationsByLocale[code] = { ...savedTranslations.value[code] }
  }
  clearError()
}

const save = async () => {
  if (saving.value || !validate(validationSlice(), buildSchema())) {
    focusErrorTab()
    return
  }
  saving.value = true
  const localeCode = selectedLocale.value
  const localeFields = translationsByLocale[localeCode] || emptyLocaleFields()
  try {
    await api.put('/settings', {
      logo_url: form.logo_url,
      mobile_logo_url: form.mobile_logo_url,
      dark_logo_url: form.dark_logo_url,
      dark_mobile_logo_url: form.dark_mobile_logo_url,
      favicon_url: form.favicon_url,
      logo_display_mode: form.logo_display_mode,
      logo_height_desktop: form.logo_height_desktop,
      logo_height_mobile: form.logo_height_mobile,
      logo_show_site_name: form.logo_show_site_name,
      primary_color: form.primary_color,
      accent_color: form.accent_color,
      hero_image_url: form.hero_image_url,
      contact_phone: form.contact_phone,
      contact_email: form.contact_email,
      default_language: form.default_language,
      video_providers: [...form.video_providers],
      search_indexing_enabled: form.search_indexing_enabled,
      delete_user_content: form.delete_user_content,
      translations: singleLocaleTranslationsPayload(localeCode, localeFields, activeSiteLocaleCodes()),
    })
    snapshot()
    await reload()
    showToast(t('site_settings.save_success'), 'success')
  } catch (error) {
    if (applyServerErrors(error)) {
      focusErrorTab()
    } else {
      showToast(apiErrorMessage(error, t('site_settings.save_error')), 'error')
    }
  } finally {
    saving.value = false
  }
}

onMounted(loadSettings)
</script>