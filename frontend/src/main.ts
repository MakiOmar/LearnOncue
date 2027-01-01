import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { ensureUiLocales, getCurrentLocale, i18n } from './i18n'
import { bootstrapContentLocale } from './lib/contentLocale'
import { installNativeValidation } from './utils/nativeValidation'

import './assets/main.css'

installNativeValidation()

async function initializeApp() {
  void bootstrapContentLocale()
  await ensureUiLocales(getCurrentLocale())

  const app = createApp(App)

  app.use(createPinia())
  app.use(router)
  app.use(i18n)

  app.mount('#app')
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initializeApp)
} else {
  initializeApp()
}
