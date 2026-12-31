<template>
  <label v-if="languages.length > 1" class="inline-flex items-center gap-2 text-sm">
    <span class="hidden sm:inline" :class="inverse ? 'text-white/90' : 'text-slate-600'">
      {{ uiLocale === 'ar' ? 'لغة المحتوى' : 'Content' }}
    </span>
    <select
      class="h-10 rounded-control border px-2 text-sm"
      :class="inverse ? 'border-white/30 bg-white text-slate-800' : 'border-slate-300 bg-white text-slate-700'"
      :value="contentLocale"
      :aria-label="uiLocale === 'ar' ? 'لغة المحتوى' : 'Content language'"
      @change="onChange"
    >
      <option v-for="language in languages" :key="language.code" :value="language.code">
        {{ language.native_name || language.name || language.code }}
      </option>
    </select>
  </label>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { i18n } from '@/i18n'
import { requestContentLocale, setStoredContentLocale } from '@/lib/contentLocale'
import { useSiteLanguages } from '@/composables/useSiteLanguages'

defineProps<{ inverse?: boolean }>()

const uiLocale = i18n.global.locale
const contentLocale = ref(requestContentLocale())
const { activeLanguages, loadLanguages } = useSiteLanguages()
const languages = activeLanguages

const onChange = (event: Event) => {
  const value = (event.target as HTMLSelectElement).value
  if (!languages.value.some((language) => language.code === value)) {
    return
  }
  contentLocale.value = value
  setStoredContentLocale(value)
  window.location.reload()
}

onMounted(async () => {
  await loadLanguages()
  const allowed = languages.value.map((language) => language.code)
  if (allowed.length && !allowed.includes(contentLocale.value)) {
    const next = languages.value.find((language) => language.is_default)?.code || allowed[0]
    setStoredContentLocale(next)
    contentLocale.value = next
    window.location.reload()
  }
})
</script>
