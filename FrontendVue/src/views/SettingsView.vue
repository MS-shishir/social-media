<template>
  <MainLayout>
    <div class="max-w-2xl mx-auto py-6">
      <div class="px-4 mb-4">
         <h1 class="text-xl font-bold text-gray-900 dark:text-gray-100">Settings</h1>
      </div>
      
      <div class="bg-white dark:bg-dark-secondary rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden mx-4 md:mx-0">
         <div class="divide-y divide-gray-100 dark:divide-gray-800">
            <!-- Dynamic Options -->
            <button 
               v-for="option in settingsOptions" 
               :key="option.id"
               @click="handleOptionClick(option)"
               class="w-full flex items-center justify-between px-5 py-4 hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors text-left group"
            >
               <div class="flex items-center gap-4">
                  <!-- Icon -->
                  <component :is="option.icon" class="w-6 h-6 text-gray-900 dark:text-gray-100" />
                  <span class="text-[15px] font-medium text-gray-900 dark:text-gray-100">{{ option.label }}</span>
               </div>
               
               <!-- Chevron Icon -->
               <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-400 group-hover:text-gray-600 dark:group-hover:text-gray-300 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
               </svg>
            </button>
            
            <!-- Log Out -->
            <button @click="handleLogout" class="w-full flex items-center justify-between px-5 py-4 hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors text-left">
               <div class="flex items-center gap-4">
                  <span class="text-[15px] font-medium text-red-500">Log out</span>
               </div>
            </button>
         </div>
      </div>
      
      <!-- Footer -->
      <!-- <div class="mt-8 text-center">
         <p class="text-xs text-gray-400">Version 1.0.0</p>
      </div> -->
    </div>
    
    <!-- Logout Confirmation Modal -->
    <Teleport to="body">
      <Transition name="modal">
        <div v-if="showLogoutModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm" @click="showLogoutModal = false">
          <div class="bg-white dark:bg-dark-secondary rounded-2xl shadow-2xl max-w-sm w-full p-6 transform transition-all" @click.stop>
            <!-- Icon -->
            <div class="flex justify-center mb-4">
              <div class="w-16 h-16 rounded-full bg-red-100 dark:bg-red-900/20 flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
              </div>
            </div>
            
            <!-- Title & Message -->
            <h3 class="text-xl font-bold text-center text-gray-900 dark:text-gray-100 mb-2">Log out?</h3>
            <p class="text-center text-gray-500 dark:text-gray-400 mb-6">Are you sure you want to log out of your account?</p>
            
            <!-- Buttons -->
            <div class="flex gap-3">
              <button 
                @click="showLogoutModal = false"
                class="flex-1 px-4 py-2.5 rounded-xl font-semibold text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-dark-hover hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors"
              >
                Cancel
              </button>
              <button 
                @click="confirmLogout"
                class="flex-1 px-4 py-2.5 rounded-xl font-semibold text-white bg-red-500 hover:bg-red-600 transition-colors"
              >
                Log out
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
    
    <!-- About Modal -->
    <AboutModal :isOpen="showAboutModal" @close="showAboutModal = false" />
  </MainLayout>
</template>

<script setup>
import MainLayout from '../components/layout/MainLayout.vue'
import AboutModal from '../components/common/AboutModal.vue'
import { markRaw, ref, h } from 'vue'
import { useAuthStore } from '../stores/auth'
import { useRouter } from 'vue-router'

const authStore = useAuthStore()
const router = useRouter()
const showLogoutModal = ref(false)
const showAboutModal = ref(false)

const handleLogout = () => {
  showLogoutModal.value = true
}

const confirmLogout = async () => {
  showLogoutModal.value = false
  await authStore.logout(router)
}

const handleOptionClick = (option) => {
  if (option.route) {
    router.push(option.route)
  } else if (option.action) {
    option.action()
  }
}

// Inline SVGs for resilience
// Inline render functions for resilience (avoids runtime compiler requirement)
const FollowIcon = { render: () => h('svg', { xmlns: 'http://www.w3.org/2000/svg', width: '24', height: '24', viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': '2', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, [h('path', { d: 'M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2' }), h('circle', { cx: '8.5', cy: '7', r: '4' }), h('line', { x1: '20', y1: '8', x2: '20', y2: '14' }), h('line', { x1: '23', y1: '11', x2: '17', y2: '11' })]) }
const BellIcon = { render: () => h('svg', { xmlns: 'http://www.w3.org/2000/svg', width: '24', height: '24', viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': '2', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, [h('path', { d: 'M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9' }), h('path', { d: 'M13.73 21a2 2 0 0 1-3.46 0' })]) }
const HeartIcon = { render: () => h('svg', { xmlns: 'http://www.w3.org/2000/svg', width: '24', height: '24', viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': '2', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, [h('path', { d: 'M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z' })]) }
const LockIcon = { render: () => h('svg', { xmlns: 'http://www.w3.org/2000/svg', width: '24', height: '24', viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': '2', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, [h('rect', { x: '3', y: '11', width: '18', height: '11', rx: '2', ry: '2' }), h('path', { d: 'M7 11V7a5 5 0 0 1 10 0v4' })]) }
const UserCircleIcon = { render: () => h('svg', { xmlns: 'http://www.w3.org/2000/svg', width: '24', height: '24', viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': '2', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, [h('path', { d: 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2' }), h('circle', { cx: '12', cy: '7', r: '4' })]) }
const HelpIcon = { render: () => h('svg', { xmlns: 'http://www.w3.org/2000/svg', width: '24', height: '24', viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': '2', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, [h('circle', { cx: '12', cy: '12', r: '10' }), h('path', { d: 'M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3' }), h('line', { x1: '12', y1: '17', x2: '12.01', y2: '17' })]) }
const InfoIcon = { render: () => h('svg', { xmlns: 'http://www.w3.org/2000/svg', width: '24', height: '24', viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': '2', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, [h('circle', { cx: '12', cy: '12', r: '10' }), h('line', { x1: '12', y1: '16', x2: '12', y2: '12' }), h('line', { x1: '12', y1: '8', x2: '12.01', y2: '8' })]) }

const settingsOptions = [
  { id: 'follow', label: 'Follow and invite friends', icon: markRaw(FollowIcon), route: '/friends' },
  { id: 'notifications', label: 'Notifications', icon: markRaw(BellIcon), route: '/notifications' },
  { id: 'likes', label: 'Your likes', icon: markRaw(HeartIcon), action: () => alert('Your likes feature coming soon!') },
  { id: 'privacy', label: 'Privacy', icon: markRaw(LockIcon), action: () => alert('Privacy settings coming soon!') },
  { id: 'account', label: 'Account', icon: markRaw(UserCircleIcon), route: '/profile' },
  { id: 'help', label: 'Help', icon: markRaw(HelpIcon), action: () => window.open('https://help.example.com', '_blank') },
  { id: 'about', label: 'About', icon: markRaw(InfoIcon), action: () => showAboutModal.value = true },
]
</script>
