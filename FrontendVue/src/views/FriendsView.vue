<template>
  <MainLayout>
    <div class="space-y-6">
      <!-- Premium Icon-Only Tabs with Parallax -->
      <div class="relative">
        <!-- Glassmorphic Tab Container -->
        <div class="bg-white/80 dark:bg-dark-secondary/80 backdrop-blur-xl rounded-2xl shadow-lg border border-gray-200/50 dark:border-gray-700/50 p-2 overflow-x-auto hide-scrollbar sticky top-[75px] z-20">
          <!-- Animated Background Indicator -->
          <div 
            class="absolute top-2 h-[calc(100%-16px)] bg-gradient-to-r from-blue-500 to-purple-600 rounded-xl transition-all duration-500 ease-out shadow-lg"
            :style="{ 
              width: 'calc(33.333% - 8px)',
              left: activeTab === 'suggestions' ? '8px' : activeTab === 'requests' ? 'calc(33.333% + 4px)' : 'calc(66.666%)',
              transform: `translateY(${scrollOffset * 0.1}px)`
            }"
          ></div>
          
          <div class="flex gap-2 min-w-max relative z-10">
            <!-- Suggestions Tab -->
            <button 
              class="flex items-center justify-center gap-2 px-6 py-4 rounded-xl font-semibold transition-all duration-300 text-sm md:text-base whitespace-nowrap flex-1 group relative overflow-hidden"
              :class="activeTab === 'suggestions' ? 'text-white scale-105' : 'text-gray-600 dark:text-gray-300 hover:scale-105 hover:bg-gray-100/50 dark:hover:bg-dark-hover/50'" 
              @click="changeTab('suggestions')"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 transition-transform duration-300 group-hover:rotate-12" viewBox="0 0 20 20" fill="currentColor">
                <path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z" />
              </svg>
              <span class="hidden lg:inline font-bold">Discover</span>
            </button>
            
            <!-- Requests Tab -->
            <button 
              class="flex items-center justify-center gap-2 px-6 py-4 rounded-xl font-semibold transition-all duration-300 text-sm md:text-base whitespace-nowrap flex-1 group relative overflow-hidden"
              :class="activeTab === 'requests' ? 'text-white scale-105' : 'text-gray-600 dark:text-gray-300 hover:scale-105 hover:bg-gray-100/50 dark:hover:bg-dark-hover/50'" 
              @click="changeTab('requests')"
            >
              <div class="relative">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 transition-transform duration-300 group-hover:scale-110" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" />
                </svg>
                <span v-if="requestCount > 0" class="absolute -top-2 -right-2 bg-gradient-to-r from-red-500 to-pink-500 text-white text-xs font-bold px-1.5 py-0.5 rounded-full shadow-lg animate-pulse">{{ requestCount }}</span>
              </div>
              <span class="hidden lg:inline font-bold">Requests</span>
            </button>
            
            <!-- All Friends Tab -->
            <button 
              class="flex items-center justify-center gap-2 px-6 py-4 rounded-xl font-semibold transition-all duration-300 text-sm md:text-base whitespace-nowrap flex-1 group relative overflow-hidden"
              :class="activeTab === 'all' ? 'text-white scale-105' : 'text-gray-600 dark:text-gray-300 hover:scale-105 hover:bg-gray-100/50 dark:hover:bg-dark-hover/50'" 
              @click="changeTab('all')"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 transition-transform duration-300 group-hover:-rotate-12" viewBox="0 0 20 20" fill="currentColor">
                <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z" />
              </svg>
              <span class="hidden lg:inline font-bold">My Network</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Content Sections with Parallax -->
      <!-- Friend Requests -->
      <div v-if="activeTab === 'requests'" class="animate-fade-in">
        <div class="flex items-center justify-between mb-6 px-1">
          <h2 class="text-2xl md:text-3xl font-bold bg-gradient-to-r from-gray-900 to-gray-700 dark:from-gray-100 dark:to-gray-300 bg-clip-text text-transparent">Friend Requests</h2>
          <span class="text-sm font-medium bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400 px-3 py-1 rounded-full shadow-sm" v-if="friendRequests.length > 0">{{ friendRequests.length }} Pending</span>
        </div>

        <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <FriendCardSkeleton v-for="i in 3" :key="i" />
        </div>
        <div v-else-if="friendRequests.length === 0" class="text-center text-gray-500 py-10 bg-white dark:bg-dark-secondary rounded-xl border border-dashed border-gray-300 dark:border-gray-700">
           <p class="text-lg">No pending requests</p>
        </div>
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <FriendCard 
            v-for="req in friendRequests" 
            :key="req.id" 
            :friend="req.sender" 
            type="request" 
            @accept="handleAccept" 
            @reject="handleReject" 
          />
        </div>
      </div>

      <!-- Suggestions -->
      <div v-if="activeTab === 'suggestions'" class="animate-fade-in">
        <div class="flex items-center justify-between mb-6 px-1">
          <h2 class="text-2xl md:text-3xl font-bold bg-gradient-to-r from-gray-900 to-gray-700 dark:from-gray-100 dark:to-gray-300 bg-clip-text text-transparent">People You May Know</h2>
          <span class="text-sm  text-blue-500 dark:text-blue-500 bg-gray-100 dark:bg-dark-hover px-3 py-1.5 rounded-full">Personalized</span>
        </div>
        
        <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <FriendCardSkeleton v-for="i in 3" :key="i" />
        </div>
        <div v-else-if="suggestions.length === 0" class="text-center text-gray-500 py-10">No new suggestions.</div>
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <FriendCard 
            v-for="sug in suggestions" 
            :key="sug.id" 
            :friend="sug" 
            type="suggestion" 
            @connect="handleConnect" 
          />
        </div>
      </div>

      <!-- All Friends -->
      <div v-if="activeTab === 'all'" class="animate-fade-in">
        <div class="flex items-center justify-between mb-6 px-1">
           <h2 class="text-2xl md:text-3xl font-bold bg-gradient-to-r from-gray-900 to-gray-700 dark:from-gray-100 dark:to-gray-300 bg-clip-text text-transparent">Your Connections</h2>
           <span class="text-sm font-medium bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400 px-3 py-1 rounded-full shadow-sm">{{ friends.length }} Friends</span>
        </div>

        <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <FriendCardSkeleton v-for="i in 6" :key="i" />
        </div>
        <div v-else-if="friends.length === 0" class="text-center text-gray-500 py-10">No friends yet. Start connecting!</div>
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <FriendCard 
            v-for="friend in friends" 
            :key="friend.id" 
            :friend="friend" 
            type="friend" 
            @unfriend="handleUnfriend"
          />
        </div>
      </div>
    </div>
  </MainLayout>
