import axios from 'axios'


const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL,
  withCredentials: true, // Essential for Sanctum cookies
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest' // Standard Laravel header
  }
})

// Request Interceptor (e.g., for auth tokens)
api.interceptors.request.use(
  (config) => {
    // Attach Bearer token from localStorage
    const token = localStorage.getItem('auth_token')
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  },
  (error) => Promise.reject(error)
)

// Response Interceptor (e.g., for global error handling)
api.interceptors.response.use(
  (response) => response,
  (error) => {
    // 401: Unauthorized - Expected when not logged in, handled by auth store
    // 419: Session Expired (CSRF) - Also expected
    // Silently pass these through without logging to console
    return Promise.reject(error)
  }
)

export const getCsrfCookie = () => api.get(`${import.meta.env.VITE_BACKEND_URL}/sanctum/csrf-cookie`)

export default api
