<template>
  <MainLayout>
    <div class="max-w-2xl mx-auto pb-20">
      <!-- Header -->
      <div class="bg-white dark:bg-dark-secondary rounded-xl shadow-sm border border-gray-100 dark:border-dark-hover p-4 mb-4 flex items-center justify-between sticky top-[4.5rem] z-10">
        <h1 class="text-xl font-bold text-gray-900 dark:text-gray-100">Notifications</h1>
        <button 
          v-if="unreadCount > 0"
          @click="markAllAsRead" 
          class="text-primary hover:text-primary-dark font-semibold text-sm transition-colors"
          :disabled="loading"
        >
          Mark all as read
        </button>
      </div>

      <!-- Loading State -->
      <div v-if="loading && notifications.length === 0" class="flex justify-center py-12">
        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
      </div>

      <!-- Empty State -->
      <div v-else-if="notifications.length === 0" class="bg-white dark:bg-dark-secondary rounded-xl shadow-sm border border-gray-100 dark:border-dark-hover p-12 text-center mt-4">
        <div class="bg-blue-50 dark:bg-dark-hover w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
          </svg>
        </div>
        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-1">No notifications yet</h3>
        <p class="text-gray-500 dark:text-gray-400">When you get notifications, they'll show up here.</p>
      </div>

      <!-- Notification List -->
      <div v-else class="space-y-2">
        <div 
          v-for="notification in notifications" 
          :key="notification.id"
          @click="handleNotificationClick(notification)"
          class="group bg-white dark:bg-dark-secondary rounded-xl p-4 border border-gray-100 dark:border-dark-hover hover:border-primary/30 dark:hover:border-primary/30 transition-all cursor-pointer relative overflow-hidden"
          :class="{ 'bg-blue-50/50 dark:bg-blue-900/10 border-blue-100 dark:border-blue-900/30': !notification.read_status }"
        >
          <!-- Unread Indicator Dot -->
          <div v-if="!notification.read_status" class="absolute top-4 right-4 w-2 h-2 bg-primary rounded-full shadow-sm"></div>

          <div class="flex items-start gap-4">
            <!-- Actor Avatar -->
            <div class="relative flex-shrink-0">
               <img 
                  :src="getActorAvatar(notification)" 
                  class="w-12 h-12 rounded-full object-cover border border-gray-200 dark:border-dark-hover"
                  alt="User avatar"
                />
                <!-- Type Icon Badge -->
                <div class="absolute -bottom-1 -right-1 bg-white dark:bg-dark-secondary rounded-full p-1 shadow-sm border border-gray-100 dark:border-dark-hover flex items-center justify-center w-6 h-6">
                  <!-- Like -->
                  <svg v-if="notification.type === 'like'" class="w-3.5 h-3.5 text-red-500 fill-current" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd" /></svg>
                  <!-- Comment -->
                  <svg v-else-if="notification.type === 'comment'" class="w-3.5 h-3.5 text-blue-500 fill-current" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10c0 3.866-3.582 7-8 7a8.841 8.841 0 01-4.083-.98L2 17l1.338-3.123C2.493 12.767 2 11.434 2 10c0-3.866 3.582-7 8-7s8 3.134 8 7zM7 9H5v2h2V9zm8 0h-2v2h2V9zM9 9h2v2H9V9z" clip-rule="evenodd" /></svg>
                  <!-- Follow -->
                  <svg v-else-if="notification.type === 'follow'" class="w-3.5 h-3.5 text-green-500 fill-current" viewBox="0 0 20 20"><path d="M8 9a3 3 0 100-6 3 3 0 000 6zM8 11a6 6 0 016 6H2a6 6 0 016-6zM16 7a1 1 0 10-2 0v1h-1a1 1 0 100 2h1v1a1 1 0 102 0v-1h1a1 1 0 100-2h-1V7z" /></svg>
                  <!-- Repost -->
                  <svg v-else-if="notification.type === 'repost'" class="w-3.5 h-3.5 text-green-600 fill-current" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 2a1 1 0 011 1v2.101a7.002 7.002 0 0111.601 2.566 1 1 0 11-1.885.666A5.002 5.002 0 005.999 7H9a1 1 0 010 2H4a1 1 0 01-1-1V3a1 1 0 011-1zm.008 9.057a1 1 0 011.276.61A5.002 5.002 0 0014.001 13H11a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0v-2.101a7.002 7.002 0 01-11.601-2.566 1 1 0 01.61-1.276z" clip-rule="evenodd" /></svg>
                   <!-- Default -->
                  <svg v-else class="w-3.5 h-3.5 text-gray-500 fill-current" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                </div>
            </div>

            <!-- Content -->
            <div class="flex-1 min-w-0 pt-0.5">
              <p class="text-gray-900 dark:text-gray-100 text-[15px] leading-snug" v-html="notification.content"></p>
              <span class="text-xs text-gray-500 dark:text-gray-400 mt-1.5 block font-medium">
                {{ formatTime(notification.created_at) }}
              </span>
            </div>
            
            <!-- Delete Action (visible on hover) -->
             <button 
                @click.stop="deleteNotification(notification.id)"
                class="md:opacity-0 group-hover:opacity-100 p-2 text-gray-400 hover:text-red-500 transition-all rounded-full hover:bg-red-50 dark:hover:bg-red-900/20 -mr-2 -mt-2"
                title="Remove notification"
             >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
             </button>
          </div>
        </div>
      </div>
    </div>
  </MainLayout>
</template>

<script setup>
import { computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import MainLayout from '../components/layout/MainLayout.vue'
import { useNotificationStore } from '../stores/notifications'
import { useAuthStore } from '../stores/auth'

const notificationStore = useNotificationStore()
const authStore = useAuthStore()
const router = useRouter()

const notifications = computed(() => notificationStore.notifications)
const unreadCount = computed(() => notificationStore.unreadCount)
const loading = computed(() => notificationStore.loading)

const markAllAsRead = async () => {
  await notificationStore.markAsRead()
}

const handleNotificationClick = async (notification) => {
  // Mark as read
  if (!notification.read_status) {
    notificationStore.markAsRead(notification.id)
  }
  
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

const deleteNotification = async (id) => {
    if (confirm('Are you sure you want to delete this notification?')) {
        await notificationStore.deleteNotification(id)
    }
}

const getActorAvatar = (notification) => {
  if (notification.actors_data && notification.actors_data.length > 0) {
    const avatar = notification.actors_data[0].avatar
    if (!avatar) return '/default-avatar.png'
    if (avatar.startsWith('http')) return avatar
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

onMounted(() => {
    notificationStore.fetchNotifications(50) 
})
</script>
