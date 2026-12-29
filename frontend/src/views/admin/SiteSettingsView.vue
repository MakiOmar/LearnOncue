<template>
  <div>
    <PageHeader :title="$t('site_settings.title')" :subtitle="$t('site_settings.description')">
      <template v-if="!loading && !loadError" #tabs>
        <nav class="flex flex-wrap gap-x-1 border-b border-slate-200" :aria-label="$t('site_settings.sections')">
          <a
            v-for="section in sections"
            :key="section.id"
            :href="`?tab=${section.id}`"
            class="-mb-px inline-flex min-h-10 items-center gap-1.5 border-b-2 px-3 text-sm transition-colors"
            :class="activeSection === section.id ? 'border-primary-700 font-semibold text-primary-800' : 'border-transparent font-medium text-slate-600 hover:text-slate-900'"
            :aria-current="activeSection === section.id ? 'page' : undefined"
            @click.prevent="scrollToSection(section.id)"
          >
            {{ section.label }}
            <template v-if="dirtySections.has(section.id)">
              <span class="forced-dot h-1.5 w-1.5 rounded-full bg-amber-600" aria-hidden="true" />
              <span class="sr-only">{{ $t('common.unsaved_changes') }}</span>
            </template>
          </a>
        </nav>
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
      <ErrorState :message="$t('site_settings.load_error')" @retry="loadSettings" />
    </div>

    <form v-else novalidate @submit.prevent="save" @input="onInput">
      <FormErrorSummary :errors="errors" class="mb-6" />
      <div class="space-y-6">
        <SettingsSection id="identity" :title="$t('site_settings.identity')" :description="$t('site_settings.identity_help')">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <SettingsField id="site_name" :label="$t('site_settings.site_name')" required :error="errors.site_name" :warning="latinWarning(form.site_name)">
              <input dir="ltr" v-bind="attrs('site_name')" v-model="form.site_name" class="input-field" />
            </SettingsField>
            <SettingsField id="site_name_ar" :label="$t('site_settings.site_name_ar')" :error="errors.site_name_ar">
              <input dir="rtl" v-bind="attrs('site_name_ar')" v-model="form.site_name_ar" class="input-field" />
            </SettingsField>
            <SettingsField id="site_tagline" :label="$t('site_settings.site_tagline')" :error="errors.site_tagline" :warning="latinWarning(form.site_tagline)">
              <input dir="ltr" v-bind="attrs('site_tagline')" v-model="form.site_tagline" class="input-field" />
            </SettingsField>
            <SettingsField id="site_tagline_ar" :label="$t('site_settings.site_tagline_ar')" :error="errors.site_tagline_ar">
              <input dir="rtl" v-bind="attrs('site_tagline_ar')" v-model="form.site_tagline_ar" class="input-field" />
            </SettingsField>
          </div>
          <SettingsField id="default_language" :label="$t('site_settings.default_language')" :error="errors.default_language">
            <select v-bind="attrs('default_language')" v-model="form.default_language" class="form-select">
              <option value="ar">{{ $t('language.arabic') }}</option>
              <option value="en">{{ $t('language.english') }}</option>
            </select>
          </SettingsField>
        </SettingsSection>

        <SettingsSection id="appearance" :title="$t('site_settings.appearance')" :description="$t('site_settings.appearance_help')">
          <SettingsImageField v-model="form.logo_url" :label="$t('site_settings.logo')" :help="$t('site_settings.logo_help')" />
          <SettingsImageField v-model="form.mobile_logo_url" :label="$t('site_settings.mobile_logo')" :help="$t('site_settings.mobile_logo_help')" />
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <SettingsField id="primary_color" :label="$t('site_settings.primary_color')" :error="errors.primary_color">
              <div class="flex items-center gap-3">
                <input v-model="form.primary_color" type="color" :aria-label="$t('site_settings.color_picker', { name: $t('site_settings.primary_color') })" class="h-10 w-14 shrink-0 rounded-control border border-slate-200 bg-white" />
                <input v-bind="attrs('primary_color')" v-model="form.primary_color" dir="ltr" class="input-field" maxlength="7" />
              </div>
            </SettingsField>
            <SettingsField id="accent_color" :label="$t('site_settings.accent_color')" :error="errors.accent_color">
              <div class="flex items-center gap-3">
                <input v-model="form.accent_color" type="color" :aria-label="$t('site_settings.color_picker', { name: $t('site_settings.accent_color') })" class="h-10 w-14 shrink-0 rounded-control border border-slate-200 bg-white" />
                <input v-bind="attrs('accent_color')" v-model="form.accent_color" dir="ltr" class="input-field" maxlength="7" />
              </div>
            </SettingsField>
          </div>
          <div class="rounded-xl overflow-hidden border border-slate-200">
            <div class="px-4 py-3 text-white flex items-center gap-3" :style="{ background: previewPrimary }">
              <div class="h-9 w-9 rounded-xl flex items-center justify-center font-bold" :style="{ background: contrastWithWhite(previewAccent) }">
                {{ previewInitial }}
              </div>
              <span class="font-bold">{{ previewName }}</span>
            </div>
            <p class="px-4 py-2 text-xs text-slate-600">{{ $t('site_settings.color_preview') }}</p>
          </div>
        </SettingsSection>

        <SettingsSection id="homepage" :title="$t('site_settings.homepage')" :description="$t('site_settings.homepage_help')">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <SettingsField id="hero_title" :label="$t('site_settings.hero_title')" :error="errors.hero_title" :warning="latinWarning(form.hero_title)">
              <input dir="ltr" v-bind="attrs('hero_title')" v-model="form.hero_title" class="input-field" />
            </SettingsField>
            <SettingsField id="hero_title_ar" :label="$t('site_settings.hero_title_ar')" :error="errors.hero_title_ar">
              <input dir="rtl" v-bind="attrs('hero_title_ar')" v-model="form.hero_title_ar" class="input-field" />
            </SettingsField>
            <SettingsField id="hero_subtitle" :label="$t('site_settings.hero_subtitle')" :error="errors.hero_subtitle" :warning="latinWarning(form.hero_subtitle)">
              <textarea dir="ltr" v-bind="attrs('hero_subtitle')" v-model="form.hero_subtitle" class="form-textarea" rows="3" />
            </SettingsField>
            <SettingsField id="hero_subtitle_ar" :label="$t('site_settings.hero_subtitle_ar')" :error="errors.hero_subtitle_ar">
              <textarea dir="rtl" v-bind="attrs('hero_subtitle_ar')" v-model="form.hero_subtitle_ar" class="form-textarea" rows="3" />
            </SettingsField>
          </div>
          <SettingsImageField v-model="form.hero_image_url" :label="$t('site_settings.hero_image')" :help="$t('site_settings.hero_image_help')" />
        </SettingsSection>

        <SettingsSection id="footer" :title="$t('site_settings.footer')" :description="$t('site_settings.footer_help')">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <SettingsField id="footer_text" :label="$t('site_settings.footer_text')" :error="errors.footer_text" :warning="latinWarning(form.footer_text)">
              <textarea dir="ltr" v-bind="attrs('footer_text')" v-model="form.footer_text" class="form-textarea" rows="3" />
            </SettingsField>
            <SettingsField id="footer_text_ar" :label="$t('site_settings.footer_text_ar')" :error="errors.footer_text_ar">
              <textarea dir="rtl" v-bind="attrs('footer_text_ar')" v-model="form.footer_text_ar" class="form-textarea" rows="3" />
            </SettingsField>
            <SettingsField id="social_facebook" :label="$t('site_settings.social_facebook')" :error="errors.social_facebook">
              <input dir="ltr" v-bind="attrs('social_facebook')" v-model="form.social_facebook" type="url" class="input-field" />
            </SettingsField>
            <SettingsField id="social_x" :label="$t('site_settings.social_x')" :error="errors.social_x">
              <input dir="ltr" v-bind="attrs('social_x')" v-model="form.social_x" type="url" class="input-field" />
            </SettingsField>
            <SettingsField id="social_youtube" :label="$t('site_settings.social_youtube')" :error="errors.social_youtube">
              <input dir="ltr" v-bind="attrs('social_youtube')" v-model="form.social_youtube" type="url" class="input-field" />
            </SettingsField>
            <SettingsField id="social_instagram" :label="$t('site_settings.social_instagram')" :error="errors.social_instagram">
              <input dir="ltr" v-bind="attrs('social_instagram')" v-model="form.social_instagram" type="url" class="input-field" />
            </SettingsField>
          </div>
        </SettingsSection>

        <SettingsSection id="contact" :title="$t('site_settings.contact')" :description="$t('site_settings.contact_help')">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <SettingsField id="contact_phone" :label="$t('site_settings.contact_phone')" :error="errors.contact_phone">
              <input dir="ltr" v-bind="attrs('contact_phone')" v-model="form.contact_phone" class="input-field" />
            </SettingsField>
            <SettingsField id="contact_email" :label="$t('site_settings.contact_email')" :help="$t('site_settings.contact_email_help')" :error="errors.contact_email">
              <input dir="ltr" v-bind="attrs('contact_email')" v-model="form.contact_email" type="email" class="input-field" />
            </SettingsField>
          </div>
        </SettingsSection>

        <SettingsSection id="video-search" :title="$t('site_settings.video_search')" :description="$t('site_settings.video_search_help')">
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

      </div>
      <SaveBar :dirty="dirty" :message="$t('site_settings.unsaved_count', { count: formatNumber(changed.length) })">
        <button type="button" class="btn-secondary" :disabled="saving || !dirty" @click="discard">{{ $t('common.discard') }}</button>
        <button type="submit" class="btn-primary" :class="{ 'btn-loading': saving }" :disabled="saving || !dirty">{{ saving ? $t('common.saving') : $t('common.save') }}</button>
      </SaveBar>
    </form>
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import api from '@/services/api'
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
import { apiErrorMessage, rules, useFormErrors, type Rule } from '@/composables/useFormErrors'
import { PLATFORM_COLOR_DEFAULTS, PLATFORM_NAME_FALLBACK } from '@/lib/brandColors'
import { contrastWithWhite, useSiteBrand } from '@/composables/useSiteBrand'
import { useToast } from '@/composables/useToast'
import { formatNumber } from '@/utils/format'
import { settingsTranslationsPayload, translationField } from '@/utils/translationPayload'
import { activeSiteLocaleCodes } from '@/composables/useSiteLanguages'

