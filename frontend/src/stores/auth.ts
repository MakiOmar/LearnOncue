import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { authAPI } from '@/services/api'

export interface User {
  id: number
  name: string
  email: string
  role: string
  approval_status?: string
  phone?: string
  is_active: boolean
  language_preference?: string
  created_at: string
  updated_at: string
  educational_stages?: any[]
  subjects?: any[]
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null)
  const token = ref<string | null>(null)
  const loading = ref(false)

  // Computed properties
  const isAuthenticated = computed(() => !!token.value && !!user.value)
  const isAdmin = computed(() => user.value?.role === 'admin' || user.value?.role === 'platform_admin')
  const isTeacher = computed(() => user.value?.role === 'school_teacher' || user.value?.role === 'teacher')
  const isStudent = computed(() => user.value?.role === 'student')

  // Actions
  const login = async (credentials: { email: string; password: string }) => {
    loading.value = true
    try {
      const response = await authAPI.login(credentials)
      const { user: userData, token: authToken } = response.data.data
      
      user.value = userData
      token.value = authToken
      
      // Store in localStorage
      localStorage.setItem('auth_token', authToken)
      localStorage.setItem('user', JSON.stringify(userData))
      
      return { success: true }
    } catch (error: any) {
      return {
        success: false,
        error: error.response?.data?.message || 'Login failed'
      }
    } finally {
      loading.value = false
    }
  }

  const register = async (userData: {
    name: string
    email: string
    password: string
    password_confirmation: string
    role: string
    phone?: string
  }) => {
    loading.value = true
    try {
      const response = await authAPI.register(userData)
      const { user: newUser, token: authToken } = response.data.data
      
      user.value = newUser
      token.value = authToken
      
      // Store in localStorage
      localStorage.setItem('auth_token', authToken)
      localStorage.setItem('user', JSON.stringify(newUser))
      
      return { success: true }
    } catch (error: any) {
      return {
        success: false,
        error: error.response?.data?.message || 'Registration failed',
        errors: error.response?.data?.errors
      }
    } finally {
      loading.value = false
    }
  }

  const logout = async () => {
    sessionStorage.clear()
    try {
      if (token.value) {
        await authAPI.logout()
      }
    } catch (error) {
      console.error('Logout error:', error)
    } finally {
      // Clear state and localStorage
      clearSession()
    }
  }

  const clearSession = () => {
    user.value = null
    token.value = null
    localStorage.removeItem('auth_token')
    localStorage.removeItem('user')
    document.cookie = 'auth_token=; Path=/; Max-Age=0; SameSite=Lax'
  }

  const fetchProfile = async () => {
    if (!token.value) return false
    
    try {
      const response = await authAPI.profile()
      user.value = response.data.data.user
      localStorage.setItem('user', JSON.stringify(user.value))
      return true
    } catch (error) {
      console.error('Fetch profile error:', error)
      clearSession()
      return false
    }
  }

  const updateProfile = async (data: any) => {
    loading.value = true
    try {
      const response = await authAPI.updateProfile(data)
      user.value = response.data.data.user
      localStorage.setItem('user', JSON.stringify(user.value))
      return { success: true }
    } catch (error: any) {
      return {
        success: false,
        error: error.response?.data?.message || 'Profile update failed',
        errors: error.response?.data?.errors
      }
    } finally {
      loading.value = false
    }
  }

  const changePassword = async (data: {
    current_password: string
    new_password: string
    new_password_confirmation: string
  }) => {
    loading.value = true
    try {
      await authAPI.changePassword(data)
      return { success: true }
    } catch (error: any) {
      return {
        success: false,
        error: error.response?.data?.message || 'Password change failed',
        errors: error.response?.data?.errors
      }
    } finally {
      loading.value = false
    }
  }

  const forgotPassword = async (email: string) => {
    loading.value = true
    try {
      await authAPI.forgotPassword(email)
      return { success: true }
    } catch (error: any) {
      return {
        success: false,
        error: error.response?.data?.message || 'Password reset failed'
      }
    } finally {
      loading.value = false
    }
  }

  const resetPassword = async (data: {
    token: string
    email: string
    password: string
    password_confirmation: string
  }) => {
    loading.value = true
    try {
      await authAPI.resetPassword(data)
      return { success: true }
    } catch (error: any) {
      return {
        success: false,
        error: error.response?.data?.message || 'Password reset failed',
        errors: error.response?.data?.errors
      }
    } finally {
      loading.value = false
    }
  }

  const readCookie = (name: string) => {
    const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`))
    if (!match) return null
    let value = decodeURIComponent(match[1])
    if (value.startsWith('"') && value.endsWith('"')) {
      try {
        const parsed = JSON.parse(value)
        if (typeof parsed === 'string') value = parsed
      } catch {
        // Keep the raw cookie value when it is not JSON.
      }
    }
    return value || null
  }

  const initializeAuth = () => {
    const storedToken = localStorage.getItem('auth_token') || readCookie('auth_token')
    const storedUser = localStorage.getItem('user')

    if (storedToken) {
      token.value = storedToken
      localStorage.setItem('auth_token', storedToken)
    }
    if (storedToken && storedUser) {
      user.value = JSON.parse(storedUser)
    }
  }

  return {
    // State
    user,
    token,
    loading,
    
    // Computed
    isAuthenticated,
    isAdmin,
    isTeacher,
    isStudent,
    
    // Actions
    login,
    register,
    logout,
    fetchProfile,
    updateProfile,
    changePassword,
    forgotPassword,
    resetPassword,
    initializeAuth,
  }
}) 