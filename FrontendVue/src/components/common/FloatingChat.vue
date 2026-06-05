<template>
  <div v-if="!isMainChatPage" class="z-50 font-sans antialiased text-gray-900 dark:text-gray-100">
    
    <!-- 1. Minimized Pill Button (Desktop only) -->
    <Transition name="fade">
      <div 
        v-if="!chatStore.isFloatingOpen" 
        @click="togglePanel"
        class="fixed bottom-6 right-6 hidden lg:flex bg-white dark:bg-[#212328] border border-gray-200 dark:border-[#363636] shadow-lg rounded-full cursor-pointer items-center justify-between py-3 px-5 w-[280px] hover:scale-[1.02] transition-transform select-none z-50 group"
      >
        <div class="flex items-center gap-3">
          <div class="relative">
            <svg viewBox="0 0 24 24" fill="currentColor" class="w-7 h-7 text-gray-900 dark:text-white">
              <path d="M12 2C6.48 2 2 6.03 2 11c0 2.87 1.5 5.43 3.82 7.03-.1.66-.54 2.27-.6 2.47-.13.43.27.79.62.58.33-.2 1.94-1.17 2.65-1.58.49.12 1.01.19 1.56.19 5.52 0 10-4.03 10-9S15.52 2 12 2zm.89 12.33l-2.44-2.61-4.76 2.61 5.23-5.56 2.44 2.61 4.76-2.61-5.23 5.56z"/>
            </svg>
            <span v-if="chatStore.totalUnreadCount > 0" class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-red-500 text-[10px] font-bold text-white">
              {{ chatStore.totalUnreadCount > 9 ? '9+' : chatStore.totalUnreadCount }}
            </span>
          </div>
          <span class="font-semibold text-[16px]">Messages</span>
        </div>
        <div class="flex -space-x-4">
          <img v-for="user in activeUsers.slice(0, 3)" :key="user.id" :src="user.avatar || 'https://i.pravatar.cc/150?u=' + user.id" class="w-8 h-8 rounded-full border-2 border-white dark:border-[#212328] object-cover" />
        </div>
      </div>
    </Transition>

    <!-- 2. Mobile Floating Action Button -->
     <Transition name="fade">
      <button 
        v-if="!chatStore.isFloatingOpen"
        @click="togglePanel"
        class="fixed bottom-24 right-4 lg:hidden bg-white dark:bg-[#212328] text-gray-900 dark:text-white p-3.5 rounded-full shadow-2xl border border-gray-200 dark:border-[#363636] z-40"
      >
         <svg viewBox="0 0 24 24" fill="currentColor" class="w-7 h-7">
            <path d="M12 2C6.48 2 2 6.03 2 11c0 2.87 1.5 5.43 3.82 7.03-.1.66-.54 2.27-.6 2.47-.13.43.27.79.62.58.33-.2 1.94-1.17 2.65-1.58.49.12 1.01.19 1.56.19 5.52 0 10-4.03 10-9S15.52 2 12 2zm.89 12.33l-2.44-2.61-4.76 2.61 5.23-5.56 2.44 2.61 4.76-2.61-5.23 5.56z"/>
         </svg>
         <span v-if="chatStore.totalUnreadCount > 0" class="absolute top-0 right-0 flex h-5 w-5 items-center justify-center rounded-full bg-red-500 text-[11px] font-bold text-white border-2 border-white dark:border-[#212328]">
            {{ chatStore.totalUnreadCount > 9 ? '9+' : chatStore.totalUnreadCount }}
         </span>
      </button>
    </Transition>

    <!-- 3. Main Chat Window -->
    <Transition name="slide-up">
      <div 
         v-show="chatStore.isFloatingOpen" 
         class="fixed inset-0 lg:inset-auto lg:bottom-6 lg:right-6 lg:w-[380px] lg:h-[600px] bg-white dark:bg-[#121212] lg:rounded-t-2xl lg:rounded-b-xl shadow-2xl border border-gray-200 dark:border-[#212328] flex flex-col overflow-hidden z-50 text-gray-900 dark:text-gray-100"
      >
        <!-- View Partitioning -->
        <div class="h-full flex flex-col relative overflow-hidden">
          
          <!-- View 1: Chat List & Search -->
          <div v-if="!activeChat" class="flex flex-col h-full bg-white dark:bg-[#121212]">
            <!-- Header -->
            <div class="px-5 py-4 flex items-center justify-between border-b border-gray-100 dark:border-[#212328]">
              <h2 class="font-bold text-xl text-gray-900 dark:text-gray-100">{{ isSearching ? 'New Message' : (authStore.user?.username || 'Messages') }}</h2>
              <div class="flex items-center gap-4">
                 <button v-if="!isSearching" @click="searchQuery = ''; isSearching = true" class="text-gray-900 dark:text-gray-100 hover:opacity-90">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                 </button>
                 <button v-else @click="isSearching = false; searchQuery = ''" class="text-gray-500 hover:text-gray-900 dark:hover:text-white font-semibold text-sm">
                    Cancel
                 </button>
                 <button @click="togglePanel" class="text-gray-500 hover:text-gray-900 dark:hover:text-white">
                   <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                     <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                   </svg>
                 </button>
              </div>
            </div>

            <!-- Search Bar -->
            <div class="px-4 py-2 mt-2">
               <div class="relative group">
                  <input 
                    v-model="searchQuery"
                    @focus="isSearching = true"
                    type="text" 
                    placeholder="Search" 
                    class="w-full bg-gray-100 dark:bg-[#262626] rounded-xl py-2.5 pl-10 pr-4 text-sm outline-none focus:ring-1 focus:ring-gray-300 dark:focus:ring-[#363636] transition-all"
                  />
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-gray-600 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                  </svg>
                  <button v-if="searchQuery" @click="searchQuery = ''" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                     <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                     </svg>
                  </button>
               </div>
            </div>

            <!-- Active Friends Row (Carousel) -->
            <div v-if="!searchQuery && !isSearching" class="px-4 py-3 overflow-x-auto no-scrollbar flex items-center gap-4 border-b border-gray-50 dark:border-[#1a1a1a]">
               <div 
                 v-for="user in activeUsers" 
                 :key="user.id" 
                 class="flex flex-col items-center gap-1.5 min-w-[65px] cursor-pointer group"
                 @click="openChatWithUser(user)"
               >
                  <div class="relative">
                     <div class="w-14 h-14 rounded-full p-[2px] bg-gradient-to-tr from-yellow-400 via-red-500 to-purple-500 group-hover:scale-105 transition-transform">
                        <img :src="user.avatar || 'https://i.pravatar.cc/150?u=' + user.id" class="w-full h-full rounded-full border-2 border-white dark:border-[#121212] object-cover" />
                     </div>
                     <div class="absolute bottom-0 right-1 w-3.5 h-3.5 bg-green-500 border-2 border-white dark:border-[#121212] rounded-full"></div>
                  </div>
                  <span class="text-[11px] text-gray-500 dark:text-gray-400 truncate w-14 text-center">{{ user.name.split(' ')[0] }}</span>
               </div>
            </div>

            <!-- List Area -->
            <div class="flex-1 overflow-y-auto custom-scrollbar">
              <!-- Search Results / Suggested Friends -->
              <div v-if="isSearching || searchQuery" class="flex flex-col">
                 <div v-if="!searchQuery" class="px-5 py-2">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Suggested</span>
                 </div>
                 <div v-if="filteredFriends.length === 0" class="p-8 text-center text-gray-500 text-sm">
                    No accounts found.
                 </div>
                 <div 
                   v-for="friend in filteredFriends" 
                   :key="friend.id"
                   class="flex items-center gap-3 px-5 py-3 hover:bg-gray-50 dark:hover:bg-[#1a1a1a] cursor-pointer transition-colors"
                   @click="openChatWithUser(friend)"
                 >
                    <img :src="friend.avatar || 'https://i.pravatar.cc/150?u=' + friend.id" class="w-12 h-12 rounded-full object-cover" />
                    <div class="flex flex-col overflow-hidden">
                       <span class="font-semibold text-sm">{{ friend.name }}</span>
                       <span class="text-xs text-gray-500 truncate">@{{ friend.username || 'user' }}</span>
                    </div>
                 </div>
              </div>

              <!-- Conversations List -->
              <div v-else class="flex flex-col py-2">
                 <div class="px-5 py-2 flex items-center justify-between">
                    <span class="font-bold text-base">Messages</span>
                 </div>
                 
                 <div v-if="chatStore.conversations.length === 0 && !chatStore.loading" class="p-10 text-center text-gray-500">
                    <p class="text-sm">No conversations yet.</p>
                 </div>

                 <div 
                   v-for="conv in chatStore.conversations" 
                   :key="conv.id" 
                   @click="openChat(conv)"
                   class="flex items-center gap-3 px-5 py-3 hover:bg-gray-50 dark:hover:bg-[#1a1a1a] cursor-pointer transition-colors"
                 >
                  <div class="relative">
                    <img :src="getChatAvatar(conv)" class="w-14 h-14 rounded-full object-cover" />
                    <span v-if="conv.type === 'private' && presenceStore.isOnline(getOtherUser(conv).id)" class="absolute bottom-0.5 right-0.5 w-3.5 h-3.5 bg-green-500 border-2 border-white dark:border-[#121212] rounded-full"></span>
                  </div>
                  <div class="flex-1 min-w-0">
                     <div class="flex justify-between items-baseline mb-0.5">
                        <h4 class="text-[15px]" :class="conv.unread_count > 0 ? 'font-bold' : 'font-medium'">{{ getChatName(conv) }}</h4>
                        <span v-if="conv.last_message" class="text-[11px] text-gray-500">{{ chatStore.formatTime(conv.last_message.created_at) }}</span>
                     </div>
                       <div class="flex justify-between items-center">
                          <p class="text-[13px] truncate pr-4" :class="conv.unread_count > 0 ? 'text-gray-900 dark:text-white font-bold' : 'text-gray-500'">
                             {{ conv.last_message ? conv.last_message.content : 'New conversation' }}
                          </p>
                          <span v-if="conv.unread_count > 0" class="w-2.5 h-2.5 bg-[#0095F6] rounded-full"></span>
                       </div>
                    </div>
                 </div>
              </div>
            </div>
          </div>

          <!-- View 2: Conversation Window -->
          <div v-else class="flex flex-col h-full bg-white dark:bg-[#121212]">
            <!-- Header -->
            <div class="px-3 py-2 border-b border-gray-100 dark:border-[#212328] flex items-center justify-between bg-white dark:bg-[#121212] z-10">
              <div class="flex items-center gap-3">
                <button @click="backToChatList" class="p-1 hover:bg-gray-100 dark:hover:bg-[#212328] rounded-full">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                  </svg>
                </button>
                <div class="flex items-center gap-3">
                  <img :src="getChatAvatar(activeChat)" class="w-8 h-8 rounded-full object-cover" />
                  <div class="flex flex-col">
                    <span class="text-[15px] font-bold leading-tight">{{ getChatName(activeChat) }}</span>
                    <span v-if="activeChat.type === 'private'" class="text-[11px]" :class="presenceStore.isOnline(getOtherUser(activeChat).id) ? 'text-green-500' : 'text-gray-500'">
                      {{ presenceStore.isOnline(getOtherUser(activeChat).id) ? 'Active now' : 'Offline' }}
                    </span>
                    <span v-else class="text-[11px] text-gray-500">
                      {{ activeChat.users?.length || 0 }} members
                    </span>
                  </div>
                </div>
              </div>
              <div class="flex items-center gap-1">
                <div v-if="activeChat.type !== 'group'" class="flex items-center gap-1 mr-1">
                  <button @click="callStore.startCall(getOtherUser(activeChat), activeChat.id, 'audio')" class="p-1.5 text-[#0095F6] hover:bg-blue-50 dark:hover:bg-[#262626] rounded-full transition-colors" title="Voice Call">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                    </svg>
                  </button>
                  <button @click="callStore.startCall(getOtherUser(activeChat), activeChat.id, 'video')" class="p-1.5 text-[#0095F6] hover:bg-blue-50 dark:hover:bg-[#262626] rounded-full transition-colors" title="Video Call">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                       <path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                  </button>
                </div>
                <button @click="togglePanel" class="p-1 hover:bg-gray-100 dark:hover:bg-[#212328] rounded-full">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                  </svg>
                </button>
              </div>
            </div>

            <!-- Messages Area -->
            <div class="flex-1 overflow-y-auto p-4 flex flex-col gap-3 custom-scrollbar overflow-x-hidden" ref="messagesContainer">
               
               <!-- Empty State -->
                <div v-if="chatStore.messages.length === 0 && !chatStore.messagesLoading" class="flex flex-col items-center justify-center h-full text-gray-400 mt-10">
                   <img :src="getChatAvatar(activeChat)" class="w-20 h-20 rounded-full mb-3 opacity-50 grayscale object-cover" />
                   <p class="text-sm">Say hello to {{ getChatName(activeChat) }}! 👋</p>
                   <p class="text-xs text-gray-500 mt-1">No messages here yet.</p>
                </div>

               <div 
                  v-else
                  v-for="(msg, index) in chatStore.messages" 
                  :key="msg.uuid" 
                  class="flex items-end gap-2 relative group touch-pan-y"
                  :class="msg.sender_id === authStore.user?.id ? 'justify-end' : 'justify-start'"
                  @mouseenter="hoveredMessageId = index"
                  @mouseleave="hoveredMessageId = null; activeReactionPillId = null"
               >
                  <!-- Swipe Indicator -->
                  <div v-if="msg.sender_id !== authStore.user?.id" class="absolute top-1/2 -translate-y-1/2 text-gray-500 transition-opacity -left-8" :style="{ opacity: currentSwipedMessageId === index && swipeOffset > 0 ? 1 : 0 }">
                     <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M10 9V5l-7 7 7 7v-4.1c5 0 8.5 1.6 11 5.1-1-5-4-10-11-11z"/></svg>
                  </div>
                  <div v-else class="absolute top-1/2 -translate-y-1/2 text-gray-500 transition-opacity -right-8" :style="{ opacity: currentSwipedMessageId === index && swipeOffset < 0 ? 1 : 0 }">
                     <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 scale-x-[-1]" fill="currentColor" viewBox="0 0 24 24"><path d="M10 9V5l-7 7 7 7v-4.1c5 0 8.5 1.6 11 5.1-1-5-4-10-11-11z"/></svg>
                  </div>

                  <!-- Toolbar (Hover) -->
                  <div v-if="hoveredMessageId === index" class="hidden lg:flex items-center gap-1 absolute top-1/2 -translate-y-1/2" :class="msg.sender_id === authStore.user?.id ? '-left-16 flex-row-reverse' : '-right-16'">
                     <button @click.stop="activeReactionPillId = index" class="p-1 hover:bg-gray-100 dark:hover:bg-[#262626] rounded-full text-gray-500">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <div v-if="activeReactionPillId === index" class="absolute bottom-full mb-2 bg-[#212328] rounded-full px-2 py-1 flex gap-1 border border-[#363636] z-50">
                           <button v-for="e in ['❤️', '😂', '😮']" :key="e" @click.stop="reactToMessage(index, e)" class="hover:scale-125 transition text-lg">{{ e }}</button>
                        </div>
                     </button>
                     <button @click.stop="showForwardModal(index)" class="p-1 hover:bg-gray-100 dark:hover:bg-[#262626] rounded-full text-gray-500">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" /></svg>
                     </button>
                  </div>

                  <!-- Avatar -->
                  <img v-if="msg.sender_id !== authStore.user?.id" :src="msg.sender?.avatar || 'https://i.pravatar.cc/150'" class="w-8 h-8 rounded-full flex-shrink-0 mb-1 ring-2 ring-white/10" />

                  <!-- Bubble with enhanced effects -->
                  <div 
                     class="max-w-[75%] flex flex-col transition-all duration-200 ease-out animate-[slideIn_0.3s_ease-out]"
                     :class="[
                        currentSwipedMessageId === index ? 'scale-[0.98]' : '',
                        msg.sender_id === authStore.user?.id ? 'items-end' : 'items-start'
                     ]"
                     :style="{ transform: currentSwipedMessageId === index ? `translateX(${swipeOffset}px)` : 'none' }"
                     @mousedown="startSwipe($event, index, msg.sender_id === authStore.user?.id)"
                     @touchstart="startSwipe($event, index, msg.sender_id === authStore.user?.id)"
                  >
                     <span v-if="activeChat.type === 'group' && msg.sender_id !== authStore.user?.id" class="text-[10px] text-gray-500 font-bold ml-1 mb-0.5">
                        {{ msg.sender?.name }}
                     </span>
                     <div 
                        class="px-4 py-3 text-[15px] leading-relaxed backdrop-blur-sm transition-all duration-300 relative group/bubble w-full"
                        :class="msg.sender_id === authStore.user?.id 
                           ? 'bg-gradient-to-br from-[#667eea] via-[#764ba2] to-[#667eea] text-white rounded-[18px] rounded-br-md shadow-lg shadow-purple-500/30 hover:shadow-purple-500/40' 
                           : 'bg-gray-50/80 dark:bg-[#262626] text-gray-900 dark:text-gray-100 rounded-[18px] rounded-bl-md border border-gray-200/50 dark:border-gray-700/50 shadow-sm hover:shadow-md'"
                     >
                        <div v-if="msg.attachment" class="mb-2 rounded-xl overflow-hidden cursor-pointer shadow-md hover:shadow-lg transition-shadow relative group" style="max-width: 260px; max-height: 320px;" @click.stop="previewImage = msg.attachment">
                           <img v-if="msg.type === 'image'" :src="msg.attachment" style="max-width: 260px; max-height: 320px; width: 100%; height: auto; object-fit: cover;" class="bg-gray-50 dark:bg-black/20 rounded-lg transition-transform duration-300 group-hover:scale-105" />
                           <video v-else-if="msg.type === 'video'" :src="msg.attachment" controls style="max-width: 260px; max-height: 320px;" class="bg-black rounded-lg"></video>
                           <audio v-else-if="msg.type === 'audio'" :src="msg.attachment" controls class="w-full"></audio>
                           
                           <!-- Overlay on hover -->
                           <div class="absolute inset-0 bg-black/0 group-hover:bg-black/5 transition-colors pointer-events-none"></div>
                        </div>
                         <span v-if="msg.content" class="block">{{ msg.content }}</span>
                         
                         <!-- Quick Reactions (appear on hover) -->
                         <div class="absolute -top-8 left-1/2 -translate-x-1/2 opacity-0 group-hover/bubble:opacity-100 transition-all duration-200 pointer-events-none group-hover/bubble:pointer-events-auto">
                            <div class="bg-white/95 dark:bg-[#1e1e1e]/95 backdrop-blur-xl rounded-full px-2 py-1.5 shadow-2xl border border-purple-200/50 dark:border-purple-500/30 flex gap-1">
                               <button v-for="emoji in ['❤️', '👍', '😂', '😮', '😢', '🙏']" :key="emoji" 
                                  @click.stop="reactToMessage(index, emoji)" 
                                  class="text-lg hover:scale-125 transition-transform hover:bg-purple-50 dark:hover:bg-purple-900/20 rounded-full w-8 h-8 flex items-center justify-center">
                                  {{ emoji }}
                               </button>
                            </div>
                         </div>
                         
                         <!-- Reactions Display (if any) -->
                         <div v-if="msg.reactions && msg.reactions.length > 0" class="absolute -bottom-2 right-2 flex gap-0.5">
                            <div v-for="(reaction, rIdx) in msg.reactions.slice(0, 3)" :key="rIdx" 
                               class="bg-white dark:bg-[#1e1e1e] rounded-full px-1.5 py-0.5 text-xs shadow-lg border border-gray-200 dark:border-gray-700 animate-[popIn_0.3s_ease-out]">
                               {{ reaction.emoji }}
                            </div>
                            <div v-if="msg.reactions.length > 3" class="bg-gradient-to-br from-purple-500 to-blue-500 text-white rounded-full px-1.5 py-0.5 text-[10px] font-bold shadow-lg">
                               +{{ msg.reactions.length - 3 }}
                            </div>
                         </div>
                         
                         <!-- Status Indicator (Messenger Style) -->
                         <div v-if="msg.sender_id === authStore.user?.id" class="text-[9px] mt-1.5 flex justify-end gap-1 items-center opacity-80">
                            <!-- Sending/Sent: Hollow Check -->
                            <span v-if="msg.status === 'sending' || msg.status === 'sent'" title="Sent" class="animate-pulse">
                               <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 text-white/80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                 <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                               </svg>
                            </span>
                            <!-- Delivered: Filled Check -->
                            <span v-else-if="msg.status === 'delivered'" title="Delivered">
                               <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 text-white" viewBox="0 0 20 20" fill="currentColor">
                                 <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                               </svg>
                            </span>
                            <!-- Seen: Text -->
                            <span v-else-if="msg.status === 'seen'" class="font-bold text-white/90">Seen</span>
                            <!-- Failed -->
                            <span v-else-if="msg.status === 'failed'" class="text-red-200 font-bold cursor-pointer" title="Retry">Start Retry</span>
                         </div>
                      </div>
                   </div>
               </div>

               <!-- Typing Indicator -->
               <div v-if="chatStore.typingUsers[activeChat.id]?.filter(id => id !== authStore.user?.id).length > 0" class="flex gap-2 ml-9 mt-1">
                  <div class="bg-gray-100 dark:bg-[#262626] rounded-full px-3 py-1.5 flex gap-1 items-center">
                     <div class="w-1 h-1 bg-gray-400 rounded-full animate-bounce"></div>
                     <div class="w-1 h-1 bg-gray-400 rounded-full animate-bounce [animation-delay:0.2s]"></div>
                     <div class="w-1 h-1 bg-gray-400 rounded-full animate-bounce [animation-delay:0.4s]"></div>
                  </div>
               </div>
            </div>

            <!-- Input Area -->
            <div class="p-3 border-t border-gray-100/50 dark:border-[#212328]/50 bg-white/90 dark:bg-[#1a1a1a]/90 backdrop-blur-xl relative z-20">
               <!-- Reply Banner -->
               <div v-if="replyingTo" class="mb-2 p-2 bg-gradient-to-r from-purple-50 to-blue-50 dark:from-purple-900/20 dark:to-blue-900/20 rounded-lg border border-purple-200/50 dark:border-purple-500/30 flex justify-between items-center text-xs">
                  <span class="truncate pr-4 text-purple-700 dark:text-purple-300 font-medium">Replying to message...</span>
                  <button @click="replyingTo = null" class="text-purple-400 hover:text-purple-600 dark:hover:text-purple-200 transition-colors">✕</button>
               </div>

               <div class="flex items-center gap-2 bg-gray-50/80 dark:bg-[#1e1e1e]/80 rounded-full px-4 py-2 border border-gray-200/50 dark:border-[#2a2a2a]/50 shadow-sm backdrop-blur-sm">
                  <button @click="toggleEmoji" class="p-1.5 text-gray-600 dark:text-gray-400 hover:text-purple-600 dark:hover:text-purple-400 hover:bg-purple-50 dark:hover:bg-purple-900/20 rounded-full transition-all flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                  </button>
                  <textarea
                    v-model="newMessage"
                    placeholder="Type a message..." 
                    rows="1"
                    class="flex-1 bg-transparent border-none outline-none text-[15px] resize-none py-1 no-scrollbar placeholder-gray-400"
                    @keydown.enter.prevent="sendMessage"
                    ref="messageInput"
                  ></textarea>
                  <button v-if="newMessage" @click="sendMessage" class="bg-gradient-to-br from-[#667eea] to-[#764ba2] text-white font-semibold text-sm px-4 py-1.5 rounded-full hover:shadow-lg hover:scale-105 transition-all duration-200">Send</button>
                  <div v-else class="flex gap-1 flex-shrink-0">
                     <button @click="startRecording" class="p-1.5 text-gray-600 dark:text-gray-400 hover:text-purple-600 dark:hover:text-purple-400 hover:bg-purple-50 dark:hover:bg-purple-900/20 rounded-full transition-all"><svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" /></svg></button>
                     <button @click="triggerFileInput" class="p-1.5 text-gray-600 dark:text-gray-400 hover:text-purple-600 dark:hover:text-purple-400 hover:bg-purple-50 dark:hover:bg-purple-900/20 rounded-full transition-all"><svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg></button>
                  </div>
               </div>
               <input type="file" ref="fileInput" class="hidden" accept="image/*,video/*" multiple @change="handleFileUpload" />
            </div>
          </div>

          <!-- Shared Overlays -->
          <div v-if="showEmojiPicker" class="absolute bottom-20 left-4 bg-white/95 dark:bg-[#1e1e1e]/95 backdrop-blur-xl shadow-2xl rounded-2xl p-3 grid grid-cols-6 gap-2 border border-purple-200/50 dark:border-purple-500/30 z-[60]">
             <button v-for="emoji in emojis" :key="emoji" @click="addEmoji(emoji)" class="text-2xl hover:bg-gradient-to-br hover:from-purple-50 hover:to-blue-50 dark:hover:from-purple-900/20 dark:hover:to-blue-900/20 p-2 rounded-lg transition-all hover:scale-110">{{ emoji }}</button>
          </div>

          <Transition name="fade">
             <div v-if="isForwarding" class="absolute inset-0 bg-black/50 z-[70] flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#121212] w-full max-w-sm rounded-xl shadow-2xl flex flex-col max-h-[400px]">
                   <div class="p-3 border-b border-gray-100 dark:border-[#212328] flex justify-between items-center">
                      <h3 class="font-bold text-gray-900 dark:text-white">Forward to...</h3>
                      <button @click="closeForwardModal" class="text-gray-500">✕</button>
                   </div>
                   <div class="flex-1 overflow-y-auto p-2">
                      <div v-for="user in chatStore.friends" :key="user.id" class="flex items-center gap-3 p-2 hover:bg-gray-100 dark:hover:bg-[#262626] rounded-lg cursor-pointer" @click="forwardToUser(user)">
                         <img :src="user.avatar || 'https://i.pravatar.cc/150?u=' + user.id" class="w-10 h-10 rounded-full" />
                         <span class="font-medium text-gray-900 dark:text-gray-100">{{ user.name }}</span>
                         <button class="ml-auto bg-[#0095F6] text-white text-xs px-3 py-1.5 rounded-lg font-semibold">Send</button>
                      </div>
                   </div>
                </div>
             </div>
          </Transition>

        </div> <!-- End partitioning wrapper -->
      </div>
    </Transition>

    <!-- 4. Media Preview (Staged) -->
    <Transition name="fade">
      <div v-if="stagedFiles.length > 0" class="absolute inset-0 z-[80] bg-[#121212] flex flex-col">
        <!-- Header -->
        <div class="p-3 flex justify-between items-center text-white bg-black/20">
          <button @click="cancelUpload" class="p-1 hover:bg-white/10 rounded-full">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
          </button>
          <span class="font-semibold text-sm">Send {{ stagedFiles.length }} File{{ stagedFiles.length > 1 ? 's' : '' }}</span>
          <div class="w-8"></div>
        </div>

        <!-- Carousel / Grid -->
        <div class="flex-1 overflow-y-auto p-4 custom-scrollbar">
            <div class="grid grid-cols-2 gap-4">
               <div v-for="(file, index) in stagedFiles" :key="index" class="relative group aspect-square bg-[#1e1e1e] rounded-xl overflow-hidden border border-gray-800">
                  <img v-if="file.type.startsWith('image/')" :src="file.preview" class="w-full h-full object-cover" />
                  <div v-else class="w-full h-full flex flex-col items-center justify-center text-gray-400">
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                      <span class="text-xs px-2 text-center truncate w-full">{{ file.name }}</span>
                  </div>
                  
                  <!-- Remove Button -->
                  <button @click="removeStagedFile(index)" class="absolute top-2 right-2 bg-black/50 text-white p-1 rounded-full hover:bg-red-500 transition-colors opacity-0 group-hover:opacity-100">
                     <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                  </button>
               </div>
               
               <!-- Add More Card -->
               <div @click="triggerFileInput" class="aspect-square flex items-center justify-center border-2 border-dashed border-gray-700 rounded-xl cursor-pointer hover:border-gray-500 text-gray-500 hover:text-gray-300 transition-colors">
                  <div class="flex flex-col items-center gap-2">
                     <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                     <span class="text-xs font-medium">Add More</span>
                  </div>
               </div>
            </div>
        </div>

        <!-- Caption -->
        <div class="p-3 bg-[#1e1e1e] flex items-center gap-2">
           <input 
             v-model="fileCaption" 
             type="text" 
             placeholder="Add a caption..." 
             class="flex-1 bg-[#2c2c2c] text-white rounded-full px-3 py-2 text-sm border-none outline-none focus:ring-1 focus:ring-[#0095F6]"
             @keydown.enter="sendMedia"
           />
           <button @click="sendMedia" class="w-10 h-10 bg-[#0095F6] rounded-full flex items-center justify-center text-white hover:bg-[#1877F2] transition-colors shadow-lg flex-shrink-0" :disabled="isSending">
              <svg v-if="!isSending" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 ml-0.5" viewBox="0 0 20 20" fill="currentColor"><path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z" /></svg>
              <svg v-else class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
           </button>
        </div>
      </div>
    </Transition>

    <!-- 5. Fullscreen Image Lightbox Preview -->
    <Transition name="fade">
      <div v-if="previewImage" class="fixed inset-0 z-[100] bg-black/90 flex items-center justify-center" @click="closePreview">
        <button @click="closePreview" class="absolute top-5 right-5 text-white/80 p-2 text-3xl">✕</button>
        <img :src="previewImage" class="max-w-[95vw] max-h-[95vh] object-contain rounded-md shadow-2xl" @click.stop />
      </div>
    </Transition>

  </div>
