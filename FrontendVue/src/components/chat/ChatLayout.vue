<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useChatStore } from '../../stores/chat'
import { useAuthStore } from '../../stores/auth'
import { usePresenceStore } from '../../stores/presence'
import Navbar from '../layout/Navbar.vue'
import ChatWindow from './ChatWindow.vue'
import CreateGroupModal from './CreateGroupModal.vue'

const chatStore = useChatStore()
const authStore = useAuthStore()
const presenceStore = usePresenceStore()

const showCreateGroup = ref(false)


const isMobile = ref(false)
const checkMobile = () => {
  isMobile.value = window.innerWidth < 768
}

onMounted(() => {
  chatStore.init()
  checkMobile()
  window.addEventListener('resize', checkMobile)
})


onUnmounted(() => {
  window.removeEventListener('resize', checkMobile)
})

const selectConversation = (conv) => {
  chatStore.selectConversation(conv)
}

const getConversationName = (conv) => {
  if (conv.type === 'group') return conv.name
  const other = conv.users.find(u => u.id !== authStore.user?.id)
  return other?.name || 'Unknown User'
}

const getConversationAvatar = (conv) => {
  if (conv.type === 'group') {
     if (conv.avatar) {
        return conv.avatar.startsWith('http') ? conv.avatar : `${import.meta.env.VITE_BACKEND_URL || 'http://127.0.0.1:8000'}/storage/${conv.avatar}`
     }
     return 'https://ui-avatars.com/api/?name=' + encodeURIComponent(conv.name) + '&background=random'
  }
  const other = conv.users.find(u => u.id !== authStore.user?.id)
  return other?.avatar || 'https://i.pravatar.cc/150'
}

const getOtherUser = (conv) => {
  if (!conv || !conv.users) return {}
  if (conv.type === 'group') return null
  return conv.users.find(u => u.id !== authStore.user?.id) || {}
}

const formatTime = (dateString) => {
  if (!dateString) return ''
  const date = new Date(dateString)
  const now = new Date()
  
  if (date.toDateString() === now.toDateString()) {
    return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
  }
  
  const yesterday = new Date(now)
  yesterday.setDate(yesterday.getDate() - 1)
  if (date.toDateString() === yesterday.toDateString()) {
    return 'Yesterday'
  }
  
  if (now - date < 7 * 24 * 60 * 60 * 1000) {
    return date.toLocaleDateString([], { weekday: 'short' })
  }
  
  return date.toLocaleDateString([], { month: 'short', day: 'numeric' })
}
</script>

