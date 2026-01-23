<template>
  <div class="min-h-screen bg-gray-100 dark:bg-[#191919] flex flex-col justify-center items-center py-12 sm:px-6 lg:px-8 font-sans transition-colors duration-300">
    
    <!-- Theme Switcher (Top Right) -->
    <div class="absolute top-4 right-4 flex bg-gray-200 dark:bg-[#2c2c2c] p-1 rounded-full">
         <button 
           v-for="mode in ['light', 'dark', 'system']" 
           :key="mode"
           @click="themeStore.setTheme(mode)"
           class="px-3 py-1 rounded-full text-xs font-medium capitalize transition-all"
           :class="themeStore.theme === mode ? 'bg-white dark:bg-[#404040] text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'"
         >
           {{ mode }}
         </button>
    </div>

    <!-- Header/Logo -->
     <div class="sm:mx-auto sm:w-full sm:max-w-md mb-8">
        <div class="flex justify-center sm:justify-start">
          <h1 class="text-3xl font-bold text-primary flex items-center gap-3">
            <div class="flex items-center justify-center relative">
              <span class="text-2xl font-black tracking-tighter bg-clip-text text-transparent bg-gradient-to-br from-indigo-500 to-cyan-400">KF</span>
              <div class="absolute -bottom-0.5 left-0 w-full h-0.5 bg-gradient-to-r from-indigo-500 to-cyan-400 rounded-full opacity-50"></div>
            </div>
            KinFolk
          </h1>
        </div>
     </div>

    <div class="sm:mx-auto sm:w-full sm:max-w-[400px]">
      <div class="bg-white dark:bg-[#232323] py-8 px-6 shadow-lg rounded-xl sm:px-10 transition-colors duration-300">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">Sign in</h2>
        <p class="text-sm text-gray-600 dark:text-gray-400 mb-6">Stay updated on your professional world</p>

        <!-- Inline Social Buttons -->
        <div class="flex justify-center gap-4 mb-6">
            <button @click="authStore.socialLogin('google')" class="w-12 h-12 flex justify-center items-center rounded-full border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-white/5 transition-all bg-white dark:bg-transparent">
                <svg class="w-6 h-6" viewBox="0 0 24 24"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/></svg>
            </button>
            <button @click="authStore.socialLogin('apple')" class="w-12 h-12 flex justify-center items-center rounded-full border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-white/5 transition-all bg-white dark:bg-transparent text-gray-900 dark:text-white">
                <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M17.05 20.28c-.98.95-2.05.88-3.08.4-1.09-.5-2.08-.48-3.24 0-1.44.62-2.2.44-3.06-.4C2.79 15.25 3.51 7.59 9.05 7.31c1.35.07 2.29.74 3.08.74 1.18 0 2.24-1.23 3.56-1.12 2.6.22 3.6 1.48 3.86 1.95-3.32 1.62-2.73 6.22 1.3 7.82-.69 2.23-2.14 4.54-3.8 5.58zM12.03 5.31c-.57-1.39.29-2.91 1.54-3.31 1.25-.41 2.42.74 2.15 3.2-1.3.13-3.11-.97-3.69-3.2z"/></svg>
            </button>
            <button @click="authStore.socialLogin('facebook')" class="w-12 h-12 flex justify-center items-center rounded-full border border-transparent bg-[#1877F2] hover:bg-[#166fe5] transition-all shadow-sm text-white">
                <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 10.954v-7.737h-3.047v-3.07h3.047v-2.34c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953h-1.514c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v7.737C19.388 23.027 24 18.062 24 12.073z"/></svg>
            </button>
        </div>

        <!-- Divider -->
        <div class="relative py-2">
          <div class="absolute inset-0 flex items-center" aria-hidden="true">
            <div class="w-full border-t border-gray-300 dark:border-gray-700"></div>
          </div>
          <div class="relative flex justify-center text-sm">
            <span class="px-2 bg-white dark:bg-[#232323] text-gray-500 dark:text-gray-400">or</span>
          </div>
        </div>

        <form class="space-y-5 mt-6" @submit.prevent="handleLogin">
          <div>
            <div class="relative">
              <input 
                id="email" 
                v-model="email" 
                type="email" 
                required 
                class="peer placeholder-transparent h-12 w-full border-gray-400 dark:border-gray-600 border rounded-md text-gray-900 dark:text-white bg-transparent focus:outline-none focus:border-gray-600 dark:focus:border-gray-400 focus:ring-1 focus:ring-gray-600 dark:focus:ring-gray-400 px-3 pt-4 pb-1 transition-colors" 
                placeholder="Email or Phone"
              />
              <label 
                for="email" 
                class="absolute left-3 top-1 text-xs text-gray-600 dark:text-gray-400 transition-all peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-500 dark:peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-3 peer-focus:top-1 peer-focus:text-xs peer-focus:text-gray-600 dark:peer-focus:text-gray-300"
              >
                Email or Phone
              </label>
            </div>
          </div>

          <div>
            <div class="relative">
              <input 
                id="password" 
                v-model="password" 
                type="password" 
                required 
                class="peer placeholder-transparent h-12 w-full border-gray-400 dark:border-gray-600 border rounded-md text-gray-900 dark:text-white bg-transparent focus:outline-none focus:border-gray-600 dark:focus:border-gray-400 focus:ring-1 focus:ring-gray-600 dark:focus:ring-gray-400 px-3 pt-4 pb-1 transition-colors" 
                placeholder="Password"
              />
              <label 
                for="password" 
                class="absolute left-3 top-1 text-xs text-gray-600 dark:text-gray-400 transition-all peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-500 dark:peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-3 peer-focus:top-1 peer-focus:text-xs peer-focus:text-gray-600 dark:peer-focus:text-gray-300"
              >
                Password
              </label>
            </div>
            <div class="mt-4">
                <a href="#" @click.prevent="openForgotModal" class="text-sm font-semibold text-primary hover:underline hover:bg-blue-50 dark:hover:bg-opacity-10 px-2 py-1 rounded-md -ml-2 transition-colors">Forgot password?</a>
            </div>
          </div>

          <div>
            <button 
              type="submit" 
              :disabled="authStore.loading"
              class="w-full flex justify-center py-3 px-4 border border-transparent rounded-full shadow-sm text-base font-bold text-white bg-primary hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary transition-colors disabled:opacity-70 disabled:cursor-not-allowed"
            >
              <svg v-if="authStore.loading" class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              Sign in
            </button>
          </div>
          
          <div v-if="authStore.error" class="text-red-500 text-sm text-center">
            {{ authStore.error }}
          </div>
        </form>
      </div>
      
      <div class="mt-8 text-center">
         <p class="text-sm text-gray-600 dark:text-gray-400">
           New to KinFolk? 
           <router-link to="/register" class="font-semibold text-primary hover:underline hover:bg-blue-50 dark:hover:bg-opacity-10 px-2 py-1 rounded-md transition-colors">Join now</router-link>
         </p>
      </div>
    </div>
    
    <!-- Footer -->
    <div class="mt-auto w-full py-6">
       <div class="text-center text-xs text-gray-500 dark:text-gray-400 flex justify-center gap-4 flex-wrap px-4">
          <a href="#" class="hover:underline">User Agreement</a>
          <a href="#" class="hover:underline">Privacy Policy</a>
          <a href="#" class="hover:underline">Community Guidelines</a>
          <a href="#" class="hover:underline">Cookie Policy</a>
          <a href="#" class="hover:underline">Copyright Policy</a>
          <a href="#" class="hover:underline">Send Feedback</a>
          <a href="#" class="hover:underline">Language</a>
       </div>
    </div>

    <!-- Forgot Password Modal -->
    <div v-if="showForgotModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 transition-opacity">
        <div class="bg-white dark:bg-dark-secondary rounded-xl shadow-2xl w-full max-w-md overflow-hidden relative">
            <button @click="closeForgotModal" class="absolute top-4 right-4 text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
            
            <div class="p-8">
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">Reset Password</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-6">Enter your email to receive a reset code.</p>

                <!-- Step 1: Email -->
                <div v-if="forgotStep === 1" class="space-y-4">
                    <input v-model="forgotEmail" type="email" placeholder="Enter your email" class="w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-dark-hover focus:ring-2 focus:ring-primary outline-none" />
                    <button @click="handleSendResetOtp" :disabled="authStore.loading" class="w-full bg-primary text-white py-3 rounded-lg font-bold hover:bg-blue-600 transition-colors disabled:opacity-50">
                        {{ authStore.loading ? 'Sending...' : 'Send Reset Code' }}
                    </button>
                </div>

                <!-- Step 2: OTP Verification -->
                <div v-if="forgotStep === 2" class="space-y-4">
                    <div class="bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 p-3 rounded-lg text-sm mb-2">
                        Code sent to {{ forgotEmail }}.
                    </div>
                    <input v-model="resetOtp" type="text" placeholder="Enter 6-digit code" class="w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-dark-hover focus:ring-2 focus:ring-primary outline-none" maxlength="6" />
                    
                    <button @click="handleVerifyOtp" :disabled="authStore.loading" class="w-full bg-primary text-white py-3 rounded-lg font-bold hover:bg-blue-600 transition-colors disabled:opacity-50">
                        {{ authStore.loading ? 'Verifying...' : 'Verify Code' }}
                    </button>
                    <button @click="forgotStep = 1" class="w-full text-gray-500 text-sm hover:underline">Change Email</button>
                </div>

                <!-- Step 3: New Password -->
                <div v-if="forgotStep === 3" class="space-y-4">
                    <input v-model="newPassword" type="password" placeholder="New Password" class="w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-dark-hover focus:ring-2 focus:ring-primary outline-none" />
                     <input v-model="confirmNewPassword" type="password" placeholder="Confirm Password" class="w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-dark-hover focus:ring-2 focus:ring-primary outline-none" />
                    
                    <button @click="handleResetPassword" :disabled="authStore.loading" class="w-full bg-primary text-white py-3 rounded-lg font-bold hover:bg-blue-600 transition-colors disabled:opacity-50">
                        {{ authStore.loading ? 'Resetting...' : 'Reset Password' }}
                    </button>
                </div>
                 
                 <div v-if="authStore.error" class="text-red-500 text-sm text-center mt-4">
                    {{ authStore.error }}
                </div>
            </div>
        </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useThemeStore } from '../stores/theme'
