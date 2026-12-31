import { formatApiError } from '~/composables/useApi'

const STUDENT_ROLES = ['student', 'school_student'] as const
const TEACHER_ROLES = ['teacher', 'school_teacher'] as const
const ADMIN_ROLES = ['admin', 'platform_admin'] as const

const extractUser = (data: unknown): User | null => {
  if (!data || typeof data !== 'object') return null
  const payload = data as Record<string, unknown>
  if (payload.user && typeof payload.user === 'object') {
    return payload.user as User
  }
  if ('id' in payload && 'email' in payload) {
    return payload as User
  }
  return null
}

export const useAuth = () => {
  const user = useState<User | null>('auth.user', () => null)
  const token = useCookie<string | null>('auth_token', {
    default: () => null,
    maxAge: 60 * 60 * 24 * 7, // 7 days
    secure: false, // Set to false for development
    sameSite: 'lax',
    httpOnly: false // Allow client-side access
  })

  const isAuthenticated = computed(() => !!token.value && !!user.value)
  const isAdmin = computed(() => ADMIN_ROLES.includes(user.value?.role as typeof ADMIN_ROLES[number]))
  const isTeacher = computed(() => TEACHER_ROLES.includes(user.value?.role as typeof TEACHER_ROLES[number]))
  const isStudent = computed(() => STUDENT_ROLES.includes(user.value?.role as typeof STUDENT_ROLES[number]))

  const getRoleHome = (role?: string) => {
    if (role && ADMIN_ROLES.includes(role as typeof ADMIN_ROLES[number])) return '/dashboard/admin/dashboard'
    if (role && TEACHER_ROLES.includes(role as typeof TEACHER_ROLES[number])) return '/dashboard/teacher/dashboard'
    if (role && STUDENT_ROLES.includes(role as typeof STUDENT_ROLES[number])) return '/student'
    return '/'
  }

  const redirectAfterAuth = async (authUser: User, redirectUrl?: string) => {
    const destination = redirectUrl && redirectUrl.startsWith('/') && !redirectUrl.startsWith('//')
      ? redirectUrl
      : getRoleHome(authUser.role)
    if (destination.startsWith('/dashboard')) {
      if (import.meta.client && token.value) {
        localStorage.setItem('auth_token', token.value)
        localStorage.setItem('user', JSON.stringify(authUser))
      }
      await navigateTo(destination, { external: true })
      return
    }
    await navigateTo(destination)
  }

  const goHome = async (authUser?: User | null) => {
    if (!authUser) {
      await navigateTo('/')
      return
    }
    await redirectAfterAuth(authUser)
  }

  const login = async (credentials: LoginCredentials, options?: { redirectUrl?: string }) => {
    const api = useApi()
    
    try {
      const response = await api.post('/auth/login', credentials)
      const { user: userData, token: authToken } = response.data.data

      token.value = authToken
      user.value = userData

      await redirectAfterAuth(userData, options?.redirectUrl)

      return { success: true, user: userData }
    } catch (error: any) {
      console.error('Login error:', error)
      throw new Error(formatApiError(error, useLocale().t('auth.login_failed')))
    }
  }

  const register = async (userData: RegisterData) => {
    const api = useApi()
    
    try {
      const response = await api.post('/auth/register', userData)
      const { user: newUser, token: authToken } = response.data.data

      token.value = authToken
      user.value = newUser

      await redirectAfterAuth(newUser)

      return { success: true, user: newUser }
    } catch (error: any) {
      throw new Error(error.response?.data?.message || useLocale().t('auth.registration_failed'))
    }
  }

  const logout = async () => {
    const api = useApi()
    
    try {
      await api.post('/auth/logout')
    } catch (error) {
      // Continue with logout even if API call fails
      console.error('Logout API error:', error)
    } finally {
      token.value = null
      user.value = null
      if (import.meta.client) {
        localStorage.removeItem('auth_token')
        localStorage.removeItem('user')
      }
      await navigateTo('/')
    }
  }

  const fetchUser = async () => {
    if (!token.value) return null

    const api = useApi()
    
    try {
      const response = await api.get('/auth/me')
      user.value = extractUser(response.data.data)
      return user.value
    } catch (error) {
      // Token might be invalid, clear it
      token.value = null
      user.value = null
      return null
    }
  }

  const updateProfile = async (profileData: Partial<User>) => {
    const api = useApi()
    
    try {
      const response = await api.put('/auth/profile', profileData)
      user.value = extractUser(response.data.data) ?? user.value
      return user.value
    } catch (error: any) {
      throw new Error(error.response?.data?.message || useLocale().t('auth.profile_update_failed'))
    }
  }

  const changePassword = async (passwordData: ChangePasswordData) => {
    const api = useApi()
    
    try {
      await api.post('/auth/change-password', passwordData)
      return { success: true }
    } catch (error: any) {
      throw new Error(error.response?.data?.message || useLocale().t('auth.password_change_failed'))
    }
  }

  const forgotPassword = async (email: string) => {
    const api = useApi()
    
    try {
      await api.post('/auth/forgot-password', { email })
      return { success: true }
    } catch (error: any) {
      throw new Error(error.response?.data?.message || useLocale().t('auth.password_reset_request_failed'))
    }
  }

  const resetPassword = async (resetData: ResetPasswordData) => {
    const api = useApi()
    
    try {
      await api.post('/auth/reset-password', resetData)
      return { success: true }
    } catch (error: any) {
      throw new Error(error.response?.data?.message || useLocale().t('auth.password_reset_failed'))
    }
  }

  // Initialize user on app start
  const init = async () => {
    if (token.value && !user.value) {
      await fetchUser()
    }
  }

  return {
    user: readonly(user),
    token: readonly(token),
    isAuthenticated,
    isAdmin,
    isTeacher,
    isStudent,
    login,
    register,
    logout,
    fetchUser,
    updateProfile,
    changePassword,
    forgotPassword,
    resetPassword,
    init,
    getRoleHome,
    goHome
  }
}

// Types
interface User {
  id: number
  name: string
  email: string
  role: 'admin' | 'teacher' | 'student' | 'school_student' | 'school_teacher' | 'platform_admin'
  avatar?: string
  phone?: string
  educational_stage_id?: number | null
  level_id?: number | null
  level_confirmed_year?: string | null
  birth_date?: string
  language_preference?: string
  is_active: boolean
  created_at: string
  updated_at: string
}

interface LoginCredentials {
  email: string
  password: string
  remember?: boolean
}

interface RegisterData {
  name: string
  email: string
  password: string
  password_confirmation: string
  role: 'teacher' | 'student'
  phone?: string
}

interface ChangePasswordData {
  current_password: string
  new_password: string
  new_password_confirmation: string
}

interface ResetPasswordData {
  token: string
  email: string
  password: string
  password_confirmation: string
}