type SiteSettingsForm = {
  site_name: string
  site_name_ar: string
  site_tagline: string
  site_tagline_ar: string
  logo_url: string
  mobile_logo_url: string
  primary_color: string
  accent_color: string
  hero_title: string
  hero_title_ar: string
  hero_subtitle: string
  hero_subtitle_ar: string
  hero_image_url: string
  footer_text: string
  footer_text_ar: string
  social_facebook: string
  social_x: string
  social_youtube: string
  social_instagram: string
  contact_phone: string
  contact_email: string
  default_language: string
  video_providers: string[]
  search_indexing_enabled: boolean
}

const emptyForm = (): SiteSettingsForm => ({
  site_name: '',
  site_name_ar: '',
  site_tagline: '',
  site_tagline_ar: '',
  logo_url: '',
  mobile_logo_url: '',
  primary_color: PLATFORM_COLOR_DEFAULTS.primary,
  accent_color: PLATFORM_COLOR_DEFAULTS.accent,
  hero_title: '',
  hero_title_ar: '',
  hero_subtitle: '',
  hero_subtitle_ar: '',
  hero_image_url: '',
  footer_text: '',
  footer_text_ar: '',
  social_facebook: '',
  social_x: '',
  social_youtube: '',
  social_instagram: '',
  contact_phone: '',
  contact_email: '',
  default_language: 'ar',
  video_providers: ['self_hosted', 'gumlet'],
  search_indexing_enabled: true
})

