<template>
  <aside class="hidden lg:block w-[300px] h-[calc(100vh-70px)] sticky top-[70px] overflow-y-auto hover:overflow-y-scroll hide-scrollbar pb-4 space-y-2">
    
    <!-- Profile Card (LinkedIn Style) -->
    <div class="bg-white dark:bg-dark-secondary rounded-lg overflow-hidden shadow-sm border border-gray-200 dark:border-gray-700 relative">
      <!-- Cover Image -->
      <div 
        class="h-16 bg-cover bg-center bg-no-repeat bg-gray-200 dark:bg-gray-700" 
        :style="{ backgroundImage: `url(${user.cover})` }"
      ></div>
      
      <!-- Profile Info -->
      <div class="flex flex-col items-center relative px-4 pb-4">
        <!-- Avatar -->
        <router-link to="/profile" class="-mt-9 mb-3">
          <img 
            :src="user.avatar" 
            alt="User" 
            class="w-[72px] h-[72px] rounded-full border-2 border-white dark:border-dark-secondary object-cover shadow-sm bg-white dark:bg-dark-secondary" 
          />
        </router-link>
        
        <!-- Name & Bio -->
        <router-link to="/profile" class="text-base font-bold text-gray-900 dark:text-gray-100 hover:underline decoration-1 leading-tight text-center">
          {{ user.name }}
        </router-link>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 text-center leading-relaxed line-clamp-2">
          {{ user.job_title }}
        </p>
      </div>

      <!-- Stats -->
      <div class="border-t border-gray-200 dark:border-gray-700 py-3">
        <div class="px-3 py-1 hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors cursor-pointer flex justify-between items-center group" @click="isViewersModalOpen = true">
          <div class="flex flex-col">
            <span class="text-xs text-gray-500 dark:text-gray-400 font-semibold group-hover:text-primary transition-colors">Profile viewers</span>
          </div>
          <span class="text-xs font-semibold text-primary">{{ user.profileViews }}</span>
        </div>
        <div class="px-3 py-1 hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors cursor-pointer flex justify-between items-center group" @click="isFriendsModalOpen = true">
          <div class="flex flex-col">
            <span class="text-xs text-gray-500 dark:text-gray-400 font-semibold group-hover:text-primary transition-colors">Connections</span>
            <span class="text-xs font-bold text-gray-900 dark:text-gray-100">Grow your network</span>
          </div>
          <span class="text-xs font-semibold text-gray-900 dark:text-gray-100">{{ user.friendsCount }}</span>
        </div>
      </div>

      <!-- My Items -->
      <div class="border-t border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors">
        <router-link to="/saved" class="flex items-center gap-2 px-3 py-3 text-xs font-bold text-gray-700 dark:text-gray-200">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-500" viewBox="0 0 20 20" fill="currentColor">
            <path d="M5 4a2 2 0 012-2h6a2 2 0 012 2v14l-5-2.5L5 18V4z" />
          </svg>
          My items
        </router-link>
      </div>
    </div>

    <!-- Navigation Menu Card -->
    <div class="bg-white dark:bg-dark-secondary rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden py-2">
      <ul class="flex flex-col">
        <li>
          <router-link to="/friends" class="flex items-center gap-3 px-4 py-3 hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-blue-500" viewBox="0 0 20 20" fill="currentColor">
              <path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z" />
            </svg>
            <span class="font-semibold text-sm text-gray-700 dark:text-gray-200">Friends</span>
          </router-link>
        </li>
        <li>
          <router-link to="/groups" class="flex items-center gap-3 px-4 py-3 hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-green-500" viewBox="0 0 20 20" fill="currentColor">
              <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z" />
            </svg>
            <span class="font-semibold text-sm text-gray-700 dark:text-gray-200">Groups</span>
          </router-link>
        </li>
        <!-- <li>
          <router-link to="/marketplace" class="flex items-center gap-3 px-4 py-3 hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors">
            <img src="https://static.xx.fbcdn.net/rsrc.php/v3/yU/r/D2y-jJ2C_hO.png" alt="Marketplace" class="w-6 h-6" />
            <span class="font-semibold text-sm text-gray-700 dark:text-gray-200">Marketplace</span>
          </router-link>
        </li> -->
        <li>
          <router-link to="/watch" class="flex items-center gap-3 px-4 py-3 hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-red-500" viewBox="0 0 20 20" fill="currentColor">
              <path d="M2 6a2 2 0 012-2h6a2 2 0 012 2v8a2 2 0 01-2 2H4a2 2 0 01-2-2V6zM14.553 7.106A1 1 0 0014 8v4a1 1 0 00.553.894l2 1A1 1 0 0018 13V7a1 1 0 00-1.447-.894l-2 1z" />
            </svg>
            <span class="font-semibold text-sm text-gray-700 dark:text-gray-200">Watch</span>
          </router-link>
        </li>
        <li>
          <router-link to="/memories" class="flex items-center gap-3 px-4 py-3 hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-purple-500" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd" />
            </svg>
            <span class="font-semibold text-sm text-gray-700 dark:text-gray-200">Memories</span>
          </router-link>
        </li>
      </ul>
    </div>

    <!-- Shortcuts Card -->
    <div class="bg-white dark:bg-dark-secondary rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden py-3">
       <div class="px-4 mb-2 flex justify-between items-center group cursor-pointer">
          <h3 class="text-xs font-bold text-gray-500 dark:text-gray-400">Shortcuts</h3>
       </div>
       <ul class="flex flex-col">
         <li>
           <div class="flex items-center gap-3 px-4 py-2 hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors cursor-pointer">
             <img src="https://picsum.photos/50?random=1" alt="Group" class="w-6 h-6 rounded-md" />
             <span class="font-semibold text-sm text-gray-700 dark:text-gray-200 truncate">Vue.js Developers</span>
           </div>
         </li>
         <li>
           <div class="flex items-center gap-3 px-4 py-2 hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors cursor-pointer">
             <img src="https://picsum.photos/50?random=2" alt="Group" class="w-6 h-6 rounded-md" />
             <span class="font-semibold text-sm text-gray-700 dark:text-gray-200 truncate">Tailwind CSS Group</span>
           </div>
         </li>
         <li>
           <div class="flex items-center gap-3 px-4 py-2 hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors cursor-pointer">
             <img src="https://picsum.photos/50?random=10" alt="Page" class="w-6 h-6 rounded-md" />
             <span class="font-semibold text-sm text-gray-700 dark:text-gray-200 truncate">Design Daily</span>
           </div>
         </li>
       </ul>
       <div class="px-4 mt-2 border-t border-gray-100 dark:border-gray-700 pt-3 hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors cursor-pointer flex items-center justify-center">
          <span class="text-xs font-bold text-gray-500 dark:text-gray-400 flex items-center gap-1">
             Show more 
             <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
             </svg>
          </span>
       </div>
    </div>

    <!-- Theme Switcher -->
    <div class="bg-white dark:bg-dark-secondary rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden py-3">
       <div class="px-4 mb-2">
          <h3 class="text-xs font-bold text-gray-500 dark:text-gray-400">Appearance</h3>
       </div>
       <div class="px-4 flex gap-2">
          <button 
            @click="themeStore.setTheme('light')" 
            class="flex-1 py-2 rounded-md flex flex-col items-center justify-center gap-1 transition-colors border"
            :class="themeStore.theme === 'light' ? 'bg-blue-50 border-blue-200 text-blue-600 dark:bg-blue-900/20 dark:border-blue-800 dark:text-blue-400' : 'bg-gray-50 border-transparent text-gray-500 hover:bg-gray-100 dark:bg-dark-hover dark:text-gray-400'"
          >
             <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
               <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
             </svg>
             <span class="text-[10px] font-semibold">Light</span>
          </button>
          
          <button 
            @click="themeStore.setTheme('dark')" 
            class="flex-1 py-2 rounded-md flex flex-col items-center justify-center gap-1 transition-colors border"
            :class="themeStore.theme === 'dark' ? 'bg-blue-50 border-blue-200 text-blue-600 dark:bg-blue-900/20 dark:border-blue-800 dark:text-blue-400' : 'bg-gray-50 border-transparent text-gray-500 hover:bg-gray-100 dark:bg-dark-hover dark:text-gray-400'"
          >
             <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
               <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
             </svg>
             <span class="text-[10px] font-semibold">Dark</span>
          </button>

          <button 
            @click="themeStore.setTheme('system')" 
            class="flex-1 py-2 rounded-md flex flex-col items-center justify-center gap-1 transition-colors border"
            :class="themeStore.theme === 'system' ? 'bg-blue-50 border-blue-200 text-blue-600 dark:bg-blue-900/20 dark:border-blue-800 dark:text-blue-400' : 'bg-gray-50 border-transparent text-gray-500 hover:bg-gray-100 dark:bg-dark-hover dark:text-gray-400'"
          >
             <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
               <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
             </svg>
             <span class="text-[10px] font-semibold">Device</span>
          </button>
       </div>
    </div>
    
    <Teleport to="body">
       <ProfileViewersModal :isOpen="isViewersModalOpen" @close="isViewersModalOpen = false" />
       <FriendsListModal :isOpen="isFriendsModalOpen" @close="isFriendsModalOpen = false" />
    </Teleport>

  </aside>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useUserStore } from '../../stores/user'
import { useThemeStore } from '../../stores/theme'
import ProfileViewersModal from '../profile/ProfileViewersModal.vue'
import FriendsListModal from '../profile/FriendsListModal.vue'

const userStore = useUserStore()
const themeStore = useThemeStore()
const user = computed(() => userStore.currentUser)
const isViewersModalOpen = ref(false)
const isFriendsModalOpen = ref(false)
</script>

<style scoped>
.hide-scrollbar::-webkit-scrollbar {
    display: none;
}
.hide-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
