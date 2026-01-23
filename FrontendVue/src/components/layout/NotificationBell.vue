<template>
  <div class="relative">
    <button 
      @click="togglePanel" 
      class="relative p-2 bg-light dark:bg-dark-hover rounded-full text-gray-900 dark:text-gray-100 hover:bg-gray-200 dark:hover:bg-dark-hover/80 transition"
    >
      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
        <path d="M10 2a6 6 0 00-6 6v3.586l-.707.707A1 1 0 004 14h12a1 1 0 00.707-1.707L16 11.586V8a6 6 0 00-6-6zM10 18a3 3 0 01-3-3h6a3 3 0 01-3 3z" />
      </svg>
      <span 
        v-if="unreadCount > 0" 
        class="absolute -top-1 -right-1 bg-red-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center"
      >
        {{ unreadCount > 9 ? '9+' : unreadCount }}
      </span>
    </button>

    <!-- Notification Panel -->
    <transition
      enter-active-class="transition ease-out duration-200"
      enter-from-class="opacity-0 scale-95"
      enter-to-class="opacity-100 scale-100"
      leave-active-class="transition ease-in duration-100"
      leave-from-class="opacity-100 scale-100"
      leave-to-class="opacity-0 scale-95"
    >
      <div 
        v-if="isOpen" 
        class="fixed sm:absolute left-4 right-4 sm:left-auto sm:right-0 mt-2 sm:w-96 bg-white dark:bg-dark-secondary rounded-lg shadow-2xl border border-gray-200 dark:border-dark-hover overflow-hidden z-50"
        @click.stop
      >
        <!-- Header -->
        <div class="px-4 py-3 border-b border-gray-200 dark:border-dark-hover flex items-center justify-between">
          <h3 class="text-xl font-bold dark:text-gray-100">Notifications</h3>
          <button 
            v-if="unreadCount > 0"
            @click="markAllAsRead" 
            class="text-sm text-primary hover:underline"
          >
            Mark all as read
          </button>
        </div>

        <!-- Notification List -->
        <div class="max-h-96 overflow-y-auto custom-scrollbar">
          <div v-if="loading" class="p-8 text-center">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary mx-auto"></div>
          </div>
          
          <div v-else-if="notifications.length === 0" class="p-8 text-center text-gray-500 dark:text-gray-400">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto mb-2 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
            <p>No notifications yet</p>
          </div>

          <div v-else>
            <div 
              v-for="notification in notifications" 
              :key="notification.id"
              @click="handleNotificationClick(notification)"
              class="px-4 py-3 hover:bg-gray-50 dark:hover:bg-dark-hover cursor-pointer transition border-b border-gray-100 dark:border-dark-hover/50"
              :class="{ 'bg-blue-50 dark:bg-blue-900/10': !notification.read_status }"
            >
              <div class="flex items-start gap-3">
                <!-- Avatar -->
                <img 
                  :src="getActorAvatar(notification)" 
                  class="w-12 h-12 rounded-full object-cover flex-shrink-0"
                  alt="User avatar"
                />
                
                <!-- Content -->
                <div class="flex-1 min-w-0">
                  <p class="text-sm dark:text-gray-200" v-html="notification.content"></p>
                  <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    {{ formatTime(notification.created_at) }}
                  </p>
                </div>

                <!-- Unread indicator -->
                <div v-if="!notification.read_status" class="w-2 h-2 bg-primary rounded-full flex-shrink-0 mt-2"></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Footer -->
        <router-link 
          to="/notifications" 
          class="block px-4 py-3 text-center text-sm text-primary hover:bg-gray-50 dark:hover:bg-dark-hover border-t border-gray-200 dark:border-dark-hover font-semibold"
          @click="isOpen = false"
        >
          See all notifications
        </router-link>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useNotificationStore } from '../../stores/notifications'
import { useAuthStore } from '../../stores/auth'
import { useRouter } from 'vue-router'

const notificationStore = useNotificationStore()
const authStore = useAuthStore()
const router = useRouter()

const isOpen = ref(false)

const notifications = computed(() => notificationStore.notifications.slice(0, 5))
const unreadCount = computed(() => notificationStore.unreadCount)
const loading = computed(() => notificationStore.loading)

const togglePanel = () => {
  isOpen.value = !isOpen.value
  if (isOpen.value && notifications.value.length === 0) {
    notificationStore.fetchNotifications()
  }
}

const markAllAsRead = async () => {
  await notificationStore.markAsRead()
}

const handleNotificationClick = async (notification) => {
  // Mark as read
  if (!notification.read_status) {
    await notificationStore.markAsRead(notification.id)
  }
  
  // Close panel
  isOpen.value = false
  
  if (notification.post_id) {
    // Navigate to home feed
    await router.push({ name: 'home' })
    
    // Wait for navigation and DOM update
    await new Promise(resolve => setTimeout(resolve, 300))
    
    // Find the post element and scroll to it
    const postElement = document.querySelector(`[data-post-id="${notification.post_id}"]`)
    
    if (postElement) {
      // Smooth scroll to post
      postElement.scrollIntoView({ behavior: 'smooth', block: 'center' })
      
      // Highlight effect
      postElement.classList.add('ring-2', 'ring-primary', 'ring-offset-2')
      setTimeout(() => {
        postElement.classList.remove('ring-2', 'ring-primary', 'ring-offset-2')
      }, 2000)
      
      // If it's a comment notification, open the comment modal
      if (notification.type === 'comment') {
        await new Promise(resolve => setTimeout(resolve, 500))
        const commentButton = postElement.querySelector('[data-comment-button]')
        if (commentButton) {
          commentButton.click()
        }
      }
    }
  } else if (notification.type === 'follow') {
    // Navigate to profile of the first actor
    if (notification.actors_data?.[0]?.username) {
      router.push(`/@${notification.actors_data[0].username}`)
    }
  }
}

const getActorAvatar = (notification) => {
  if (notification.actors_data && notification.actors_data.length > 0) {
    const avatar = notification.actors_data[0].avatar
    // Debug log
    // console.log('Avatar URL:', avatar, typeof avatar)
    if (!avatar) return '/default-avatar.png'
    if (avatar.startsWith('http')) return avatar
    // Use optional chain for safety
    return `${import.meta.env.VITE_BACKEND_URL}/storage/${avatar}`
  }
  return '/default-avatar.png'
}

const formatTime = (timestamp) => {
  const now = new Date()
  const time = new Date(timestamp)
  const diff = Math.floor((now - time) / 1000)

  if (diff < 60) return 'Just now'
  if (diff < 3600) return `${Math.floor(diff / 60)}m ago`
  if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`
  if (diff < 604800) return `${Math.floor(diff / 86400)}d ago`
  return time.toLocaleDateString()
}

// Close panel when clicking outside
const handleClickOutside = (event) => {
  if (isOpen.value && !event.target.closest('.relative')) {
    isOpen.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
  // Subscribe to real-time notifications
  if (authStore.user?.id) {
    notificationStore.subscribeToNotifications(authStore.user.id)
    notificationStore.fetchNotifications()
  }
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
  if (authStore.user?.id) {
    notificationStore.unsubscribeFromNotifications(authStore.user.id)
  }
})
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}

.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #cbd5e0;
  border-radius: 3px;
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #a0aec0;
}
</style>