const SECTION_FIELDS: Record<string, (keyof SiteSettingsForm)[]> = {
  identity: ['site_name', 'site_name_ar', 'site_tagline', 'site_tagline_ar', 'default_language'],
  appearance: ['logo_url', 'mobile_logo_url', 'primary_color', 'accent_color'],
  homepage: ['hero_title', 'hero_title_ar', 'hero_subtitle', 'hero_subtitle_ar', 'hero_image_url'],
  footer: ['footer_text', 'footer_text_ar', 'social_facebook', 'social_x', 'social_youtube', 'social_instagram'],
  contact: ['contact_phone', 'contact_email'],
  'video-search': ['video_providers', 'search_indexing_enabled'],
}

const { t, locale } = useI18n()
const route = useRoute()
const router = useRouter()
const { showToast } = useToast()
const { reload } = useSiteBrand()
const { errors, validate, clearError, applyServerErrors } = useFormErrors()

const loading = ref(true)
const loadError = ref(false)
const saving = ref(false)
const requested = String(route.query.tab || '')
const activeSection = ref(requested in SECTION_FIELDS ? requested : 'identity')
const form = reactive<SiteSettingsForm>(emptyForm())
const saved = ref<SiteSettingsForm>(emptyForm())

const sections = computed(() => [
  { id: 'identity', label: t('site_settings.identity') },
  { id: 'appearance', label: t('site_settings.appearance') },
  { id: 'homepage', label: t('site_settings.homepage') },
  { id: 'footer', label: t('site_settings.footer') },
  { id: 'contact', label: t('site_settings.contact') },
  { id: 'video-search', label: t('site_settings.video_search') }
])

