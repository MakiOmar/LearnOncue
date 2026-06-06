<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b border-gray-200">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
          <!-- Logo -->
          <div class="flex items-center">
            <NuxtLink to="/" class="flex items-center space-x-2">
              <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                </svg>
              </div>
              <span class="text-xl font-bold text-gray-900">LearnOnCue</span>
            </NuxtLink>
          </div>

          <!-- Navigation Links -->
          <div class="hidden md:flex items-center space-x-8 rtl:space-x-reverse">
            <NuxtLink to="/courses" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">
              {{ $t('navigation.courses') }}
            </NuxtLink>
            <NuxtLink to="/teachers" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">
              {{ $t('navigation.teachers') }}
            </NuxtLink>
            <NuxtLink to="/about" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">
              {{ $t('navigation.about') }}
            </NuxtLink>
            <NuxtLink to="/contact" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">
              {{ $t('navigation.contact') }}
            </NuxtLink>
          </div>

          <!-- Right Side -->
          <div class="flex items-center space-x-4">
            <!-- Language Switcher -->
            <LanguageSwitcher @language-changed="onLanguageChanged" />
            
            <!-- Auth Section -->
            <div v-if="!isAuthenticated" class="flex items-center space-x-2 rtl:space-x-reverse">
              <NuxtLink to="/login" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">
                {{ $t('auth.login') }}
              </NuxtLink>
              <NuxtLink to="/register" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                {{ $t('auth.register') }}
              </NuxtLink>
            </div>

            <!-- User Menu (when authenticated) -->
            <div v-else class="flex items-center space-x-4">
              <div class="relative">
                <button @click="showUserMenu = !showUserMenu" class="flex items-center space-x-2 text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">
                  <div class="w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center">
                    <span class="text-white text-sm font-medium">
                      {{ user?.name?.charAt(0)?.toUpperCase() || 'U' }}
                    </span>
                  </div>
                  <span>{{ user?.name }}</span>
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                  </svg>
                </button>

                <!-- User Dropdown Menu -->
                <div v-show="showUserMenu" class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50 border border-gray-200">
                  <NuxtLink to="/profile" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    {{ $t('navigation.profile') }}
                  </NuxtLink>
                  <NuxtLink v-if="isAdmin" to="/admin" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    {{ $t('navigation.admin_panel') }}
                  </NuxtLink>
                  <NuxtLink v-if="isTeacher" to="/teacher" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    {{ $t('navigation.teacher_panel') }}
                  </NuxtLink>
                  <NuxtLink v-if="isStudent" to="/student" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    {{ $t('navigation.student_panel') }}
                  </NuxtLink>
                  <hr class="my-1">
                  <button @click="handleLogout" class="block w-full text-start px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    {{ $t('auth.logout') }}
                  </button>
                </div>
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
    <footer class="bg-gray-800 text-white">
      <div class="max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
          <!-- Company Info -->
          <div class="col-span-1 md:col-span-2">
            <div class="flex items-center space-x-2 mb-4">
              <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                </svg>
              </div>
              <span class="text-xl font-bold text-white">LearnOnCue</span>
            </div>
            <p class="text-gray-300 mb-4">
              {{ $t('footer.description') }}
            </p>
          </div>

          <!-- Quick Links -->
          <div>
            <h3 class="text-lg font-semibold mb-4">{{ $t('footer.quick_links') }}</h3>
            <ul class="space-y-2">
              <li><NuxtLink to="/courses" class="text-gray-300 hover:text-white">{{ $t('navigation.courses') }}</NuxtLink></li>
              <li><NuxtLink to="/teachers" class="text-gray-300 hover:text-white">{{ $t('navigation.teachers') }}</NuxtLink></li>
              <li><NuxtLink to="/about" class="text-gray-300 hover:text-white">{{ $t('navigation.about') }}</NuxtLink></li>
              <li><NuxtLink to="/contact" class="text-gray-300 hover:text-white">{{ $t('navigation.contact') }}</NuxtLink></li>
            </ul>
          </div>

          <!-- Support -->
          <div>
            <h3 class="text-lg font-semibold mb-4">{{ $t('footer.support') }}</h3>
            <ul class="space-y-2">
              <li><NuxtLink to="/help" class="text-gray-300 hover:text-white">{{ $t('navigation.help') }}</NuxtLink></li>
              <li><NuxtLink to="/privacy" class="text-gray-300 hover:text-white">{{ $t('footer.privacy_policy') }}</NuxtLink></li>
              <li><NuxtLink to="/terms" class="text-gray-300 hover:text-white">{{ $t('footer.terms_of_service') }}</NuxtLink></li>
              <li><NuxtLink to="/faq" class="text-gray-300 hover:text-white">{{ $t('footer.faq') }}</NuxtLink></li>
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
// Authentication
const { user, isAuthenticated, isAdmin, isTeacher, isStudent, logout } = useAuth()

// Reactive state
const showMobileMenu = ref(false)
const showUserMenu = ref(false)

// Language change handler — UI strings update via i18n; reload for API-backed content
const onLanguageChanged = () => {
  window.location.reload()
}

// Logout handler
const handleLogout = async () => {
  await logout()
  showUserMenu.value = false
}

// Close user menu when clicking outside
onMounted(() => {
  document.addEventListener('click', (event) => {
    const target = event.target as HTMLElement
    if (!target.closest('.relative')) {
      showUserMenu.value = false
    }
  })
})
</script>