</template>

<script setup>
import { ref, computed, nextTick, watch, onMounted, onUnmounted } from 'vue'
import { useRoute } from 'vue-router'
import { useNotificationStore } from '../../stores/notification'
import { useChatStore } from '../../stores/chat'
import { usePresenceStore } from '../../stores/presence'
import { useAuthStore } from '../../stores/auth'
import { useCallStore } from '../../stores/call'

const route = useRoute()
const notificationStore = useNotificationStore()
const chatStore = useChatStore()
const presenceStore = usePresenceStore()
const authStore = useAuthStore()
const callStore = useCallStore()

const isMainChatPage = computed(() => route.name === 'chat')


const newMessage = ref('')
const messageInput = ref(null)
const fileInput = ref(null)
const isRecording = ref(false)
const showEmojiPicker = ref(false)
const messagesContainer = ref(null)
const previewImage = ref(null)
const searchQuery = ref('')
const isSearching = ref(false)
const isSending = ref(false)

// Media Preview State
const stagedFiles = ref([]) // Array of File objects with extra 'preview' prop
const fileCaption = ref('')

// ... (Rest of existing state variables refs)

// Actions State
const hoveredMessageId = ref(null)
const activeReactionPillId = ref(null)
const activeMessageMenuId = ref(null)
const isForwarding = ref(false)
const messageToForward = ref(null)
const replyingTo = ref(null)

