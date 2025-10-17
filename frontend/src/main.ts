import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { i18n } from './i18n'
import Swal from 'sweetalert2'

// Import CSS
import './assets/main.css'

// Configure SweetAlert2 with custom button styling
// We'll use inline customClass in each Swal.fire() call, but set this as global window object
window.Swal = Swal

// Function to initialize the app
function initializeApp() {
  const app = createApp(App)

  app.use(createPinia())
  app.use(router)
  app.use(i18n)

  // Provide Swal globally to components
  app.config.globalProperties.$swal = Swal

  app.mount('#app')
  
  // Mark app as ready and show content
  document.body.classList.add('styles-loaded', 'app-ready')
}

// Wait for DOM to be ready
function waitForReady() {
  return new Promise<void>((resolve) => {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', () => resolve())
    } else {
      resolve()
    }
  })
}

// Wait for fonts to load
function waitForFonts() {
  return new Promise<void>((resolve) => {
    if ('fonts' in document) {
      Promise.all([
        document.fonts.load('400 16px Inter'),
        document.fonts.load('400 16px Cairo'),
        document.fonts.load('400 16px Noto Sans Arabic')
      ]).then(() => resolve()).catch(() => resolve())
    } else {
      // Fallback for browsers without font loading API
      setTimeout(resolve, 100)
    }
  })
}

// Initialize app when everything is ready
async function startApp() {
  try {
    await waitForReady()
    await waitForFonts()
    
    // Small delay to ensure CSS is processed
    setTimeout(() => {
      initializeApp()
    }, 100)
  } catch (error) {
    console.warn('Error during app initialization:', error)
    // Fallback: initialize anyway
    initializeApp()
  }
}

// Start the app
startApp()
