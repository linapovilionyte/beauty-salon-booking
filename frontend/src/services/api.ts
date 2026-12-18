import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api',
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
})


// Atskiras Axios egzempliorius refresh užklausai,
// kad nebūtų paleistas tas pats interceptor.
const refreshApi = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api',
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
})

let refreshPromise: Promise<string> | null = null

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('access_token')

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

api.interceptors.response.use(
  (response) => response,
  async (error) => {
    const originalRequest = error.config

    if (
      error.response?.status !== 401 ||
      !originalRequest ||
      originalRequest._retry ||
      originalRequest.url?.includes('/login') ||
      originalRequest.url?.includes('/register') ||
      originalRequest.url?.includes('/refresh') ||
      originalRequest.url?.includes('/logout')
    ) {
      return Promise.reject(error)
    }

    originalRequest._retry = true

    const currentRefreshToken = localStorage.getItem('refresh_token')

    if (!currentRefreshToken) {
      localStorage.removeItem('access_token')
      localStorage.removeItem('auth_user')
      return Promise.reject(error)
    }

    try {
      if (!refreshPromise) {
        refreshPromise = refreshApi
        .post('/refresh', {
          refresh_token: currentRefreshToken,
        })
        .then((response) => {
          const newAccessToken = response.data.access_token
          const newRefreshToken = response.data.refresh_token

          localStorage.setItem('access_token', newAccessToken)
          localStorage.setItem('refresh_token', newRefreshToken)

          return newAccessToken
        })
        .finally(() => {
          refreshPromise = null
        })
      }

      const newAccessToken = await refreshPromise

      originalRequest.headers.Authorization = `Bearer ${newAccessToken}`

      return api(originalRequest)
    } catch (refreshError) {
      localStorage.removeItem('access_token')
      localStorage.removeItem('refresh_token')
      localStorage.removeItem('auth_user')

      return Promise.reject(refreshError)
    }
  },
)

export default api