const changed = computed(() =>
  (Object.keys(form) as (keyof SiteSettingsForm)[]).filter((key) => JSON.stringify(form[key]) !== JSON.stringify(saved.value[key])),
)
const dirty = computed(() => !loading.value && !loadError.value && changed.value.length > 0)
const dirtySections = computed(() => new Set(Object.keys(SECTION_FIELDS).filter((id) => SECTION_FIELDS[id].some((key) => changed.value.includes(key)))))
useDirtyGuard(dirty)

const hexPattern = /^#[0-9A-Fa-f]{6}$/
const previewPrimary = computed(() => (hexPattern.test(form.primary_color) ? form.primary_color : PLATFORM_COLOR_DEFAULTS.primary))
const previewAccent = computed(() => (hexPattern.test(form.accent_color) ? form.accent_color : PLATFORM_COLOR_DEFAULTS.accent))
const previewName = computed(() => {
  if (locale.value === 'ar') return form.site_name_ar || PLATFORM_NAME_FALLBACK.ar
  return form.site_name || PLATFORM_NAME_FALLBACK.en
})
const previewInitial = computed(() => previewName.value.charAt(0))

const snapshot = () => {
  saved.value = { ...form, video_providers: [...form.video_providers] }
}

const applyData = (data: Record<string, any>) => {
  Object.assign(form, emptyForm(), {
    site_name: translationField(data, 'en', 'site_name'),
    site_name_ar: translationField(data, 'ar', 'site_name'),
    site_tagline: translationField(data, 'en', 'site_tagline'),
    site_tagline_ar: translationField(data, 'ar', 'site_tagline'),
    logo_url: data.logo_url || '',
    mobile_logo_url: data.mobile_logo_url || '',
    primary_color: data.primary_color || PLATFORM_COLOR_DEFAULTS.primary,
    accent_color: data.accent_color || PLATFORM_COLOR_DEFAULTS.accent,
    hero_title: translationField(data, 'en', 'hero_title'),
    hero_title_ar: translationField(data, 'ar', 'hero_title'),
    hero_subtitle: translationField(data, 'en', 'hero_subtitle'),
    hero_subtitle_ar: translationField(data, 'ar', 'hero_subtitle'),
    hero_image_url: data.hero_image_url || '',
    footer_text: translationField(data, 'en', 'footer_text'),
    footer_text_ar: translationField(data, 'ar', 'footer_text'),
    social_facebook: data.social_facebook || '',
    social_x: data.social_x || '',
    social_youtube: data.social_youtube || '',
    social_instagram: data.social_instagram || '',
    contact_phone: data.contact_phone || '',
    contact_email: data.contact_email || '',
    default_language: data.default_language || 'ar',
    video_providers: Array.isArray(data.video_providers) ? ['self_hosted', 'gumlet'].filter((item) => data.video_providers.includes(item)) : [],
    search_indexing_enabled: data.search_indexing_enabled !== false
  })
  snapshot()
}