// Swipe State
const currentSwipedMessageId = ref(null)
const swipeOffset = ref(0)
const startX = ref(0)
const isDragging = ref(false)
const dragIsOwn = ref(false)

// Media Recorder Refs
const mediaRecorder = ref(null)
const audioChunks = ref([])
let typingTimeout = null

const emojis = ['😊', '😂', '❤️', '👍', '🔥', '🎉', '😢', '😍', '🤔', '👋', '👀', '✨']

const activeChat = computed(() => chatStore.activeConversation)
const activeUsers = computed(() => {
  return chatStore.friends.filter(f => presenceStore.isUserOnline(f.id))
})

const getChatName = (conv) => {
  if (!conv) return ''
  if (conv.type === 'group') return conv.name
  const otherUser = getOtherUser(conv)
  return otherUser ? otherUser.name : 'Unknown User'
}

const getChatAvatar = (conv) => {
  if (!conv) return 'https://i.pravatar.cc/150'
  if (conv.type === 'group') {
    if (!conv.avatar) return 'https://ui-avatars.com/api/?name=' + encodeURIComponent(conv.name) + '&background=random'
    if (conv.avatar.startsWith('http')) return conv.avatar
    return `${import.meta.env.VITE_BACKEND_URL || 'http://127.0.0.1:8000'}/storage/${conv.avatar}`
  }
  const otherUser = getOtherUser(conv)
  return otherUser ? (otherUser.avatar || 'https://i.pravatar.cc/150?u=' + otherUser.id) : 'https://i.pravatar.cc/150'
}

