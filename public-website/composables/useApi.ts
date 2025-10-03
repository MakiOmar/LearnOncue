import axios from 'axios'

export const useApi = () => {
  const config = useRuntimeConfig()
  
  const api = axios.create({
    baseURL: config.public.apiBase,
    timeout: 10000,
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
        authToken.value = null
        navigateTo('/login')
      }
      return Promise.reject(error)
    }
  )

  return api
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
    const errorMessage = err.response?.data?.message || err.message || 'An error occurred'
    
    if (error) error.value = errorMessage
    
    if (showToast) {
      // You can integrate with a toast notification system here
      console.error('API Error:', errorMessage)
    }
    
    throw err
  } finally {
    if (loading) loading.value = false
  }
}
