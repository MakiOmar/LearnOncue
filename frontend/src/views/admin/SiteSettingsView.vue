<template>
  <div class="space-y-6 pb-4">
    <div>
      <h1 class="text-3xl font-bold text-slate-900">{{ $t('site_settings.title') }}</h1>
      <p class="mt-2 text-slate-600">{{ $t('site_settings.description') }}</p>
    </div>

    <div v-if="loading" class="bg-white rounded-2xl border border-slate-100 p-8 text-center text-slate-600">
      {{ $t('common.loading') }}
    </div>

    <div v-else-if="loadError" class="bg-white rounded-2xl border border-red-100 p-8 text-center space-y-4">
      <p class="text-red-700">{{ $t('site_settings.load_error') }}</p>
      <button type="button" class="btn-primary" @click="loadSettings">{{ $t('common.retry') }}</button>
    </div>

    <template v-else>
      <nav class="flex gap-2 overflow-x-auto pb-1" :aria-label="$t('site_settings.sections')">
        <button
          v-for="section in sections"
          :key="section.id"
          type="button"
          class="min-h-10 shrink-0 rounded-xl px-4 py-2 text-sm font-medium border"
          :class="activeSection === section.id ? 'bg-primary-600 text-white border-primary-600' : 'bg-white text-slate-700 border-slate-200'"
          @click="scrollToSection(section.id)"
        >
          {{ section.label }}
        </button>
      </nav>

      <form class="space-y-6 pb-32 sm:pb-28" @submit.prevent="save">
        <SettingsSection id="identity" :title="$t('site_settings.identity')" :description="$t('site_settings.identity_help')">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <SettingsField id="site_name" :label="$t('site_settings.site_name')" :error="errors.site_name" required>
              <input id="site_name" v-model="form.site_name" class="input-field w-full" />
            </SettingsField>
            <SettingsField id="site_name_ar" :label="$t('site_settings.site_name_ar')">
              <input id="site_name_ar" v-model="form.site_name_ar" class="input-field w-full" />
            </SettingsField>
            <SettingsField id="site_tagline" :label="$t('site_settings.site_tagline')">
              <input id="site_tagline" v-model="form.site_tagline" class="input-field w-full" />
            </SettingsField>
            <SettingsField id="site_tagline_ar" :label="$t('site_settings.site_tagline_ar')">
              <input id="site_tagline_ar" v-model="form.site_tagline_ar" class="input-field w-full" />
            </SettingsField>
          </div>
          <SettingsField id="default_language" :label="$t('site_settings.default_language')">
            <select id="default_language" v-model="form.default_language" class="form-select w-full">
              <option value="ar">{{ $t('language.arabic') }}</option>
              <option value="en">{{ $t('language.english') }}</option>
            </select>
          </SettingsField>
        </SettingsSection>

        <SettingsSection id="appearance" :title="$t('site_settings.appearance')" :description="$t('site_settings.appearance_help')">
          <SettingsImageField v-model="form.logo_url" :label="$t('site_settings.logo')" :help="$t('site_settings.logo_help')" />
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <SettingsField id="primary_color" :label="$t('site_settings.primary_color')" :error="errors.primary_color">
              <div class="flex items-center gap-3">
                <input id="primary_color" v-model="form.primary_color" type="color" class="h-11 w-16 rounded-lg border border-slate-200 bg-white" />
                <input v-model="form.primary_color" class="input-field w-full" maxlength="7" />
              </div>
            </SettingsField>
            <SettingsField id="accent_color" :label="$t('site_settings.accent_color')" :error="errors.accent_color">
              <div class="flex items-center gap-3">
                <input id="accent_color" v-model="form.accent_color" type="color" class="h-11 w-16 rounded-lg border border-slate-200 bg-white" />
                <input v-model="form.accent_color" class="input-field w-full" maxlength="7" />
              </div>
            </SettingsField>
          </div>
          <div class="rounded-xl overflow-hidden border border-slate-200">
            <div class="px-4 py-3 text-white flex items-center gap-3" :style="{ background: previewPrimary }">
              <div class="h-9 w-9 rounded-xl flex items-center justify-center font-bold" :style="{ background: previewAccent }">
                {{ previewInitial }}
              </div>
              <span class="font-bold">{{ previewName }}</span>
            </div>
            <p class="px-4 py-2 text-xs text-slate-500">{{ $t('site_settings.color_preview') }}</p>
          </div>
        </SettingsSection>

        <SettingsSection id="homepage" :title="$t('site_settings.homepage')" :description="$t('site_settings.homepage_help')">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <SettingsField id="hero_title" :label="$t('site_settings.hero_title')">
              <input id="hero_title" v-model="form.hero_title" class="input-field w-full" />
            </SettingsField>
            <SettingsField id="hero_title_ar" :label="$t('site_settings.hero_title_ar')">
              <input id="hero_title_ar" v-model="form.hero_title_ar" class="input-field w-full" />
            </SettingsField>
            <SettingsField id="hero_subtitle" :label="$t('site_settings.hero_subtitle')">
              <textarea id="hero_subtitle" v-model="form.hero_subtitle" class="input-field w-full" rows="3" />
            </SettingsField>
            <SettingsField id="hero_subtitle_ar" :label="$t('site_settings.hero_subtitle_ar')">
              <textarea id="hero_subtitle_ar" v-model="form.hero_subtitle_ar" class="input-field w-full" rows="3" />
            </SettingsField>
          </div>
          <SettingsImageField v-model="form.hero_image_url" :label="$t('site_settings.hero_image')" :help="$t('site_settings.hero_image_help')" />
        </SettingsSection>

        <SettingsSection id="footer" :title="$t('site_settings.footer')" :description="$t('site_settings.footer_help')">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <SettingsField id="footer_text" :label="$t('site_settings.footer_text')">
              <textarea id="footer_text" v-model="form.footer_text" class="input-field w-full" rows="3" />
            </SettingsField>
            <SettingsField id="footer_text_ar" :label="$t('site_settings.footer_text_ar')">
              <textarea id="footer_text_ar" v-model="form.footer_text_ar" class="input-field w-full" rows="3" />
            </SettingsField>
            <SettingsField id="social_facebook" :label="$t('site_settings.social_facebook')">
              <input id="social_facebook" v-model="form.social_facebook" type="url" class="input-field w-full" />
            </SettingsField>
            <SettingsField id="social_x" :label="$t('site_settings.social_x')">
              <input id="social_x" v-model="form.social_x" type="url" class="input-field w-full" />
            </SettingsField>
            <SettingsField id="social_youtube" :label="$t('site_settings.social_youtube')">
              <input id="social_youtube" v-model="form.social_youtube" type="url" class="input-field w-full" />
            </SettingsField>
            <SettingsField id="social_instagram" :label="$t('site_settings.social_instagram')">
              <input id="social_instagram" v-model="form.social_instagram" type="url" class="input-field w-full" />
            </SettingsField>
          </div>
        </SettingsSection>

        <SettingsSection id="contact" :title="$t('site_settings.contact')" :description="$t('site_settings.contact_help')">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <SettingsField id="contact_phone" :label="$t('site_settings.contact_phone')">
              <input id="contact_phone" v-model="form.contact_phone" class="input-field w-full" />
            </SettingsField>
            <SettingsField id="contact_email" :label="$t('site_settings.contact_email')" :help="$t('site_settings.contact_email_help')" :error="errors.contact_email">
              <input id="contact_email" v-model="form.contact_email" type="email" class="input-field w-full" />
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

        <SettingsSaveBar :dirty="dirty" :saving="saving" @save="save" @discard="discard" />
      </form>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { onBeforeRouteLeave } from 'vue-router'