const filteredFriends = computed(() => {
  if (!searchQuery.value.trim()) {
    return isSearching.value ? chatStore.friends : []
  }
  const query = searchQuery.value.toLowerCase()
  return chatStore.friends.filter(f => 
    f.name.toLowerCase().includes(query) || 
    (f.username && f.username.toLowerCase().includes(query))
  )
})

const getOtherUser = (conversation) => {
  if (!conversation || !conversation.users) return {}
  return conversation.users.find(u => u.id !== authStore.user?.id) || {}
}

const togglePanel = () => {
  chatStore.isFloatingOpen = !chatStore.isFloatingOpen
  if (chatStore.isFloatingOpen && chatStore.conversations.length === 0) {
    chatStore.fetchConversations()
  }
}

const openChat = async (conversation) => {
  // Clear messages immediately for a clean transition
  chatStore.messages = []
  chatStore.activeConversation = conversation
  chatStore.subscribeToChat(conversation.id)
  presenceStore.subscribeToConversationPresence(conversation.id)
  
  // Fetch in background, watcher handles the scroll
  await chatStore.fetchMessages(conversation.id)
  isSearching.value = false
  searchQuery.value = ''
}

const openChatWithUser = async (user) => {
  const existingConv = chatStore.findConversationByUserId(user.id)
  if (existingConv) {
    await openChat(existingConv)
  } else {
    chatStore.activeConversation = {
      id: null,
      receiver_id: user.id,
      name: user.name,
      users: [authStore.user, user],
      messages: []
    }
    chatStore.messages = []
    isSearching.value = false
    searchQuery.value = ''
  }
}

