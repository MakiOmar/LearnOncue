import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { i18n } from './i18n'
import { bootstrapContentLocale } from './lib/contentLocale'
import { installNativeValidation } from './utils/nativeValidation'
import Swal from 'sweetalert2'
import 'sweetalert2/dist/sweetalert2.min.css'

import './assets/main.css'

window.Swal = Swal
installNativeValidation()

async function initializeApp() {
  await bootstrapContentLocale()

  const app = createApp(App)

  app.use(createPinia())
  app.use(router)
  app.use(i18n)

  app.config.globalProperties.$swal = Swal

  app.mount('#app')
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initializeApp)
} else {
  initializeApp()
}
