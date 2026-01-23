<template>
  <div class="min-h-screen bg-gray-50 dark:bg-[#121212] flex flex-col justify-center items-center py-12 sm:px-6 lg:px-8 font-sans transition-colors duration-300 relative overflow-hidden">
    
    <!-- Background Elements -->
    <div class="absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none z-0">
        <div class="absolute -top-[10%] -left-[10%] w-[50%] h-[50%] bg-primary/10 rounded-full blur-3xl opacity-50 dark:opacity-20 animate-pulse"></div>
        <div class="absolute top-[20%] -right-[10%] w-[40%] h-[40%] bg-purple-500/10 rounded-full blur-3xl opacity-50 dark:opacity-20 animate-pulse delay-700"></div>
    </div>

    <!-- Theme Switcher -->
    <div class="absolute top-4 right-4 flex bg-white/80 dark:bg-[#2c2c2c]/80 backdrop-blur-sm p-1 rounded-full z-10 border border-gray-200 dark:border-gray-700">
         <button 
           v-for="mode in ['light', 'dark', 'system']" 
           :key="mode"
           @click="themeStore.setTheme(mode)"
           class="px-3 py-1 rounded-full text-xs font-medium capitalize transition-all"
           :class="themeStore.theme === mode ? 'bg-gray-100 dark:bg-[#404040] text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'"
         >
           {{ mode }}
         </button>
    </div>

    <!-- Main Card -->
    <div class="sm:mx-auto sm:w-full sm:max-w-md z-10 w-full px-4 sm:px-0">
        <!-- Logo Header -->
        <div class="flex justify-center flex-col items-center mb-6">
            <h1 class="text-3xl font-bold text-primary flex items-center gap-3 mb-1 group cursor-pointer">
              <div class="flex items-center justify-center relative">
                <span class="text-2xl font-black tracking-tighter bg-clip-text text-transparent bg-gradient-to-br from-indigo-500 to-cyan-400">KF</span>
                <div class="absolute -bottom-0.5 left-0 w-full h-0.5 bg-gradient-to-r from-indigo-500 to-cyan-400 rounded-full opacity-50"></div>
              </div>
              KinFolk
            </h1>
            <h2 class="text-xl text-center font-normal text-gray-600 dark:text-gray-400">
                {{ stepTitle }}
            </h2>
        </div>

        <div class="bg-white/90 dark:bg-[#232323]/90 backdrop-blur-xl border border-gray-100 dark:border-gray-800 py-8 px-6 shadow-2xl rounded-2xl sm:px-10 transition-colors duration-300 relative">
            
            <!-- Progress Bar -->
            <div class="absolute top-0 left-0 w-full h-1 bg-gray-200 dark:bg-gray-700 rounded-t-2xl overflow-hidden">
                <div 
                    class="h-full bg-primary transition-all duration-500 ease-out"
                    :style="{ width: `${(authStore.registrationStep / 3) * 100}%` }"
                ></div>
            </div>

            <!-- Steps -->
            <form @submit.prevent="handleNext">
                <Transition name="fade" mode="out-in">
                    <div v-if="authStore.registrationStep === 1" key="step1" class="space-y-5">
                        <!-- Inline Social Buttons -->
                        <div class="flex justify-center gap-4 mb-6">
                            <button @click.prevent="authStore.socialLogin('google')" class="w-12 h-12 flex justify-center items-center rounded-full border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-white/5 transition-all bg-white dark:bg-transparent">
                                <svg class="w-6 h-6" viewBox="0 0 24 24"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/></svg>
                            </button>
                            <button @click.prevent="authStore.socialLogin('apple')" class="w-12 h-12 flex justify-center items-center rounded-full border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-white/5 transition-all bg-white dark:bg-transparent text-gray-900 dark:text-white">
                                <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M17.05 20.28c-.98.95-2.05.88-3.08.4-1.09-.5-2.08-.48-3.24 0-1.44.62-2.2.44-3.06-.4C2.79 15.25 3.51 7.59 9.05 7.31c1.35.07 2.29.74 3.08.74 1.18 0 2.24-1.23 3.56-1.12 2.6.22 3.6 1.48 3.86 1.95-3.32 1.62-2.73 6.22 1.3 7.82-.69 2.23-2.14 4.54-3.8 5.58zM12.03 5.31c-.57-1.39.29-2.91 1.54-3.31 1.25-.41 2.42.74 2.15 3.2-1.3.13-3.11-.97-3.69-3.2z"/></svg>
                            </button>
                            <button @click.prevent="authStore.socialLogin('facebook')" class="w-12 h-12 flex justify-center items-center rounded-full border border-transparent bg-[#1877F2] hover:bg-[#166fe5] transition-all shadow-sm text-white">
                                <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 10.954v-7.737h-3.047v-3.07h3.047v-2.34c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953h-1.514c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v7.737C19.388 23.027 24 18.062 24 12.073z"/></svg>
                            </button>
                        </div>

                        <div class="relative py-2">
                            <div class="absolute inset-0 flex items-center" aria-hidden="true"><div class="w-full border-t border-gray-300 dark:border-gray-700"></div></div>
                            <div class="relative flex justify-center text-sm"><span class="px-2 bg-white dark:bg-[#232323] text-gray-500 dark:text-gray-400">or</span></div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-400 mb-1">Full Name</label>
                            <input v-model="name" type="text" required class="w-full h-10 border border-gray-300 dark:border-gray-600 rounded-lg px-3 bg-transparent dark:text-white focus:ring-2 focus:ring-primary/50 focus:border-primary outline-none transition-all" placeholder="Name">
                        </div>
                        
                        <!-- Added Username Field -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-400 mb-1">Username</label>
                            <input v-model="username" type="text" required class="w-full h-10 border border-gray-300 dark:border-gray-600 rounded-lg px-3 bg-transparent dark:text-white focus:ring-2 focus:ring-primary/50 focus:border-primary outline-none transition-all" placeholder="@username">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-400 mb-1">Email</label>
                            <input v-model="email" type="email" required class="w-full h-10 border border-gray-300 dark:border-gray-600 rounded-lg px-3 bg-transparent dark:text-white focus:ring-2 focus:ring-primary/50 focus:border-primary outline-none transition-all" placeholder="Email">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-400 mb-1">Password</label>
                            <input v-model="password" type="password" required class="w-full h-10 border border-gray-300 dark:border-gray-600 rounded-lg px-3 bg-transparent dark:text-white focus:ring-2 focus:ring-primary/50 focus:border-primary outline-none transition-all" placeholder="••••••••">
                        </div>
                    </div>
                    <div v-else-if="authStore.registrationStep === 2" key="step2" class="space-y-6 py-4">
                        <div class="text-center">
                            <div class="w-16 h-16 bg-blue-100 dark:bg-blue-900/30 text-primary rounded-full flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            </div>
                            <h3 class="text-lg font-medium text-gray-900 dark:text-white">Verify your email</h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                                We sent a 6-digit code to <span class="font-semibold">{{ email }}</span>
                            </p>
                        </div>
                        
                        <div>
                            <label class="block text-xs font-medium text-center text-gray-700 dark:text-gray-400 mb-3">Enter Verification Code</label>
                            <input v-model="otpCode" type="text" maxlength="6" class="w-full h-14 text-center text-2xl tracking-[0.5em] font-mono border border-gray-300 dark:border-gray-600 rounded-xl bg-transparent dark:text-white focus:ring-2 focus:ring-primary/50 focus:border-primary outline-none transition-all" placeholder="000000">
                            <p class="text-xs text-center text-gray-500 mt-2">Didn't receive it? <button type="button" class="text-primary hover:underline" @click="handleResend">Resend</button></p>
                        </div>
                    </div>
                    <div v-else-if="authStore.registrationStep === 3" key="step3" class="space-y-6">
                        <div class="text-center mb-6">
                             <div class="relative w-24 h-24 mx-auto mb-4 group cursor-pointer">
                                <div class="w-full h-full rounded-full bg-gray-200 dark:bg-gray-700 border-4 border-white dark:border-[#232323] overflow-hidden flex items-center justify-center shadow-md">
                                     <svg v-if="!avatarPreview" class="w-12 h-12 text-gray-400" fill="currentColor" viewBox="0 0 24 24"><path d="M24 20.993V24H0v-2.996A14.977 14.977 0 0112.004 15c4.904 0 9.26 2.354 11.996 5.993zM16.002 8.999a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                                     <img v-else :src="avatarPreview" class="w-full h-full object-cover">
                                </div>
                                <div class="absolute bottom-0 right-0 bg-primary text-white p-1.5 rounded-full shadow-lg border-2 border-white dark:border-[#232323]">
                                     <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                </div>
                                <input type="file" @change="handleAvatarUpload" class="absolute inset-0 opacity-0 cursor-pointer" accept="image/*">
                             </div>
                             <p class="text-sm text-gray-500 dark:text-gray-400">Upload a profile picture</p>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-400 mb-1">Headline / Job Title</label>
                            <input v-model="jobTitle" type="text" class="w-full h-10 border border-gray-300 dark:border-gray-600 rounded-lg px-3 bg-transparent dark:text-white focus:ring-2 focus:ring-primary/50 focus:border-primary outline-none transition-all" placeholder="Ex: Software Engineer at Tech Corp">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-400 mb-1">Bio (Optional)</label>
                            <textarea v-model="bio" rows="3" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg p-3 bg-transparent dark:text-white focus:ring-2 focus:ring-primary/50 focus:border-primary outline-none transition-all resize-none" placeholder="Tell us a bit about yourself..."></textarea>
                        </div>
                    </div>
                </Transition>

                <!-- Action Button -->
                <div class="mt-8">
                     <button 
                        type="submit" 
                        :disabled="authStore.loading"
                        class="w-full flex justify-center py-3 px-4 border border-transparent rounded-full shadow-lg text-base font-bold text-white bg-primary hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary transition-all transform hover:-translate-y-0.5 disabled:opacity-70 disabled:cursor-not-allowed disabled:transform-none"
                    >
                        <svg v-if="authStore.loading" class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        {{ buttonText }}
                    </button>
                    
                </div>

                <div v-if="authStore.registrationStep === 1" class="mt-6 text-center">
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Already on ConnectIn? 
                        <router-link to="/login" class="font-semibold text-primary hover:underline">Sign in</router-link>
                    </p>
                </div>
            </form>
        </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useThemeStore } from '../stores/theme'
