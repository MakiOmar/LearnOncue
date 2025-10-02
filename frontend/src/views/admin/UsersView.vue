<template>
  <div>
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-secondary-900">{{ $t('users.user_management') }}</h1>
      <p class="mt-2 text-secondary-600">{{ $t('users.manage_all_users') }}</p>
    </div>

    <!-- Search and Filters -->
    <div class="card mb-6">
      <div class="flex flex-col md:flex-row gap-4">
        <div class="flex-1">
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="$t('users.search_users_placeholder')"
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
            @input="debounceSearch"
          />
        </div>
        <div class="flex gap-2">
          <select
            v-model="roleFilter"
            class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
          >
            <option value="">{{ $t('users.all_roles') }}</option>
            <option value="platform_admin">{{ $t('users.platform_admin') }}</option>
            <option value="school_admin">{{ $t('users.school_admin') }}</option>
            <option value="school_teacher">{{ $t('users.school_teacher') }}</option>
            <option value="school_student">{{ $t('users.school_student') }}</option>
            <option value="parent">{{ $t('users.parent') }}</option>
            <option value="content_moderator">{{ $t('users.content_moderator') }}</option>
            <option value="support_staff">{{ $t('users.support_staff') }}</option>
          </select>
          <button
            @click="showCreateModal = true"
            class="btn btn-primary"
          >
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
            {{ $t('users.add_user') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Users Table -->
    <div class="card">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead>
            <tr class="border-b border-gray-200">
              <th class="py-3 px-4 font-semibold text-gray-700" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">{{ $t('common.name') }}</th>
              <th class="py-3 px-4 font-semibold text-gray-700" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">{{ $t('common.email') }}</th>
              <th class="py-3 px-4 font-semibold text-gray-700" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">{{ $t('common.role') }}</th>
              <th class="py-3 px-4 font-semibold text-gray-700" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">{{ $t('content.school') }}</th>
              <th class="py-3 px-4 font-semibold text-gray-700" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">{{ $t('common.status') }}</th>
              <th class="py-3 px-4 font-semibold text-gray-700" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">{{ $t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading" class="border-b border-gray-100">
              <td colspan="6" class="py-8 text-center text-gray-500">
                <div class="flex items-center justify-center">
                  <svg class="animate-spin h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                  </svg>
                  {{ $t('users.loading_users') }}
                </div>
              </td>
            </tr>
            <tr v-else-if="filteredUsers.length === 0" class="border-b border-gray-100">
              <td colspan="6" class="py-8 text-center text-gray-500">
                {{ $t('users.no_users_found') }}
              </td>
            </tr>
            <tr
              v-for="user in filteredUsers.filter(u => u !== null)"
              :key="user?.id || Math.random()"
              class="border-b border-gray-100 hover:bg-gray-50"
            >
              <td class="py-4 px-4" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                <div class="flex items-center">
                  <div class="w-10 h-10 bg-primary-100 rounded-full flex items-center justify-center mr-3">
                    <span class="text-primary-600 font-semibold">{{ user.name?.charAt(0)?.toUpperCase() || '?' }}</span>
                  </div>
                  <div>
                    <div class="font-medium text-gray-900">{{ user.name || $t('users.no_name') }}</div>
                    <div class="text-sm text-gray-500">{{ user.phone || $t('users.no_phone') }}</div>
                  </div>
                </div>
              </td>
              <td class="py-4 px-4 text-gray-900" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">{{ user.email || $t('users.no_email') }}</td>
              <td class="py-4 px-4" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                <span
                  :class="{
                    'bg-red-100 text-red-800': ['platform_admin', 'school_admin', 'admin'].includes(user.role),
                    'bg-blue-100 text-blue-800': ['school_teacher', 'teacher'].includes(user.role),
                    'bg-green-100 text-green-800': ['school_student', 'student'].includes(user.role),
                    'bg-purple-100 text-purple-800': ['parent'].includes(user.role),
                    'bg-orange-100 text-orange-800': ['content_moderator'].includes(user.role),
                    'bg-gray-100 text-gray-800': ['support_staff'].includes(user.role)
                  }"
                  class="px-2 py-1 rounded-full text-xs font-medium capitalize"
                >
                  {{ getRoleDisplayName(user.role) }}
                </span>
              </td>
              <td class="py-4 px-4 text-gray-900" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">{{ user.school?.name || $t('users.not_assigned') }}</td>
              <td class="py-4 px-4" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                <span
                  :class="user.email_verified_at ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'"
                  class="px-2 py-1 rounded-full text-xs font-medium"
                >
                  {{ user.email_verified_at ? $t('users.verified') : $t('users.pending') }}
                </span>
              </td>
              <td class="py-4 px-4" :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
                <div class="flex items-center space-x-2">
                  <button
                    @click="editUser(user)"
                    class="text-blue-600 hover:text-blue-800 p-1"
                    :title="$t('users.edit_user_title_alt')"
                  >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                  </button>
                  <button
                    @click="deleteUser(user)"
                    class="text-red-600 hover:text-red-800 p-1"
                    :title="$t('users.delete_user_title')"
                  >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Create/Edit User Modal -->
    <div v-if="showCreateModal || showEditModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
        <h3 class="text-lg font-semibold mb-4">
          {{ showEditModal ? $t('users.edit_user_title') : $t('users.create_new_user') }}
        </h3>
        
        <form @submit.prevent="showEditModal ? updateUser() : createUser()">
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('common.name') }}</label>
              <input
                v-model="userForm.name"
                type="text"
                required
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
              />
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('common.email') }}</label>
              <input
                v-model="userForm.email"
                type="email"
                required
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
              />
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('common.role') }}</label>
              <select
                v-model="userForm.role"
                required
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
              >
                <option value="">{{ $t('users.select_role') }}</option>
                <option value="platform_admin">{{ $t('users.platform_admin') }}</option>
                <option value="school_admin">{{ $t('users.school_admin') }}</option>
                <option value="school_teacher">{{ $t('users.school_teacher') }}</option>
                <option value="school_student">{{ $t('users.school_student') }}</option>
                <option value="parent">{{ $t('users.parent') }}</option>
                <option value="content_moderator">{{ $t('users.content_moderator_full') }}</option>
                <option value="support_staff">{{ $t('users.support_staff_full') }}</option>
              </select>
            </div>
            
            <div v-if="!showEditModal">
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('common.password') }}</label>
              <input
                v-model="userForm.password"
                type="password"
                required
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
              />
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Phone (Optional)</label>
              <input
                v-model="userForm.phone"
                type="tel"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-primary-500 focus:border-transparent"
              />
            </div>
          </div>
          
          <div class="flex justify-end space-x-3 mt-6">
            <button
              @click="closeModal"
              class="px-4 py-2 text-gray-600 border border-gray-300 rounded-md hover:bg-gray-50"
            >
              {{ $t('common.cancel') }}
            </button>
            <button
              type="submit"
              :disabled="submitting"
              class="btn btn-primary"
            >
              {{ submitting ? $t('common.loading') : (showEditModal ? $t('common.update') : $t('common.create')) }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { useLanguage } from '@/composables/useLanguage'
import { usersAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'

const { t } = useI18n()
const { isRTL } = useLanguage()

const { showToast } = useToast()

// Reactive data
const users = ref<any[]>([])
const loading = ref(false)
const submitting = ref(false)
const searchQuery = ref('')
const roleFilter = ref('')
const showCreateModal = ref(false)
const showEditModal = ref(false)
const editingUser = ref<any>(null)

// Form data
const userForm = ref({
  name: '',
  email: '',
  role: '',
  password: '',
  phone: ''
})

// Computed
const filteredUsers = computed(() => {
  let filtered = users.value || []
  
  // Filter out null users
  filtered = filtered.filter(user => user !== null && user !== undefined)

  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(user => 
      user?.name?.toLowerCase().includes(query) ||
      user?.email?.toLowerCase().includes(query) ||
      user?.role?.toLowerCase().includes(query)
    )
  }

  if (roleFilter.value) {
    filtered = filtered.filter(user => user?.role === roleFilter.value)
  }

  return filtered
})

// Methods
const getRoleDisplayName = (role: string) => {
  const roleMap: { [key: string]: string } = {
    'platform_admin': t('users.platform_admin'),
    'school_admin': t('users.school_admin'),
    'admin': t('roles.admin'),
    'school_teacher': t('users.school_teacher'),
    'teacher': t('roles.teacher'),
    'school_student': t('users.school_student'),
    'student': t('roles.student'),
    'parent': t('users.parent'),
    'content_moderator': t('users.content_moderator'),
    'support_staff': t('users.support_staff')
  }
  return roleMap[role] || role || t('users.no_role')
}

const loadUsers = async () => {
  loading.value = true
  try {
    const response = await usersAPI.getAll()
    console.log('API Response:', response)
    console.log('Users data:', response.data?.data?.data)
    
    // Handle paginated response structure
    const usersData = response.data?.data?.data || response.data?.data || []
    users.value = Array.isArray(usersData) ? usersData.filter((user: any) => user !== null && user !== undefined) : []
    
    console.log('Filtered users:', users.value)
  } catch (error: any) {
    console.error('Error loading users:', error)
    showToast(t('users.error_loading_users') + ': ' + (error.response?.data?.message || error.message), 'error')
    users.value = []
  } finally {
    loading.value = false
  }
}

const debounceSearch = () => {
  // Simple debounce - in production you might want a proper debounce utility
  setTimeout(() => {
    // Search is handled by computed property
  }, 300)
}

const createUser = async () => {
  submitting.value = true
  try {
    await usersAPI.create(userForm.value)
    showToast(t('users.user_created'), 'success')
    closeModal()
    loadUsers()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('users.error_loading_users'), 'error')
  } finally {
    submitting.value = false
  }
}

