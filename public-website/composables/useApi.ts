import axios from 'axios'

export const useApi = () => {
  const runtimeConfig = useRuntimeConfig()
  const baseURL = import.meta.server
    ? runtimeConfig.public.apiServerBase
    : runtimeConfig.public.apiBase

  const api = axios.create({
    baseURL,
    timeout: 30000,
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
    }
  })

  // Request interceptor
  api.interceptors.request.use(
    (config) => {
      const token = useCookie('auth_token')
      if (token.value) {
        config.headers.Authorization = `Bearer ${token.value}`
      }

      const { locale } = useContentLocale()
      const contentLocale = locale.value || useLocale().getCurrentLocale()
      config.headers['Accept-Language'] = contentLocale
      config.headers['X-Content-Locale'] = contentLocale
      config.params = { locale: contentLocale, ...(config.params || {}) }

      return config
    },
    (error) => {
      return Promise.reject(error)
    }
  )

  // Response interceptor
  api.interceptors.response.use(
    (response) => {
      return response
    },
    (error) => {
      if (error.response?.status === 401) {
        const authToken = useCookie('auth_token')
        const authUser = useState<unknown | null>('auth.user', () => null)
        const sessionReplaced = useState('auth.sessionReplaced', () => false)

        const hadToken = !!authToken.value
        if (authToken.value) {
          authToken.value = null
          authUser.value = null
          sessionReplaced.value = true
        }

        if (import.meta.client) {
          const route = useRoute()
          const authPaths = ['/login', '/register', '/forgot-password']
          if (!authPaths.includes(route.path)) {
            const redirect = encodeURIComponent(route.fullPath)
            const replaced = hadToken ? '&session=replaced' : ''
            navigateTo(`/login?redirect=${redirect}${replaced}`)
          }
        }
      }
      return Promise.reject(error)
    }
  )

  return api
}

const formatApiError = (error: any, fallback: string) => {
  if (error.code === 'ECONNABORTED') {
    return 'Request timed out. Make sure the Laravel backend is running (backend\\xampp-serve.bat).'
  }
  if (error.message === 'Network Error') {
    return 'Cannot reach the API server. Start the backend and restart the Nuxt dev server.'
  }
  return error.response?.data?.message || error.message || fallback
}

export const useApiCall = async <T>(
  apiCall: () => Promise<T>,
  options: {
    loading?: Ref<boolean>
    error?: Ref<string | null>
    showToast?: boolean
  } = {}
) => {
  const { loading, error, showToast = true } = options

  if (loading) loading.value = true
  if (error) error.value = null

  try {
    const result = await apiCall()
    return result
  } catch (err: any) {
    const errorMessage = formatApiError(err, 'An error occurred')
    
    if (error) error.value = errorMessage
    
    if (showToast) {
      console.error('API Error:', errorMessage)
    }
    
    throw err
  } finally {
    if (loading) loading.value = false
  }
}

export { formatApiError }