import { useNotificationStore } from '../stores/notification'

const router = useRouter()
const authStore = useAuthStore()
const themeStore = useThemeStore()
const notificationStore = useNotificationStore()

const email = ref('')
const password = ref('')

const handleLogin = async () => {
  try {
    await authStore.login({
      email: email.value,
      password: password.value
    })
    // Navigate and reload to reinitialize WebSocket
    window.location.href = '/home'
  } catch (error) {
    // Error handled in store
  }
}

// Forgot Password Logic
const showForgotModal = ref(false)
const forgotStep = ref(1)
const forgotEmail = ref('')
const resetOtp = ref('')
const newPassword = ref('')
const confirmNewPassword = ref('')

const openForgotModal = () => {
    showForgotModal.value = true
    forgotStep.value = 1
    forgotEmail.value = ''
    resetOtp.value = ''
    newPassword.value = ''
    confirmNewPassword.value = ''
    authStore.error = null
}

const closeForgotModal = () => {
    showForgotModal.value = false
}

const handleSendResetOtp = async () => {
    try {
        await authStore.sendForgotPasswordOtp(forgotEmail.value)
        forgotStep.value = 2
    } catch (e) {
        // Error in store
    }
}

const handleVerifyOtp = async () => {
    try {
        await authStore.verifyResetOtp(resetOtp.value)
        forgotStep.value = 3
    } catch (e) {
        // Error in store
    }
}

const handleResetPassword = async () => {
    if (newPassword.value !== confirmNewPassword.value) {
        authStore.error = "Passwords do not match"
        return
    }
    
    try {
        await authStore.resetPassword({
            email: forgotEmail.value,
            password: newPassword.value,
            password_confirmation: confirmNewPassword.value
        })
        closeForgotModal()
        notificationStore.notify('Password reset successful! Please login.', 'success')
    } catch (e) {
        // Error in store
    }
}
</script>
