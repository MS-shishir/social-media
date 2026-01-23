<template>
  <nav class="sticky top-0 z-50 bg-white/70 dark:bg-dark-secondary/70 backdrop-blur-xl border-b border-gray-200/50 dark:border-gray-700/50 px-4 h-16 flex items-center justify-between transition-all duration-300">
    <!-- Left: Logo & Search -->
    <div class="flex items-center gap-4 flex-1">
      <router-link to="/home" class="flex items-center gap-3 group outline-none">
        <div class="flex items-center justify-center relative">
          <span class="text-xl font-black tracking-tighter bg-clip-text text-transparent bg-gradient-to-br from-indigo-500 to-cyan-400">KF</span>
          <div class="absolute -bottom-0.5 left-0 w-full h-0.5 bg-gradient-to-r from-indigo-500 to-cyan-400 rounded-full opacity-50 group-hover:opacity-100 transition-opacity"></div>
        </div>
        <span class="text-xl font-black bg-clip-text text-transparent bg-gradient-to-r from-gray-900 to-gray-600 dark:from-white dark:to-gray-400 hidden sm:block tracking-tight group-hover:text-primary transition-colors">
          KinFolk
        </span>
      </router-link>

      <div class="hidden lg:flex items-center bg-gray-100 dark:bg-dark-hover rounded-full px-4 py-2 w-full max-w-xs group border border-transparent focus-within:border-primary/30 focus-within:bg-white dark:focus-within:bg-dark-secondary focus-within:shadow-sm transition-all duration-300">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400 group-focus-within:text-primary transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
        <input 
          type="text" 
          placeholder="Search your network..." 
          class="bg-transparent border-none focus:ring-0 text-sm ml-2 outline-none dark:text-gray-200 w-full placeholder:text-gray-400 font-medium" 
        />
      </div>
    </div>

    <!-- Center: Navigation Links -->
    <div class="hidden md:flex items-center gap-2 h-full flex-1 justify-center">
      <router-link 
        v-for="link in navLinks" 
        :key="link.to"
        :to="link.to" 
        class="h-12 px-6 flex items-center rounded-xl transition-all duration-300 group relative"
        :class="$route.path === link.to ? 'text-primary bg-primary/5' : 'text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-dark-hover'"
      >
        <component :is="link.icon" class="h-6 w-6 transition-transform group-hover:-translate-y-0.5" />
        <div 
          v-if="$route.path === link.to" 
          class="absolute bottom-0 left-0 right-0 h-0.5 bg-primary rounded-full transition-all"
        ></div>
        <div class="absolute -top-10 left-1/2 -translate-x-1/2 bg-gray-900 text-white text-[10px] px-2 py-1 rounded opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none whitespace-nowrap font-bold">
          {{ link.label }}
        </div>
      </router-link>
    </div>

    <!-- Right: Profile & Actions -->
    <div class="flex items-center gap-3 flex-1 justify-end">
      <div class="flex items-center gap-1 bg-gray-100 dark:bg-dark-hover p-1 rounded-full">
        <router-link to="/chat" class="p-2 text-gray-600 dark:text-gray-300 hover:bg-white dark:hover:bg-dark-secondary hover:text-primary rounded-full hover:shadow-sm transition-all duration-200">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
          </svg>
        </router-link>
        <NotificationBell />
      </div>

      <div class="h-6 w-[1px] bg-gray-200 dark:bg-gray-700 mx-1 hidden sm:block"></div>

      <router-link to="/settings" class="group flex items-center gap-2 hover:bg-gray-100 dark:hover:bg-dark-hover p-1 rounded-full px-2 transition-all duration-200">
        <div class="relative">
          <img :src="user.avatar" alt="User" class="w-8 h-8 rounded-full object-cover ring-2 ring-transparent group-hover:ring-primary/30 transition-all" />
          <div class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-green-500 border-2 border-white dark:border-dark-secondary rounded-full"></div>
        </div>
        <div class="hidden xl:flex flex-col items-start leading-tight">
          <span class="font-bold text-xs text-gray-900 dark:text-gray-100">{{ user.name }}</span>
          <span class="text-[10px] text-gray-500 font-medium">Pro Account</span>
        </div>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 text-gray-400 group-hover:text-primary transition-colors" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
        </svg>
      </router-link>
    </div>
  </nav>
</template>

<script setup>
import { computed, h } from 'vue'
import { useUserStore } from '../../stores/user'
import NotificationBell from './NotificationBell.vue'

const userStore = useUserStore()
const user = computed(() => userStore.currentUser)

const navLinks = [
  { 
    to: '/home', 
    label: 'Home', 
    icon: () => h('svg', { xmlns: 'http://www.w3.org/2000/svg', viewBox: '0 0 20 20', fill: 'currentColor' }, [
      h('path', { d: 'M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z' })
    ])
  },
  { 
    to: '/friends', 
    label: 'Network', 
    icon: () => h('svg', { xmlns: 'http://www.w3.org/2000/svg', viewBox: '0 0 20 20', fill: 'currentColor' }, [
      h('path', { d: 'M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z' })
    ])
  },
  { 
    to: '/groups', 
    label: 'Groups', 
    icon: () => h('svg', { xmlns: 'http://www.w3.org/2000/svg', viewBox: '0 0 20 20', fill: 'currentColor' }, [
      h('path', { d: 'M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z' })
    ])
  }
]
</script>

<style scoped>
.router-link-active {
  position: relative;
}
</style>