const editUser = (user: any) => {
  editingUser.value = user
  userForm.value = {
    name: user.name,
    email: user.email,
    role: user.role,
    password: '',
    phone: user.phone || ''
  }
  showEditModal.value = true
}

const updateUser = async () => {
  submitting.value = true
  try {
    const updateData = { ...userForm.value }
    if (updateData.password === '') {
      delete (updateData as any).password // Don't send password if not changed
    }
    
    if (editingUser.value) {
      await usersAPI.update(editingUser.value.id, updateData)
      showToast(t('users.user_updated'), 'success')
      closeModal()
      loadUsers()
    }
  } catch (error: any) {
    showToast(error.response?.data?.message || t('users.error_loading_users'), 'error')
  } finally {
    submitting.value = false
  }
}

const deleteUser = async (user: any) => {
  if (!confirm(t('users.delete_user_confirm'))) return
  
  try {
    await usersAPI.delete(user.id)
    showToast(t('users.user_deleted'), 'success')
    loadUsers()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('users.error_loading_users'), 'error')
  }
}

const closeModal = () => {
  showCreateModal.value = false
  showEditModal.value = false
  editingUser.value = null
  userForm.value = {
    name: '',
    email: '',
    role: '',
    password: '',
    phone: ''
  }
}

// Lifecycle
onMounted(() => {
  loadUsers()
})
</script> 