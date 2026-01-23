<template>
  <aside class="hidden xl:block w-[320px] h-[calc(100vh-70px)] sticky top-[70px] overflow-y-auto hover:overflow-y-scroll hide-scrollbar pb-4 space-y-2">
    
    <!-- Sponsored Card (Optional) -->
    <div class="bg-white dark:bg-dark-secondary rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden p-3">
      <h3 class="text-xs font-bold text-gray-500 dark:text-gray-400 mb-2">Sponsored</h3>
      <a href="#" class="flex items-start gap-3 hover:bg-gray-50 dark:hover:bg-dark-hover p-2 rounded-lg transition-colors -m-2">
        <img src="https://picsum.photos/80/80?random=30" alt="Ad" class="w-20 h-20 rounded-lg object-cover border border-gray-200 dark:border-gray-700" />
        <div class="flex flex-col flex-1 min-w-0">
          <span class="font-semibold text-sm text-gray-900 dark:text-gray-100 truncate">Amazing Product</span>
          <span class="text-xs text-gray-500 dark:text-gray-400">example.com</span>
        </div>
      </a>
    </div>

    <!-- Friend Requests Card -->
    <div class="bg-white dark:bg-dark-secondary rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
      <div class="p-3 flex justify-between items-center">
        <h3 class="font-bold text-sm text-gray-900 dark:text-gray-100">Friend Requests</h3>
        <span v-if="friendRequests.length > 0" class="text-xs font-semibold text-primary bg-blue-100 dark:bg-blue-900/30 px-2 py-0.5 rounded-full">{{ friendRequests.length }}</span>
      </div>
      
      <div class="">
        <div v-for="request in visibleRequests" :key="request.id" class="p-3 hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors">
          <div class="flex items-start gap-3">
            <img 
              :src="getAvatarUrl(request.sender?.avatar)" 
              alt="User" 
              class="w-12 h-12 rounded-full object-cover border border-gray-200 dark:border-gray-700 cursor-pointer" 
              @click="$router.push(`/profile/${request.sender?.username}`)"
            />
            <div class="flex-1 min-w-0">
              <h4 
                class="font-bold text-sm text-gray-900 dark:text-gray-100 truncate cursor-pointer "
                @click="$router.push(`/profile/${request.sender?.username}`)"
              >
                {{ request.sender?.name }}
              </h4>
              <p v-if="request.sender?.mutual_friends_count" class="text-xs text-gray-500 dark:text-gray-400 mb-2">{{ request.sender?.mutual_friends_count }} mutual friends</p>
              <p v-else class="text-xs text-gray-500 dark:text-gray-400 mb-2">New request</p>
            </div>
            <div class="flex gap-2">
                <button @click="confirmRequest(request.sender?.id)" class="flex-1 bg-primary text-white p-2 rounded-lg hover:bg-blue-600 transition-colors flex items-center justify-center">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                  </svg>
                </button>
                <button @click="deleteRequest(request.sender?.id)" class="flex-1 bg-gray-200 dark:bg-dark-hover text-gray-700 dark:text-gray-300 p-2 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors flex items-center justify-center">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                  </svg>
                </button>
              </div>
          </div>
        </div>
      </div>
      <span v-if="friendRequests.length === 0" class="p-4 text-sm font-semibold justify-center flex items-center text-gray-500 dark:text-gray-400">
        No requests
      </span>
      <div v-else class="p-2 border-t border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors">
        <button @click="showRequestsModal = true" class="w-full flex items-center justify-center gap-1 text-xs font-semibold text-gray-600 dark:text-gray-400 py-2">
          See all requests
        </button>
      </div>
    </div>

    <!-- Group Chats Card -->
    <div class="bg-white dark:bg-dark-secondary rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
      <div class="p-3 flex justify-between items-center">
        <h3 class="font-bold text-sm text-gray-900 dark:text-gray-100">Group Chats</h3>
        <button class="text-primary hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-full p-1 transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" />
          </svg>
        </button>
      </div>
      
      <ul class="">
        <!-- Group Chat Item -->
        <li v-for="conv in groupConversations" :key="conv.id">
          <a @click.prevent="openGroupChat(conv)" href="#" class="flex items-center gap-3 p-3 hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors group">
            <div class="relative flex-shrink-0">
              <img :src="getChatAvatar(conv)" alt="Group" class="w-10 h-10 rounded-lg object-cover border border-gray-200 dark:border-gray-700" />
              <span v-if="conv.unread_count > 0" class="absolute -top-1 -right-1 min-w-[18px] h-[18px] bg-red-500 border-2 border-white dark:border-dark-secondary rounded-full text-[9px] font-bold text-white flex items-center justify-center px-1">
                {{ conv.unread_count > 9 ? '9+' : conv.unread_count }}
              </span>
            </div>
            <div class="flex-1 min-w-0">
              <div class="flex items-center justify-between mb-0.5">
                <h4 class="font-semibold text-sm text-gray-900 dark:text-gray-100 truncate">{{ getChatName(conv) }}</h4>
                <span v-if="conv.last_message" class="text-[10px] text-gray-400">{{ chatStore.formatTime(conv.last_message.created_at) }}</span>
              </div>
              <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                {{ conv.last_message ? conv.last_message.content : 'New group' }}
              </p>
            </div>
          </a>
        </li>
      </ul>
      <div v-if="groupConversations.length === 0" class="p-8 text-center text-gray-500 text-xs">
        No groups joined yet.
      </div>
    </div>

  </aside>

  <!-- Friend Requests Modal -->
  <Teleport to="body">
    <FriendRequestsModal :isOpen="showRequestsModal" @close="showRequestsModal = false" />
  </Teleport>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import FriendRequestsModal from '../common/FriendRequestsModal.vue'
import { useUserStore } from '../../stores/user'
import { useNotificationStore } from '../../stores/notification'
import { useChatStore } from '../../stores/chat'

const userStore = useUserStore()
const notificationStore = useNotificationStore()
const chatStore = useChatStore()
const showRequestsModal = ref(false)

// Real friend requests from store
const friendRequests = computed(() => userStore.friendRequests)

// Show only first 3 requests in sidebar
const visibleRequests = computed(() => friendRequests.value.slice(0, 3))

onMounted(() => {
  if (friendRequests.value.length === 0) {
    userStore.fetchFriendRequests()
  }
  if (chatStore.conversations.length === 0) {
    chatStore.fetchConversations()
  }
})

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

// Group Chat Logic
const groupConversations = computed(() => {
  return chatStore.conversations.filter(c => c.type === 'group').slice(0, 5)
})

const getChatName = (conv) => {
  if (!conv) return ''
  return conv.name
}

const getChatAvatar = (conv) => {
  if (!conv) return 'https://i.pravatar.cc/150'
  if (!conv.avatar) return 'https://ui-avatars.com/api/?name=' + encodeURIComponent(conv.name) + '&background=random'
  if (conv.avatar.startsWith('http')) return conv.avatar
  return `${import.meta.env.VITE_BACKEND_URL || 'http://127.0.0.1:8000'}/storage/${conv.avatar}`
}

const openGroupChat = (conv) => {
  chatStore.activeConversation = conv
  chatStore.isFloatingOpen = true
  chatStore.subscribeToChat(conv.id)
  chatStore.fetchMessages(conv.id)
}

const getAvatarUrl = (path) => {
  if (!path) return 'https://ui-avatars.com/api/?name=User&background=random'
  if (path.startsWith('http')) return path
  return `${import.meta.env.VITE_BACKEND_URL}/storage/${path}`
}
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