const backToChatList = () => {
  if (chatStore.activeConversation?.id) {
    chatStore.unsubscribeFromChat(chatStore.activeConversation.id)
    presenceStore.unsubscribeFromConversationPresence(chatStore.activeConversation.id)
  }
  chatStore.activeConversation = null
}

const scrollToBottom = () => {
   if (messagesContainer.value) {
      messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight
      // Animation frame for extra safety without the 100ms delay
      requestAnimationFrame(() => {
         if (messagesContainer.value) {
            messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight
         }
      })
   }
}

watch(() => chatStore.messages.length, () => {
   nextTick(scrollToBottom)
})

let lastTypingSent = 0
watch(newMessage, (val) => {
  // Height adjustment
  nextTick(() => {
     if (messageInput.value) {
        messageInput.value.style.height = 'auto'
        messageInput.value.style.height = messageInput.value.scrollHeight + 'px'
     }
  })

  // Typing indicator logic - Throttled to prevent network bottleneck
  if (activeChat.value?.id) {
    if (typingTimeout) clearTimeout(typingTimeout)
    
    if (val.trim()) {
      const now = Date.now()
      if (now - lastTypingSent > 2000) {
        chatStore.setTyping(activeChat.value.id, true)
        lastTypingSent = now
      }
      
      typingTimeout = setTimeout(() => {
        chatStore.setTyping(activeChat.value.id, false)
        lastTypingSent = 0
      }, 3000)
    } else {
      chatStore.setTyping(activeChat.value.id, false)
      lastTypingSent = 0
    }
  }
})