</template>

<script setup>
import MainLayout from '../components/layout/MainLayout.vue'
import FriendCard from '../components/friends/FriendCard.vue'
import FriendCardSkeleton from '../components/friends/FriendCardSkeleton.vue'
import { ref, onMounted, onUnmounted, computed } from 'vue'
import { useUserStore } from '../stores/user'
import { useNotificationStore } from '../stores/notification'

const userStore = useUserStore()
const notificationStore = useNotificationStore()

const activeTab = ref('requests')
const scrollOffset = ref(0)
const loading = ref(false)

const friendRequests = computed(() => userStore.friendRequests)
const friends = computed(() => userStore.friends)
const suggestions = computed(() => userStore.suggestions)
const requestCount = computed(() => friendRequests.value.length)

// We can stick to current tab logic
const changeTab = (tab) => {
  activeTab.value = tab
}

const handleAccept = async (id) => {
    try {
        await userStore.acceptFriendRequest(id)
    } catch (e) {
        console.error(e)
    }
}

const handleReject = async (id) => {
    try {
        await userStore.rejectFriendRequest(id)
    } catch (e) {
        console.error(e)
    }
}

const handleConnect = async (id) => {
    try {
        await userStore.sendFriendRequest(id)
        notificationStore.notify('Friend request sent!', 'success')
    } catch (e) {
        console.error(e)
    }
}

const handleUnfriend = async (id) => {
    if(confirm('Are you sure you want to remove this friend?')) {
        try {
            await userStore.unfriend(id)
            notificationStore.notify('Friend removed! ✓', 'info')
        } catch (e) {
            console.error(e)
        }
    }
}

// Parallax scroll effect
const handleScroll = () => {
  scrollOffset.value = window.scrollY
}

onMounted(async () => {
  window.addEventListener('scroll', handleScroll)
  
  // Stale-while-revalidate: Only show loading if we have no data
  const hasData = userStore.friends.length > 0 || userStore.friendRequests.length > 0
  
  if (!hasData) {
      loading.value = true
  }
  
  // Fetch always (in background if hasData) to get fresh updates
  await Promise.all([
     userStore.fetchFriendRequests(),
     userStore.fetchFriends(),
     userStore.fetchSuggestions()
  ])
  
  loading.value = false
})

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll)
})
</script>

<style scoped>
.hide-scrollbar::-webkit-scrollbar {
    display: none;
}
.hide-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.animate-fade-in {
  animation: fadeIn 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}

/* Glassmorphism effect */
.backdrop-blur-xl {
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
}
</style>
