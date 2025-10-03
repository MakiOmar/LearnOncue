<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b border-gray-200">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
          <!-- Logo -->
          <div class="flex items-center">
            <NuxtLink to="/" class="flex items-center space-x-2">
              <div class="w-8 h-8 bg-primary-600 rounded-lg flex items-center justify-center">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                </svg>
              </div>
              <span class="text-xl font-bold text-gray-900">LearnOnCue</span>
            </NuxtLink>
          </div>

          <!-- Navigation Links -->
          <div class="hidden md:flex items-center space-x-8">
            <NuxtLink to="/courses" class="nav-link">
              {{ $t('navigation.courses') }}
            </NuxtLink>
            <NuxtLink to="/teachers" class="nav-link">
              {{ $t('navigation.teachers') }}
            </NuxtLink>
            <NuxtLink to="/about" class="nav-link">
              {{ $t('navigation.about') }}
            </NuxtLink>
            <NuxtLink to="/contact" class="nav-link">
              {{ $t('navigation.contact') }}
            </NuxtLink>
          </div>

          <!-- Right Side -->
          <div class="flex items-center space-x-4">
            <!-- Language Switcher -->
            <div class="relative">
              <select 
                v-model="$i18n.locale" 
                class="form-select text-sm py-1 px-2 border-gray-300"
                @change="changeLanguage"
              >
                <option value="en">English</option>
                <option value="ar">العربية</option>
              </select>
            </div>

            <!-- Currency Switcher -->
            <div v-if="multiCurrencyEnabled" class="relative">
              <select 
                v-model="selectedCurrency" 
                class="form-select text-sm py-1 px-2 border-gray-300"
                @change="changeCurrency"
              >
                <option 
                  v-for="currency in currencies" 
                  :key="currency.id" 
                  :value="currency.id"
                >
                  {{ currency.code }}
                </option>
              </select>
            </div>

            <!-- Auth Section -->
            <div v-if="!isAuthenticated" class="flex items-center space-x-2">
              <NuxtLink to="/login" class="btn-outline text-sm">
                {{ $t('auth.login') }}
              </NuxtLink>
              <NuxtLink to="/register" class="btn-primary text-sm">
                {{ $t('auth.register') }}
              </NuxtLink>
            </div>

            <!-- User Menu -->
            <div v-else class="relative">
              <button 
                @click="showUserMenu = !showUserMenu"
                class="flex items-center space-x-2 text-sm text-gray-700 hover:text-gray-900"
              >
                <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center">
                  <span class="text-primary-600 font-medium">
                    {{ user?.name?.charAt(0) }}
                  </span>
                </div>
                <span class="hidden md:block">{{ user?.name }}</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
              </button>

              <!-- Dropdown Menu -->
              <div 
                v-show="showUserMenu" 
                class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50 border border-gray-200"
              >
                <NuxtLink 
                  v-if="isAdmin"
                  to="/admin" 
                  class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                  @click="showUserMenu = false"
                >
                  {{ $t('navigation.admin_panel') }}
                </NuxtLink>
                <NuxtLink 
                  v-if="isTeacher"
                  to="/teacher" 
                  class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                  @click="showUserMenu = false"
                >
                  {{ $t('navigation.teacher_panel') }}
                </NuxtLink>
                <NuxtLink 
                  v-if="isStudent"
                  to="/student" 
                  class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                  @click="showUserMenu = false"
                >
                  {{ $t('navigation.student_panel') }}
                </NuxtLink>
                <NuxtLink 
                  to="/profile" 
                  class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                  @click="showUserMenu = false"
                >
                  {{ $t('navigation.profile') }}
                </NuxtLink>
                <hr class="my-1">
                <button 
                  @click="handleLogout"
                  class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                >
                  {{ $t('auth.logout') }}
                </button>
              </div>
            </div>

            <!-- Mobile Menu Button -->
            <button 
              @click="showMobileMenu = !showMobileMenu"
              class="md:hidden p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100"
            >
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
              </svg>
            </button>
          </div>
        </div>
      </div>

      <!-- Mobile Menu -->
      <div v-show="showMobileMenu" class="md:hidden border-t border-gray-200 bg-white">
        <div class="px-2 pt-2 pb-3 space-y-1">
          <NuxtLink to="/courses" class="block px-3 py-2 text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50">
            {{ $t('navigation.courses') }}
          </NuxtLink>
          <NuxtLink to="/teachers" class="block px-3 py-2 text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50">
            {{ $t('navigation.teachers') }}
          </NuxtLink>
          <NuxtLink to="/about" class="block px-3 py-2 text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50">
            {{ $t('navigation.about') }}
          </NuxtLink>
          <NuxtLink to="/contact" class="block px-3 py-2 text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50">
            {{ $t('navigation.contact') }}
          </NuxtLink>
        </div>
      </div>
    </nav>

    <!-- Main Content -->
    <main>
      <slot />
    </main>

    <!-- Footer -->
    <footer class="footer">
      <div class="footer-content">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
          <!-- Company Info -->
          <div class="col-span-1 md:col-span-2">
            <div class="flex items-center space-x-2 mb-4">
              <div class="w-8 h-8 bg-primary-600 rounded-lg flex items-center justify-center">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                </svg>
              </div>
              <span class="text-xl font-bold text-white">LearnOnCue</span>
            </div>
            <p class="text-gray-300 mb-4">
              {{ $t('footer.description') }}
            </p>
            <div class="flex space-x-4">
              <a href="#" class="text-gray-300 hover:text-white transition-colors duration-200">
                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                  <path d="M24 4.557c-.883.392-1.832.656-2.828.775 1.017-.609 1.798-1.574 2.165-2.724-.951.564-2.005.974-3.127 1.195-.897-.957-2.178-1.555-3.594-1.555-3.179 0-5.515 2.966-4.797 6.045-4.091-.205-7.719-2.165-10.148-5.144-1.29 2.213-.669 5.108 1.523 6.574-.806-.026-1.566-.247-2.229-.616-.054 2.281 1.581 4.415 3.949 4.89-.693.188-1.452.232-2.224.084.626 1.956 2.444 3.379 4.6 3.419-2.07 1.623-4.678 2.348-7.29 2.04 2.179 1.397 4.768 2.212 7.548 2.212 9.142 0 14.307-7.721 13.995-14.646.962-.695 1.797-1.562 2.457-2.549z"/>
                </svg>
              </a>
              <a href="#" class="text-gray-300 hover:text-white transition-colors duration-200">
                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                  <path d="M22.46 6c-.77.35-1.6.58-2.46.69.88-.53 1.56-1.37 1.88-2.38-.83.5-1.75.85-2.72 1.05C18.37 4.5 17.26 4 16 4c-2.35 0-4.27 1.92-4.27 4.29 0 .34.04.67.11.98C8.28 9.09 5.11 7.38 3 4.79c-.37.63-.58 1.37-.58 2.15 0 1.49.75 2.81 1.91 3.56-.71 0-1.37-.2-1.95-.5v.03c0 2.08 1.48 3.82 3.44 4.21a4.22 4.22 0 0 1-1.93.07 4.28 4.28 0 0 0 4 2.98 8.521 8.521 0 0 1-5.33 1.84c-.34 0-.68-.02-1.02-.06C3.44 20.29 5.7 21 8.12 21 16 21 20.33 14.46 20.33 8.79c0-.19 0-.37-.01-.56.84-.6 1.56-1.36 2.14-2.23z"/>
                </svg>
              </a>
              <a href="#" class="text-gray-300 hover:text-white transition-colors duration-200">
                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                  <path d="M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.174-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.72-.359-1.781c0-1.663.967-2.911 2.168-2.911 1.024 0 1.518.769 1.518 1.688 0 1.029-.653 2.567-.992 3.992-.285 1.193.6 2.165 1.775 2.165 2.128 0 3.768-2.245 3.768-5.487 0-2.861-2.063-4.869-5.008-4.869-3.41 0-5.409 2.562-5.409 5.199 0 1.033.394 2.143.889 2.741.099.12.112.225.085.345-.09.375-.293 1.199-.334 1.363-.053.225-.172.271-.402.165-1.495-.69-2.433-2.878-2.433-4.646 0-3.776 2.748-7.252 7.92-7.252 4.158 0 7.392 2.967 7.392 6.923 0 4.135-2.607 7.462-6.233 7.462-1.214 0-2.357-.629-2.746-1.378l-.748 2.853c-.271 1.043-1.002 2.35-1.492 3.146C9.57 23.812 10.763 24.009 12.017 24.009c6.624 0 11.99-5.367 11.99-11.988C24.007 5.367 18.641.001.012.001z"/>
                </svg>
              </a>
            </div>
          </div>

          <!-- Quick Links -->
          <div>
            <h3 class="footer-title">{{ $t('footer.quick_links') }}</h3>
            <ul class="space-y-2">
              <li><NuxtLink to="/courses" class="footer-link">{{ $t('navigation.courses') }}</NuxtLink></li>
              <li><NuxtLink to="/teachers" class="footer-link">{{ $t('navigation.teachers') }}</NuxtLink></li>
              <li><NuxtLink to="/about" class="footer-link">{{ $t('navigation.about') }}</NuxtLink></li>
              <li><NuxtLink to="/contact" class="footer-link">{{ $t('navigation.contact') }}</NuxtLink></li>
            </ul>
          </div>

          <!-- Support -->
          <div>
            <h3 class="footer-title">{{ $t('footer.support') }}</h3>
            <ul class="space-y-2">
              <li><NuxtLink to="/help" class="footer-link">{{ $t('navigation.help') }}</NuxtLink></li>
              <li><NuxtLink to="/privacy" class="footer-link">{{ $t('footer.privacy_policy') }}</NuxtLink></li>
              <li><NuxtLink to="/terms" class="footer-link">{{ $t('footer.terms_of_service') }}</NuxtLink></li>
              <li><NuxtLink to="/faq" class="footer-link">{{ $t('footer.faq') }}</NuxtLink></li>
            </ul>
          </div>
        </div>

        <div class="border-t border-gray-700 mt-8 pt-8 text-center">
          <p class="text-gray-300">
            &copy; {{ new Date().getFullYear() }} LearnOnCue. {{ $t('footer.all_rights_reserved') }}
          </p>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup lang="ts">
