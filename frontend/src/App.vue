<script setup lang="ts">
import { onMounted, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useLanguage } from '@/composables/useLanguage'
import Toast from '@/components/Toast.vue'

const authStore = useAuthStore()
const { isRTL } = useLanguage()

onMounted(() => {
  // Initialize authentication on app start
  authStore.initializeAuth()
})
</script>

<template>
  <div id="app" :dir="isRTL ? 'rtl' : 'ltr'" :lang="$i18n.locale">
    <router-view />
    <Toast />
  </div>
</template>

<style>
#app {
  font-family: 'Inter', system-ui, sans-serif;
}

/* RTL Support */
[dir="rtl"] {
  text-align: right;
}

[dir="rtl"] .space-x-reverse > :not([hidden]) ~ :not([hidden]) {
  --tw-space-x-reverse: 1;
}

[dir="rtl"] .space-y-reverse > :not([hidden]) ~ :not([hidden]) {
  --tw-space-y-reverse: 1;
}

/* Arabic font support */
[lang="ar"] {
  font-family: 'Cairo', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

/* RTL specific adjustments */
[dir="rtl"] .ml-auto {
  margin-left: unset !important;
  margin-right: auto !important;
}

[dir="rtl"] .mr-auto {
  margin-right: unset !important;
  margin-left: auto !important;
}

[dir="rtl"] .pl-4 {
  padding-left: unset !important;
  padding-right: 1rem !important;
}

[dir="rtl"] .pr-4 {
  padding-right: unset !important;
  padding-left: 1rem !important;
}

[dir="rtl"] .border-l {
  border-left: unset !important;
  border-right: 1px solid !important;
}

[dir="rtl"] .border-r {
  border-right: unset !important;
  border-left: 1px solid !important;
}

[dir="rtl"] .text-left {
  text-align: right !important;
}

[dir="rtl"] .text-right {
  text-align: left !important;
}

[dir="rtl"] .float-left {
  float: right !important;
}

[dir="rtl"] .float-right {
  float: left !important;
}
</style>