import { useNotificationStore } from '../stores/notification'
import api from '../services/api'

const router = useRouter()
const authStore = useAuthStore()
const themeStore = useThemeStore()
const notificationStore = useNotificationStore()

// Local State
const name = ref('')
const username = ref('') // Added username
const email = ref('')
const password = ref('')
const otpCode = ref('')
const jobTitle = ref('')
const bio = ref('')
const avatarPreview = ref(null)

// Step Titles
const stepTitle = computed(() => {
    switch(authStore.registrationStep) {
        case 1: return 'Create your account'
        case 2: return 'Verification'
        case 3: return 'Complete your profile'
        default: return 'Join KinFolk'
    }
})

// Button Text
const buttonText = computed(() => {
    if (authStore.loading) return 'Processing...'
    switch(authStore.registrationStep) {
        case 1: return 'Continue'
        case 2: return 'Verify & Continue'
        case 3: return 'Complete Registration'
        default: return 'Continue'
    }
})

// Avatar Handler
const avatarFile = ref(null)
const handleAvatarUpload = (event) => {
    const file = event.target.files[0]
    if (file) {
        avatarFile.value = file
        avatarPreview.value = URL.createObjectURL(file)
    }
}

// Logic Handler
const handleNext = async () => {
    if (authStore.loading) return

    try {
        if (authStore.registrationStep === 1) {
            const res = await authStore.sendOtp({
                name: name.value,
                username: username.value,
                email: email.value,
                password: password.value
            })
            notificationStore.notify(`OTP sent! Please Check Your Email`, 'success')
        } else if (authStore.registrationStep === 2) {
            await authStore.verifyOtp(otpCode.value)
            notificationStore.notify('Email verified successfully!', 'success')
        } else if (authStore.registrationStep === 3) {
            await authStore.finalizeRegistration({
                jobTitle: jobTitle.value,
                bio: bio.value,
                avatar: avatarFile.value
            })
            notificationStore.notify('Registration complete! Welcome to KinFolk.', 'success')
            // Using window.location.href to ensure full app re-init (incl. sockets)
            window.location.href = '/home'
        }
    } catch (error) {
        notificationStore.notify(authStore.error || 'Something went wrong', 'error')
    }
}

const handleResend = async () => {
  try {
    // Assuming authStore.resendOtp exists and takes the email, or the backend handles it based on session
    // The instruction provided `authStore.resendOtp(form.value.email)` but `form` is not defined.
    // Sticking to the original `api.post` call for now, but using notificationStore.
    const response = await api.post('/resend-otp', { email: email.value }); // Pass email for resend
    notificationStore.notify(`New OTP sent! Please Check Your Email`, 'success')
  } catch (error) {
    notificationStore.notify(error.response?.data?.message || 'Failed to resend OTP', 'error')
  }
}
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s ease, transform 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
  transform: translateX(10px);
}
</style>