const loadSettings = async () => {
  loading.value = true
  loadError.value = false
  try {
    const response = await api.get('/settings')
    applyData(response.data.data || {})
  } catch {
    loadError.value = true
  } finally {
    loading.value = false
  }
  if (!loadError.value && requested in SECTION_FIELDS && activeSection.value !== 'identity') {
    await nextTick()
    document.getElementById(activeSection.value)?.scrollIntoView({ block: 'start' })
  }
}

const setProvider = (provider: string, enabled: boolean) => {
  const next = new Set(form.video_providers)
  if (enabled) next.add(provider)
  else next.delete(provider)
  form.video_providers = ['self_hosted', 'gumlet'].filter((item) => next.has(item))
}

const scrollToSection = (id: string) => {
  activeSection.value = id
  router.replace({ query: { ...route.query, tab: id } })
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  document.getElementById(id)?.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' })
}

const latinWarning = (value: string) => (/[\u0600-\u06FF]/.test(value) ? t('site_settings.english_warning') : undefined)

const attrs = (id: keyof SiteSettingsForm) => ({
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
const schema: Record<string, Rule[]> = {
  site_name: [rules.maxLength(255)],
  site_name_ar: [rules.required, rules.maxLength(255)],
  site_tagline: [rules.maxLength(255)],
  site_tagline_ar: [rules.maxLength(255)],
  primary_color: [hex],
  accent_color: [hex],
  hero_title: [rules.maxLength(255)],
  hero_title_ar: [rules.maxLength(255)],
  hero_subtitle: [rules.maxLength(500)],
  hero_subtitle_ar: [rules.maxLength(500)],
  footer_text: [rules.maxLength(500)],
  footer_text_ar: [rules.maxLength(500)],
  social_facebook: [rules.maxLength(500)],
  social_x: [rules.maxLength(500)],
  social_youtube: [rules.maxLength(500)],
  social_instagram: [rules.maxLength(500)],
  contact_phone: [rules.maxLength(40)],
  contact_email: [rules.email, rules.maxLength(255)],
}

const discard = () => {
  Object.assign(form, { ...saved.value, video_providers: [...saved.value.video_providers] })
  clearError()
}

const save = async () => {
  if (saving.value || !validate(form, schema)) return
  saving.value = true
  try {
    await api.put('/settings', {
      logo_url: form.logo_url,
      mobile_logo_url: form.mobile_logo_url,
      primary_color: form.primary_color,
      accent_color: form.accent_color,
      hero_image_url: form.hero_image_url,
      social_facebook: form.social_facebook,
      social_x: form.social_x,
      social_youtube: form.social_youtube,
      social_instagram: form.social_instagram,
      contact_phone: form.contact_phone,
      contact_email: form.contact_email,
      default_language: form.default_language,
      video_providers: [...form.video_providers],
      search_indexing_enabled: form.search_indexing_enabled,
      translations: settingsTranslationsPayload(form, activeSiteLocaleCodes()),
    })
    snapshot()
    await reload()
    showToast(t('site_settings.save_success'), 'success')
  } catch (error) {
    if (!applyServerErrors(error)) showToast(apiErrorMessage(error, t('site_settings.save_error')), 'error')
  } finally {
    saving.value = false
  }
}

onMounted(loadSettings)
</script>