const { user, isAuthenticated, isAdmin, isTeacher, isStudent, logout } = useAuth()
const { $i18n } = useNuxtApp()

// Reactive state
const showUserMenu = ref(false)
const showMobileMenu = ref(false)
const selectedCurrency = ref(null)
const currencies = ref([])
const multiCurrencyEnabled = ref(false)

// Methods
const changeLanguage = () => {
  // Language change is handled by the select v-model
}

const changeCurrency = () => {
  // Currency change logic will be implemented
  console.log('Currency changed to:', selectedCurrency.value)
}

const handleLogout = async () => {
  showUserMenu.value = false
  await logout()
}

// Load currencies on mount
onMounted(async () => {
  try {
    const api = useApi()
    const response = await api.get('/currencies/frontend')
    currencies.value = response.data.data
    
    // Check if multi-currency is enabled
    const settingsResponse = await api.get('/currencies/settings')
    multiCurrencyEnabled.value = settingsResponse.data.data.multi_currency_enabled
    
    // Set default currency
    if (currencies.value.length > 0) {
      selectedCurrency.value = currencies.value.find(c => c.is_default)?.id || currencies.value[0].id
    }
  } catch (error) {
    console.error('Failed to load currencies:', error)
  }
})

// Close menus when clicking outside
onClickOutside(showUserMenu, () => {
  showUserMenu.value = false
})
</script>