const sendMessage = async () => {
  if (!newMessage.value.trim() && !fileInput.value?.files?.length) return
  if (!activeChat.value && !activeChat.value?.receiver_id) return
  
  const content = newMessage.value.trim()
  
  // Construct payload carefully to avoid validation errors (422)
  const payload = {
    content,
    uuid: crypto.randomUUID(),
    type: 'text'
  }
  
  if (activeChat.value.id) {
    payload.conversation_id = activeChat.value.id
  } else {
    payload.receiver_id = activeChat.value.receiver_id
  }
  
  const conversationId = activeChat.value.id
  
  newMessage.value = ''
  showEmojiPicker.value = false
  replyingTo.value = null
  if (messageInput.value) messageInput.value.style.height = 'auto'

  try {
    const message = await chatStore.sendMessage(payload)
    
    // If it was a new conversation, fetch list to update
    if (!conversationId && message.conversation_id) {
       await chatStore.fetchConversations()
       const newConv = chatStore.conversations.find(c => c.id === message.conversation_id)
       if (newConv) {
          chatStore.activeConversation = newConv
          chatStore.subscribeToChat(newConv.id)
       }
    }
    
    nextTick(scrollToBottom)
  } catch (err) {
    console.error('Failed to send message:', err)
  }
}

const toggleEmoji = () => {
   showEmojiPicker.value = !showEmojiPicker.value
}

