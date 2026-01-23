<template>
  <div v-if="isOpen" class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 animate-fade-in" @click.self="$emit('close')">
    <div class="bg-white dark:bg-dark-secondary w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[80vh] animate-scale-up">
      <!-- Header -->
      <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center bg-white dark:bg-dark-secondary sticky top-0 z-10">
         <h3 class="font-bold text-lg text-gray-900 dark:text-gray-100">Friend Requests</h3>
         <button @click="$emit('close')" class="p-2 hover:bg-gray-100 dark:hover:bg-dark-hover rounded-full transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
               <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
         </button>
      </div>

      <!-- Requests List -->
      <div class="flex-1 overflow-y-auto p-4 space-y-3">
         <div v-if="friendRequests.length === 0" class="text-center py-8 text-gray-500">
            No pending friend requests
         </div>
         <div v-else v-for="request in friendRequests" :key="request.id" class="rounded-lg p-4 hover:bg-gray-100 dark:hover:bg-gray-900 transition-colors transition-transform duration-300 transition-all ease-in-out hover:scale-[1.02]">
            <div class="flex items-start gap-3">
               <img 
                  :src="getAvatarUrl(request.sender?.avatar)" 
                  alt="User" 
                  class="w-16 h-16 rounded-full object-cover border-2 border-gray-200 dark:border-gray-600 shadow-sm cursor-pointer" 
                  @click="$router.push(`/profile/${request.sender?.username}`); emit('close')"
               />
               <div class="flex-1 min-w-0">
                  <h4 
                     class="font-bold text-base text-gray-900 dark:text-gray-100 mb-0.5 cursor-pointer hover:underline"
                     @click="$router.push(`/profile/${request.sender?.username}`); emit('close')"
                  >
                     {{ request.sender?.name }}
                  </h4>
                  <p v-if="request.sender?.mutual_friends_count" class="text-xs text-gray-500 dark:text-gray-400 mb-1">{{ request.sender?.mutual_friends_count }} mutual friends</p>
                  <p v-else class="text-xs text-gray-500 dark:text-gray-400 mb-1">New friend request</p>
                  <p class="text-xs text-gray-400 dark:text-gray-500 mb-3">{{ formatTime(request.created_at) }}</p>
               </div>
               <div class="flex gap-2">
                <button @click="confirmRequest(request.sender?.id)" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-600 transition-colors flex items-center justify-center font-semibold text-sm">
                   Accept
                </button>
                <button @click="deleteRequest(request.sender?.id)" class="bg-gray-200 dark:bg-dark-hover text-gray-700 dark:text-gray-300 px-4 py-2 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors flex items-center justify-center font-semibold text-sm">
                   Reject
                </button>
              </div>
            </div>
         </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useUserStore } from '../../stores/user'
import { useNotificationStore } from '../../stores/notification'

const props = defineProps({
  isOpen: Boolean
})

const emit = defineEmits(['close'])

const userStore = useUserStore()
const notificationStore = useNotificationStore()

// Real friend requests from store
const friendRequests = computed(() => userStore.friendRequests)

const confirmRequest = async (id) => {
  try {
    await userStore.acceptFriendRequest(id)
  } catch (err) {
    notificationStore.notify('Failed to accept request', 'error')
  }
}

const deleteRequest = async (id) => {
  try {
    await userStore.rejectFriendRequest(id)
  } catch (err) {
    notificationStore.notify('Failed to delete request', 'error')
  }
}

const getAvatarUrl = (path) => {
  if (!path) return 'https://ui-avatars.com/api/?name=User&background=random'
  if (path.startsWith('http')) return path
  return `${import.meta.env.VITE_BACKEND_URL}/storage/${path}`
}

const formatTime = (date) => {
  if (!date) return ''
  const diff = Math.floor((Date.now() - new Date(date).getTime()) / 1000)
  if (diff < 60) return 'Just now'
  if (diff < 3600) return `${Math.floor(diff / 60)}m ago`
  if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`
  return `${Math.floor(diff / 86400)}d ago`
}
</script>

<style scoped>
@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}
.animate-fade-in {
  animation: fadeIn 0.2s ease-out;
}

@keyframes scaleUp {
  from { transform: scale(0.95); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}
.animate-scale-up {
  animation: scaleUp 0.2s ease-out;
}
</style>
