<template>
  <label class="inline-flex items-center gap-2 text-sm">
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
import axios from 'axios'

defineProps<{ inverse?: boolean }>()

const uiLocale = i18n.global.locale
const contentLocale = ref(localStorage.getItem('contentLocale') || String(uiLocale.value || 'ar'))
const languages = ref<Array<{ code: string; name?: string; native_name?: string }>>([
  { code: 'ar', native_name: 'العربية' },
  { code: 'en', native_name: 'English' },
])

const onChange = (event: Event) => {
  const value = (event.target as HTMLSelectElement).value
  contentLocale.value = value
  localStorage.setItem('contentLocale', value)
  window.location.reload()
}

onMounted(async () => {
  try {
    const response = await axios.get('/api/languages')
    const rows = response.data?.data
    if (Array.isArray(rows) && rows.length) {
      languages.value = rows.filter((row: { is_active?: boolean }) => row.is_active !== false)
    }
  } catch {
    // Keep the built-in locale list when the public language request fails.
  }
})
</script>