const addEmoji = (emoji) => {
   newMessage.value += emoji
   if (messageInput.value) messageInput.value.focus()
}

const triggerFileInput = () => {
   fileInput.value.click()
}

const handleFileUpload = (event) => {
   const files = Array.from(event.target.files || [])
   if (!files.length || !activeChat.value) return
   
   files.forEach(file => {
       // Create local preview URL
       file.preview = URL.createObjectURL(file)
       stagedFiles.value.push(file)
   })
   
   // Reset input so same files can be selected again if needed
   event.target.value = ''
}

const removeStagedFile = (index) => {
    const file = stagedFiles.value[index]
    if (file && file.preview) {
        URL.revokeObjectURL(file.preview)
    }
    stagedFiles.value.splice(index, 1)
}

const cancelUpload = () => {
  stagedFiles.value.forEach(file => {
     if (file.preview) URL.revokeObjectURL(file.preview)
  })
  stagedFiles.value = []
  fileCaption.value = ''
}

const sendMedia = async () => {
   if (stagedFiles.value.length === 0) return 
   // Check if activeChat is valid
   if (!activeChat.value || (!activeChat.value.id && !activeChat.value.receiver_id)) return

   isSending.value = true

   const formData = new FormData()
   if (activeChat.value.id) {
       formData.append('conversation_id', activeChat.value.id)
   } else if (activeChat.value.receiver_id) {
       formData.append('receiver_id', activeChat.value.receiver_id)
   }
   
   // Append all files
   stagedFiles.value.forEach((file, index) => {
       formData.append('files[]', file)
   })
   
   formData.append('content', fileCaption.value)
   formData.append('uuid', crypto.randomUUID())
   formData.append('type', 'file') // Backend will auto-detect specific types
   
   // Store for cleanup
   const tempFiles = [...stagedFiles.value]
   
   stagedFiles.value = []
   fileCaption.value = ''

   try {
     await chatStore.sendMessage(formData)
     nextTick(scrollToBottom)
     
     // Cleanup previews
     tempFiles.forEach(file => {
         if (file.preview) URL.revokeObjectURL(file.preview)
     })
   } catch (err) {
     console.error('Upload failed:', err)
     // Keep files if failed? optional. For now cleanup to restart.
     notificationStore.notify('Failed to send media.', 'error')
   } finally {
       isSending.value = false
   }
}