<template>
  <div class="h-screen flex flex-col bg-gradient-to-br from-gray-50 via-white to-purple-50/30 dark:from-[#0a0a0a] dark:via-[#121212] dark:to-[#1a0a1a] overflow-hidden">
    <!-- Navbar at the top - Hidden on mobile when chat is active -->
    <Navbar v-if="!isMobile || !chatStore.activeConversation" />

    <div class="flex flex-1 overflow-hidden relative">
      <!-- Conversation List Sidebar -->
      <div 
        class="w-full md:w-[380px] border-r border-gray-200/50 dark:border-[#262626]/50 flex flex-col bg-white/80 dark:bg-[#121212]/80 backdrop-blur-xl transition-all duration-300"
        :class="{
          'hidden md:flex': chatStore.activeConversation && isMobile,
          'flex': !chatStore.activeConversation || !isMobile
        }"
      >
        <div class="px-5 pt-6 pb-4">
           <div class="flex items-center justify-between mb-5">
              <h2 class="text-3xl font-bold bg-gradient-to-r from-[#667eea] to-[#764ba2] bg-clip-text text-transparent">Chats</h2>
              
              <!-- New Group Button -->
              <button @click="showCreateGroup = true" class="p-2.5 hover:bg-gradient-to-br hover:from-purple-50 hover:to-blue-50 dark:hover:from-purple-900/20 dark:hover:to-blue-900/20 rounded-full transition-all duration-200 hover:scale-110 group relative" title="New Group">
                 <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-700 dark:text-gray-300 group-hover:text-purple-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 14v6m-3-3h6M6 20h3a2 2 0 012 2v0a2 2 0 01-2 2H6a2 2 0 01-2-2v0a2 2 0 012-2zm12-4v0a2 2 0 012 2H20a2 2 0 01-2-2v0a2 2 0 012-2zm-6 0v0a2 2 0 012 2H12a2 2 0 01-2-2v0a2 2 0 012-2zm-6 0v0a2 2 0 012 2H6a2 2 0 01-2-2v0a2 2 0 012-2z" /></svg>
                 <span class="absolute -top-1 -right-1 flex h-3 w-3">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-purple-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-purple-500"></span>
                 </span>
              </button>
           </div>
           
           <!-- Search with Glassmorphism -->
           <div class="relative group">
              <input 
                type="text" 
                placeholder="Search conversations..." 
                class="w-full bg-gray-100/80 dark:bg-[#1e1e1e]/80 backdrop-blur-sm text-gray-900 dark:text-gray-200 rounded-full py-3 pl-11 pr-4 text-[15px] border border-gray-200/50 dark:border-gray-700/50 outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50 transition-all placeholder-gray-400 shadow-sm"
              />
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 absolute left-4 top-3.5 text-gray-400 group-focus-within:text-purple-500 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
           </div>
        </div>

        <div class="flex-1 overflow-y-auto custom-scrollbar px-3 pb-3 space-y-1">
          <div 
            v-for="conv in chatStore.conversations" 
            :key="conv.id"
            class="flex items-center gap-3 p-3 rounded-2xl cursor-pointer transition-all duration-200 group relative"
            :class="chatStore.activeConversation?.id === conv.id 
              ? 'bg-gradient-to-br from-purple-500/10 to-blue-500/10 dark:from-purple-500/20 dark:to-blue-500/20 shadow-md border border-purple-200/50 dark:border-purple-500/30' 
              : 'hover:bg-gray-50/80 dark:hover:bg-[#1a1a1a]/80 hover:shadow-sm'"
            @click="selectConversation(conv)"
          >
            <div class="relative flex-shrink-0">
              <img :src="getConversationAvatar(conv)" class="w-14 h-14 rounded-full object-cover border-2 border-gray-100 dark:border-[#2a2a2a] shadow-sm group-hover:scale-105 transition-transform" />
              <!-- Online status (only for private) -->
              <span v-if="conv.type === 'private' && presenceStore.isUserOnline(getOtherUser(conv)?.id)" class="absolute bottom-0 right-0 w-4 h-4 bg-gradient-to-br from-green-400 to-green-500 border-2 border-white dark:border-[#121212] rounded-full animate-pulse"></span>
            </div>
            
            <div class="flex-1 min-w-0">
               <div class="flex justify-between items-center mb-1">
                  <h3 class="font-bold text-gray-900 dark:text-gray-100 truncate" :class="{'text-transparent bg-clip-text bg-gradient-to-r from-gray-900 to-gray-700 dark:from-white dark:to-gray-300': !chatStore.activeConversation?.id === conv.id}">
                    {{ getConversationName(conv) }}
                  </h3>
                  <span class="text-[11px] font-medium text-gray-400 whitespace-nowrap">{{ formatTime(conv.lastMessage?.created_at) }}</span>
               </div>
               
               <div class="flex justify-between items-center">
                  <p class="text-sm text-gray-500 dark:text-gray-400 truncate pr-2 group-hover:text-gray-700 dark:group-hover:text-gray-300 transition-colors">
                     <span v-if="conv.lastMessage?.sender_id === authStore.user?.id">You: </span>
                     {{ conv.lastMessage?.type === 'text' ? (conv.lastMessage?.content || 'Sent a file') : 'Sent an attachment' }}
                  </p>
                  
                  <span v-if="conv.unread_count > 0" class="min-w-[20px] h-5 px-1.5 flex items-center justify-center bg-gradient-to-r from-purple-500 to-blue-500 text-white text-[10px] font-bold rounded-full shadow-lg shadow-purple-500/20 animate-bounce">
                     {{ conv.unread_count }}
                  </span>
               </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Main Chat Window -->
      <transition name="fade" mode="out-in">
        <ChatWindow 
          v-if="chatStore.activeConversation" 
          :key="chatStore.activeConversation.id" 
          class="flex-1"
          :class="{
            'fixed inset-0 z-50': isMobile,
            'relative': !isMobile
          }"
        />
        
        <!-- Empty State with Animation -->
        <div v-else class="flex-1 bg-white/50 dark:bg-[#0a0a0a]/50 backdrop-blur-sm relative overflow-hidden">
           <!-- Decorative Background Blobs -->
           <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-purple-500/5 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2"></div>
           <div class="absolute bottom-0 left-0 w-[500px] h-[500px] bg-blue-500/5 rounded-full blur-3xl translate-y-1/2 -translate-x-1/2"></div>
           
           <div class="h-full flex flex-col items-center justify-center text-center p-6 space-y-6 relative z-10">
              <div class="w-28 h-28 rounded-full bg-gradient-to-br from-purple-500/10 to-blue-500/10 dark:from-purple-500/20 dark:to-blue-500/20 border-2 border-purple-200/50 dark:border-purple-500/30 flex items-center justify-center backdrop-blur-sm shadow-xl animate-float">
                 <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 text-purple-500/80" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
              </div>
              <div class="space-y-2">
                 <h2 class="text-3xl font-bold bg-gradient-to-r from-[#667eea] to-[#764ba2] bg-clip-text text-transparent">Your Messages</h2>
                 <p class="text-gray-500 dark:text-gray-400 max-w-md">Send private photos and messages to a friend. Start a conversation now!</p>
              </div>
              <button class="bg-gradient-to-br from-[#667eea] to-[#764ba2] text-white px-8 py-3 rounded-full font-semibold hover:shadow-2xl hover:shadow-purple-500/40 hover:scale-105 transition-all duration-200 flex items-center gap-2" @click="showCreateGroup = true">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                <span>New Group Chat</span>
              </button>
           </div>
        </div>
      </transition>
      
      <CreateGroupModal :isOpen="showCreateGroup" @close="showCreateGroup = false" />
    </div>
  </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #dbdbdb;
  border-radius: 10px;
}
dark .custom-scrollbar::-webkit-scrollbar-thumb {
  background: #363636;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
</style>
