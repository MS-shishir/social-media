import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api, { getCsrfCookie } from '../services/api'
import { useNotificationStore } from './notification'



export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const loading = ref(false)
  const error = ref(null)
  const successMessage = ref(null)
  const registrationStep = ref(1)
  const isAuthenticated = computed(() => !!user.value)

  const fetchUser = async () => {
    loading.value = true
    try {
      const response = await api.get('/user')
      user.value = response.data
      // console.log('✅ User data fetched:', response.data)
    } catch (err) {
      user.value = null
      if (err.response?.status !== 401) {
        error.value = err.response?.data?.message || 'Failed to fetch user'
      }
      console.warn('⚠️ Failed to fetch user:', err)
    } finally {
      loading.value = false
    }
  }

  // Step 1: Send OTP
  const sendOtp = async (userData) => {
    loading.value = true
    error.value = null

    try {
      const response = await api.post('/send-otp', userData)
      
      // Store OTP and user data in localStorage with 3-minute expiry
      const otpData = {
        otp: response.data.otp,
        userData: response.data.user_data,
        expiresAt: Date.now() + (3 * 60 * 1000) // 3 minutes from now
      }
      
      localStorage.setItem('otp_registration', JSON.stringify(otpData))
      
      registrationStep.value = 2
      return response.data
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to send OTP'
      throw err
    } finally {
      loading.value = false
    }
  }

  // Step 2: Verify OTP locally
  const verifyOtp = async (otpCode) => {
    loading.value = true
    error.value = null

    try {
      // Get OTP data from localStorage
      const storedData = localStorage.getItem('otp_registration')
      
      if (!storedData) {
        throw new Error('OTP session not found. Please request a new OTP.')
      }

      const otpData = JSON.parse(storedData)

      // Check if OTP expired
      if (Date.now() > otpData.expiresAt) {
        localStorage.removeItem('otp_registration')
        throw new Error('OTP has expired. Please request a new one.')
      }

      // Verify OTP
      if (otpCode !== otpData.otp.toString()) {
        throw new Error('Invalid OTP code. Please try again.')
      }

      // OTP verified successfully - set success message
      successMessage.value = 'Email verified successfully! Please complete your profile.'
      
      // Move to next step
      registrationStep.value = 3
    } catch (err) {
      error.value = err.message || 'Failed to verify OTP'
      throw err
    } finally {
      loading.value = false
    }
  }

  // Resend OTP
  const resendOtp = async () => {
    try {
      const storedData = localStorage.getItem('otp_registration')
      if (!storedData) {
        throw new Error('No registration data found')
      }

      const otpData = JSON.parse(storedData)
      const response = await api.post('/resend-otp', {
        email: otpData.userData.email,
        name: otpData.userData.name
      })

      // Update localStorage with new OTP
      otpData.otp = response.data.otp
      otpData.expiresAt = Date.now() + (3 * 60 * 1000)
      localStorage.setItem('otp_registration', JSON.stringify(otpData))

      return response.data
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to resend OTP'
      throw err
    }
  }

  // Step 3: Complete registration
  const finalizeRegistration = async (profileData) => {
    loading.value = true
    error.value = null

    try {
      // Get stored user data
      const storedData = localStorage.getItem('otp_registration')
      if (!storedData) {
        throw new Error('Registration session expired')
      }

      const otpData = JSON.parse(storedData)

      // Create FormData for file upload
      const formData = new FormData()
      
      // Add user data from OTP step
      formData.append('name', otpData.userData.name)
      formData.append('email', otpData.userData.email)
      formData.append('username', otpData.userData.username)
      formData.append('password', otpData.userData.password)
      formData.append('otp', otpData.otp)
      
      // Add profile data
      if (profileData.jobTitle) {
        formData.append('job_title', profileData.jobTitle)
      }
      if (profileData.bio) {
        formData.append('bio', profileData.bio)
      }
      
      // Add avatar file if exists
      if (profileData.avatar) {
        formData.append('avatar', profileData.avatar)
      }

      // Send complete registration request with FormData
      const response = await api.post('/complete-registration', formData, {
        headers: {
          'Content-Type': 'multipart/form-data'
        }
      })

      // Clean up localStorage
      localStorage.removeItem('otp_registration')

      // Store token and user
      const token = response.data.token
      localStorage.setItem('auth_token', token)
      api.defaults.headers.common['Authorization'] = `Bearer ${token}`
      
      user.value = response.data.user
      registrationStep.value = 1 // Reset for next time
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to complete registration'
      throw err
    } finally {
      loading.value = false
    }
  }

  const login = async (credentials) => {
    loading.value = true
    error.value = null
    try {
      await getCsrfCookie()
      const response = await api.post('/login', credentials)
      
      // Store token
      if (response.data.token) {
        localStorage.setItem('auth_token', response.data.token)
        api.defaults.headers.common['Authorization'] = `Bearer ${response.data.token}`
      }
      
      user.value = response.data.user
    } catch (err) {
      error.value = err.response?.data?.message || 'Login failed'
      throw err
    } finally {
      loading.value = false
    }
  }

  const socialLogin = async (provider) => {
    const notificationStore = useNotificationStore()
    console.log(`Initiating social login with ${provider}`)
    notificationStore.notify(`Redirecting to ${provider} login... (Backend integration required)`, 'info')
  }

  const updateProfile = async (formData) => {
    loading.value = true
    error.value = null
    try {
      // Use POST with _method=PUT to handle file uploads in Laravel if needed, 
      // but Laravel supports PUT with FormData mostly if formulated correctly.
      // However, typical pattern for file uploads is POST with _method='PUT' or just POST to a specific endpoint.
      // The current route is PUT /profile. 
      // Axios puts don't handle FormData well with files. Let's use POST with _method spoofing or check if simple PUT works.
      // Best practice for Laravel + Files: POST with _method=PUT
      
      formData.append('_method', 'PUT') 

      const response = await api.post('/profile', formData, {
        headers: {
          'Content-Type': 'multipart/form-data'
        }
      })
      user.value = response.data.user
      return response.data
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to update profile'
      throw err
    } finally {
      loading.value = false
    }
  }

  const logout = async (router) => {
    try {
      await api.post('/logout')
    } catch (err) {
      console.error('Logout API call failed', err)
    } finally {
      // Clear user data and token regardless of API call success
      user.value = null
      localStorage.removeItem('auth_token')
      delete api.defaults.headers.common['Authorization']
      
      // Use router.replace to prevent back button from returning to authenticated pages
      if (router) {
        router.replace('/login')
      } else {
        // Fallback if router is not provided
        window.location.replace('/login')
      }
    }
  }

  const sendForgotPasswordOtp = async (email) => {
      loading.value = true;
      error.value = null;
      try {
          const response = await api.post('/forgot-password', { email });
          
          // Store OTP locally for verification (demo pattern)
          const otpData = {
              email: email,
              otp: response.data.otp,
              expiresAt: Date.now() + (3 * 60 * 1000) // 3 mins
          }
          localStorage.setItem('otp_reset', JSON.stringify(otpData))
          
          return response.data;
      } catch (err) {
          error.value = err.response?.data?.message || 'Failed to send OTP';
          throw err;
      } finally {
          loading.value = false;
      }
  }

  const verifyResetOtp = async (otpCode) => {
      loading.value = true
      error.value = null
      try {
          const storedData = localStorage.getItem('otp_reset')
          if (!storedData) throw new Error('Session expired. Please try again.')
          
          const otpData = JSON.parse(storedData)
          
          if (Date.now() > otpData.expiresAt) {
              throw new Error('OTP expired.')
          }
          
          if (otpData.otp.toString() !== otpCode.toString()) {
              throw new Error('Invalid OTP.')
          }
          
          return true
      } catch (err) {
          error.value = err.message
          throw err
      } finally {
          loading.value = false
      }
  }

  const resetPassword = async (data) => {
      loading.value = true;
      error.value = null;
      try {
          // Verify we have a valid session
          const storedData = localStorage.getItem('otp_reset')
          if(!storedData) throw new Error('Session invalid')
          
          const otpData = JSON.parse(storedData)

          const response = await api.post('/reset-password', {
              ...data,
              otp: otpData.otp
          });
          
          localStorage.removeItem('otp_reset') // Clear session
          return response.data;
      } catch (err) {
          error.value = err.response?.data?.message || 'Failed to reset password';
          throw err;
      } finally {
          loading.value = false;
      }
  }

  return {
    user,
    loading,
    error,
    successMessage,
    isAuthenticated,
    registrationStep,
    fetchUser,
    sendOtp,
    verifyOtp,
    resendOtp,
    finalizeRegistration,
    updateProfile,
    login,
    socialLogin,
    logout,
    sendForgotPasswordOtp,
    verifyResetOtp,
    resetPassword
  }
})
