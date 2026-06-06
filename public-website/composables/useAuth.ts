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
  const isAdmin = computed(() => user.value?.role === 'admin')
  const isTeacher = computed(() => user.value?.role === 'teacher')
  const isStudent = computed(() => user.value?.role === 'student')

  const getRoleHome = (role?: User['role']) => {
    if (role === 'admin') return '/admin'
    if (role === 'teacher') return '/teacher'
    if (role === 'student') return '/student'
    return '/'
  }

  const redirectAfterAuth = async (authUser: User, redirectUrl?: string) => {
    const destination = redirectUrl && redirectUrl.startsWith('/') && !redirectUrl.startsWith('//')
      ? redirectUrl
      : getRoleHome(authUser.role)
    await navigateTo(destination)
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
      throw new Error(error.response?.data?.message || 'Login failed')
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
      throw new Error(error.response?.data?.message || 'Registration failed')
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
      await navigateTo('/')
    }
  }

  const fetchUser = async () => {
    if (!token.value) return null

    const api = useApi()
    
    try {
      const response = await api.get('/auth/me')
      user.value = response.data.data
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
      user.value = response.data.data
      return user.value
    } catch (error: any) {
      throw new Error(error.response?.data?.message || 'Profile update failed')
    }
  }

  const changePassword = async (passwordData: ChangePasswordData) => {
    const api = useApi()
    
    try {
      await api.put('/auth/password', passwordData)
      return { success: true }
    } catch (error: any) {
      throw new Error(error.response?.data?.message || 'Password change failed')
    }
  }

  const forgotPassword = async (email: string) => {
    const api = useApi()
    
    try {
      await api.post('/auth/forgot-password', { email })
      return { success: true }
    } catch (error: any) {
      throw new Error(error.response?.data?.message || 'Password reset request failed')
    }
  }

  const resetPassword = async (resetData: ResetPasswordData) => {
    const api = useApi()
    
    try {
      await api.post('/auth/reset-password', resetData)
      return { success: true }
    } catch (error: any) {
      throw new Error(error.response?.data?.message || 'Password reset failed')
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
    getRoleHome
  }
}

// Types
interface User {
  id: number
  name: string
  email: string
  role: 'admin' | 'teacher' | 'student' | 'parent'
  avatar?: string
  phone?: string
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
  role: 'teacher' | 'student' | 'parent'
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