const startRecording = async () => {
  try {
    const stream = await navigator.mediaDevices.getUserMedia({ audio: true })
    mediaRecorder.value = new MediaRecorder(stream)
    audioChunks.value = []
    mediaRecorder.value.ondataavailable = (e) => audioChunks.value.push(e.data)
    mediaRecorder.value.start()
    isRecording.value = true
  } catch (err) {
    notificationStore.notify('Please allow microphone access.', 'error')
  }
}

const cancelRecording = () => {
  if (mediaRecorder.value && isRecording.value) {
    mediaRecorder.value.stop()
    isRecording.value = false
    audioChunks.value = []
  }
}

const stopAndSendRecording = () => {
  if (mediaRecorder.value && isRecording.value) {
    mediaRecorder.value.onstop = async () => {
      const audioBlob = new Blob(audioChunks.value, { type: 'audio/webm' })
      const formData = new FormData()
      formData.append('conversation_id', activeChat.value.id)
      formData.append('attachment', audioBlob, 'voice_note.webm')
      formData.append('type', 'file')
      formData.append('uuid', crypto.randomUUID())
      await chatStore.sendMessage(formData)
      nextTick(scrollToBottom)
    }
    mediaRecorder.value.stop()
    isRecording.value = false
  }
}

const playAudio = (msg) => {
   if (!msg.attachment) return
   const audio = new Audio(msg.attachment)
   msg.isPlaying = true
   audio.play()
   audio.onended = () => msg.isPlaying = false
}

const openMessageMenu = (index) => {
   activeMessageMenuId.value = index
}

const reactToMessage = (index, emoji) => {
   notificationStore.notify('Message reactions coming soon!', 'info')
}

const unsendMessage = (index) => {
   // delete logic
}

const showForwardModal = (index) => {
   messageToForward.value = chatStore.messages[index]
   isForwarding.value = true
}

const closeForwardModal = () => {
   isForwarding.value = false
   messageToForward.value = null
}

const forwardToUser = (user) => {
   if (!messageToForward.value) return
   closeForwardModal()
}

const closePreview = () => {
  previewImage.value = null
}

// Swipe logic
const startSwipe = (e, index, isOwn) => {
   const clientX = e.touches ? e.touches[0].clientX : e.clientX
   startX.value = clientX
   currentSwipedMessageId.value = index
   isDragging.value = true
   dragIsOwn.value = isOwn
   
   if (!e.touches) {
      window.addEventListener('mousemove', onMouseMove)
      window.addEventListener('mouseup', onMouseUp)
   } else {
      window.addEventListener('touchmove', onTouchMove)
      window.addEventListener('touchend', onTouchEnd)
   }
}

const onMouseMove = (e) => handleMove(e.clientX)
const onTouchMove = (e) => handleMove(e.touches[0].clientX)

const handleMove = (clientX) => {
   if (!isDragging.value) return
   const diff = clientX - startX.value
   if (!dragIsOwn.value) {
      if (diff > 0 && diff < 100) swipeOffset.value = diff
   } else {
      if (diff < 0 && diff > -100) swipeOffset.value = diff
   }
}

const onMouseUp = () => endSwipe()
const onTouchEnd = () => endSwipe()

const endSwipe = () => {
   isDragging.value = false
   if (Math.abs(swipeOffset.value) > 50) {
      replyingTo.value = chatStore.messages[currentSwipedMessageId.value]
      if (messageInput.value) messageInput.value.focus()
   }
   swipeOffset.value = 0
   currentSwipedMessageId.value = null
   window.removeEventListener('mousemove', onMouseMove)
   window.removeEventListener('mouseup', onMouseUp)
   window.removeEventListener('touchmove', onTouchMove)
   window.removeEventListener('touchend', onTouchEnd)
}

onMounted(() => {
  if (authStore.isAuthenticated) {
    chatStore.init()
  }
})

onUnmounted(() => {
  if (chatStore.activeConversation?.id) {
    chatStore.unsubscribeFromChat(chatStore.activeConversation.id)
    presenceStore.unsubscribeFromConversationPresence(chatStore.activeConversation.id)
  }
})
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
.slide-up-enter-active, .slide-up-leave-active { transition: all 0.3s cubic-bezier(0.19, 1, 0.22, 1); }
.slide-up-enter-from, .slide-up-leave-to { opacity: 0; transform: translateY(20px) scale(0.95); }
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #555; border-radius: 4px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

@keyframes slideIn {
   0% { 
      opacity: 0; 
      transform: translateY(10px) scale(0.95);
   }
   100% { 
      opacity: 1; 
      transform: translateY(0) scale(1);
   }
}

@keyframes popIn {
   0% { 
      transform: scale(0);
      opacity: 0;
   }
   50% { 
      transform: scale(1.15);
   }
   100% { 
      transform: scale(1);
      opacity: 1;
   }
}

@keyframes pop {
   0% { transform: scale(0); }
   80% { transform: scale(1.1); }
   100% { transform: scale(1); }
}
.animate-pop { animation: pop 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards; }
</style>