import { useI18n } from 'vue-i18n'
import api from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useSwal } from '@/composables/useSwal'
import { useSiteBrand } from '@/composables/useSiteBrand'
import SettingsSection from '@/components/settings/SettingsSection.vue'
import SettingsField from '@/components/settings/SettingsField.vue'
import SettingsToggle from '@/components/settings/SettingsToggle.vue'
import SettingsImageField from '@/components/settings/SettingsImageField.vue'
import SettingsSaveBar from '@/components/settings/SettingsSaveBar.vue'

type SiteSettingsForm = {
  site_name: string
  site_name_ar: string
  site_tagline: string
  site_tagline_ar: string
  logo_url: string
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
  primary_color: '#1E1B4B',
  accent_color: '#0D9488',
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

const { t, locale } = useI18n()
const { showToast } = useToast()
const { showConfirm } = useSwal()
const { reload } = useSiteBrand()

const loading = ref(true)
const loadError = ref(false)
const saving = ref(false)
const activeSection = ref('identity')
const form = reactive<SiteSettingsForm>(emptyForm())
const savedSnapshot = ref('')
const errors = reactive({
  site_name: '',
  primary_color: '',
  accent_color: '',
  contact_email: ''
})

const sections = computed(() => [
  { id: 'identity', label: t('site_settings.identity') },
  { id: 'appearance', label: t('site_settings.appearance') },
  { id: 'homepage', label: t('site_settings.homepage') },
  { id: 'footer', label: t('site_settings.footer') },
  { id: 'contact', label: t('site_settings.contact') },
  { id: 'video-search', label: t('site_settings.video_search') }
])

const dirty = computed(() => JSON.stringify(form) !== savedSnapshot.value)
const hexPattern = /^#[0-9A-Fa-f]{6}$/
const previewPrimary = computed(() => hexPattern.test(form.primary_color) ? form.primary_color : '#1E1B4B')
const previewAccent = computed(() => hexPattern.test(form.accent_color) ? form.accent_color : '#0D9488')
const previewName = computed(() => {
  if (locale.value === 'ar') return form.site_name_ar || form.site_name || 'LearnOnCue'
  return form.site_name || form.site_name_ar || 'LearnOnCue'
})
const previewInitial = computed(() => previewName.value.charAt(0))

const snapshot = () => {
  savedSnapshot.value = JSON.stringify(form)
}

const applyData = (data: Record<string, any>) => {
  Object.assign(form, emptyForm(), {
    site_name: data.site_name || '',
    site_name_ar: data.site_name_ar || '',
    site_tagline: data.site_tagline || '',
    site_tagline_ar: data.site_tagline_ar || '',
    logo_url: data.logo_url || '',
    primary_color: data.primary_color || '#1E1B4B',
    accent_color: data.accent_color || '#0D9488',
    hero_title: data.hero_title || '',
    hero_title_ar: data.hero_title_ar || '',
    hero_subtitle: data.hero_subtitle || '',
    hero_subtitle_ar: data.hero_subtitle_ar || '',
    hero_image_url: data.hero_image_url || '',
    footer_text: data.footer_text || '',
    footer_text_ar: data.footer_text_ar || '',
    social_facebook: data.social_facebook || '',
    social_x: data.social_x || '',
    social_youtube: data.social_youtube || '',
    social_instagram: data.social_instagram || '',
    contact_phone: data.contact_phone || '',
    contact_email: data.contact_email || '',
    default_language: data.default_language || 'ar',
    video_providers: Array.isArray(data.video_providers) ? [...data.video_providers] : [],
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
}

const setProvider = (provider: string, enabled: boolean) => {
  const next = form.video_providers.filter((item) => item !== provider)
  if (enabled) next.push(provider)
  form.video_providers = next
}

const scrollToSection = (id: string) => {
  activeSection.value = id
  document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

const validate = () => {
  errors.site_name = form.site_name.trim() ? '' : t('site_settings.site_name_required')
  errors.primary_color = hexPattern.test(form.primary_color) ? '' : t('site_settings.hex_invalid')
  errors.accent_color = hexPattern.test(form.accent_color) ? '' : t('site_settings.hex_invalid')
  errors.contact_email = !form.contact_email || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.contact_email)
    ? ''
    : t('site_settings.email_invalid')
  return !errors.site_name && !errors.primary_color && !errors.accent_color && !errors.contact_email
}

const discard = () => {
  if (!savedSnapshot.value) return
  Object.assign(form, JSON.parse(savedSnapshot.value))
  errors.site_name = ''
  errors.primary_color = ''
  errors.accent_color = ''
  errors.contact_email = ''
}

const save = async () => {
  if (!validate() || saving.value) return
  saving.value = true
  try {
    await api.put('/settings', { ...form, video_providers: [...form.video_providers] })
    snapshot()
    await reload()
    showToast(t('site_settings.save_success'), 'success')
  } catch (error: any) {
    const message = error.response?.data?.message || t('site_settings.save_error')
    showToast(message, 'error')
  } finally {
    saving.value = false
  }
}

const onBeforeUnload = (event: BeforeUnloadEvent) => {
  if (!dirty.value) return
  event.preventDefault()
  event.returnValue = ''
}

onMounted(() => {
  loadSettings()
  window.addEventListener('beforeunload', onBeforeUnload)
})

onBeforeUnmount(() => {
  window.removeEventListener('beforeunload', onBeforeUnload)
})

onBeforeRouteLeave(async () => {
  if (!dirty.value) return true
  const result = await showConfirm({
    title: t('common.unsaved_changes'),
    text: t('site_settings.leave_unsaved'),
    confirmText: t('common.leave_page'),
    confirmColor: 'red'
  })
  return result.isConfirmed
})
</script>
