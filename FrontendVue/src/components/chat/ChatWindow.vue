<template>
  <div class="flex-1 w-full flex flex-col h-full bg-white dark:bg-[#121212] relative">
    <!-- Header (Premium Glass) -->
    <div class="px-4 md:px-6 py-3 md:py-4 border-b border-gray-100 dark:border-[#262626] flex items-center justify-between bg-white/80 dark:bg-[#121212]/90 backdrop-blur-md sticky top-0 z-10 transition-colors">
      <div class="flex items-center gap-2 md:gap-4">
        <!-- Back Button for Mobile -->
        <button @click="closeConversation" class="md:hidden p-2 -ml-2 hover:bg-gray-100 dark:hover:bg-[#262626] rounded-full transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-700 dark:text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
          </svg>
        </button>

        <div class="relative cursor-pointer group flex-shrink-0">
          <img :src="getChatAvatar(activeChat)" class="w-9 h-9 md:w-11 md:h-11 rounded-full object-cover ring-2 ring-transparent group-hover:ring-[#3797F0] transition-all" />
          <span v-if="activeChat.type === 'private' && presenceStore.isUserOnline(getOtherUser(activeChat).id)" class="absolute bottom-0 right-0 w-3 h-3 md:w-3.5 md:h-3.5 bg-green-500 border-2 border-white dark:border-[#121212] rounded-full"></span>
        </div>
        <div class="flex flex-col min-w-0">
          <span class="font-bold text-base md:text-[17px] text-gray-900 dark:text-gray-100 truncate">{{ getChatName(activeChat) }}</span>
          <span class="text-[10px] md:text-xs text-gray-500 font-medium truncate">
            {{ activeChat.type === 'group' ? `${activeChat.users?.length || 0} members` : (presenceStore.isUserOnline(getOtherUser(activeChat).id) ? 'Active now' : 'Offline') }}
          </span>
        </div>
      </div>
      
      <!-- Call Actions (Always Visible for Private and Group) -->
      <div class="flex items-center gap-3 md:gap-6 text-[#0095F6]">
        <button @click="startChatCall('audio')" class="hover:bg-blue-50 dark:hover:bg-[#262626] p-2 md:p-2.5 rounded-full transition-colors" title="Voice Call">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 md:h-6 md:w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
          </svg>
        </button>
        <button @click="startChatCall('video')" class="hover:bg-blue-50 dark:hover:bg-[#262626] p-2 md:p-2.5 rounded-full transition-colors" title="Video Call">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 md:h-6 md:w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
             <path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
          </svg>
        </button>
        <button @click="activeChat.type === 'group' ? (showGroupInfo = true) : (showUserInfo = true)" class="text-gray-900 dark:text-white hover:bg-gray-100 dark:hover:bg-[#262626] p-2 md:p-2.5 rounded-full transition-colors" title="More Info">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 md:h-6 md:w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
        </button>
      </div>
    </div>

    <!-- Messages Area -->
    <div class="flex-1 overflow-y-auto overflow-x-hidden pt-12 pb-4 px-4 flex flex-col gap-1 custom-scrollbar" ref="messagesContainer">
      
      <!-- Empty State -->
      <div v-if="chatStore.messages.length === 0 && !chatStore.messagesLoading" class="flex flex-col items-center justify-center h-full text-gray-400 opacity-60">
        <img :src="getOtherUser(activeChat).avatar || 'https://i.pravatar.cc/150'" class="w-24 h-24 rounded-full mb-4 grayscale opacity-50" />
        <p class="text-lg">No messages yet.</p>
        <p class="text-sm">Send a message to start the conversation.</p>
      </div>

      <div 
        v-for="(msg, index) in chatStore.messages" 
        :key="msg.uuid"
        class="flex mb-3 group/msg gap-2"
        :class="msg.sender_id === authStore.user?.id ? 'flex-row-reverse' : 'flex-row'"
      >
        <!-- Avatar for others -->
        <img 
          v-if="msg.sender_id !== authStore.user?.id" 
          :src="msg.sender?.avatar || 'https://i.pravatar.cc/150'" 
          class="w-9 h-9 rounded-full object-cover self-end mb-1 ring-2 ring-transparent group-hover/msg:ring-gray-200 dark:group-hover/msg:ring-gray-700 transition-all" 
        />

        <div class="flex flex-col max-w-[70%]" :class="msg.sender_id === authStore.user?.id ? 'items-end' : 'items-start'">
          <!-- Sender Name for Groups -->
          <span v-if="activeChat.type === 'group' && msg.sender_id !== authStore.user?.id" class="text-[11px] text-gray-500 font-bold ml-1 mb-1">
            {{ msg.sender?.name }}
          </span>

          <div 
            class="px-4 py-3 text-[15px] leading-relaxed shadow-md relative group/bubble transition-all duration-300 animate-[slideIn_0.3s_ease-out] w-full"
            :class="[
              msg.sender_id === authStore.user?.id 
                ? 'bg-gradient-to-br from-[#667eea] via-[#764ba2] to-[#667eea] text-white rounded-[18px] rounded-br-md shadow-lg shadow-purple-500/30 hover:shadow-purple-500/40' 
                : 'bg-gray-50/80 dark:bg-[#262626] text-gray-900 dark:text-gray-100 rounded-[18px] rounded-bl-md border border-gray-200/50 dark:border-gray-700/50 shadow-sm hover:shadow-md'
            ]"
          >
            <!-- Attachments with Size Constraints -->
            <div v-if="msg.attachment" class="mb-2 rounded-xl overflow-hidden cursor-pointer shadow-md hover:shadow-lg transition-shadow relative group" style="max-width: 260px; max-height: 320px;">
              
              <!-- Image with optimistic/loading overlay -->
              <div v-if="msg.type === 'image'" class="relative">
                 <img :src="msg.attachment" style="max-width: 260px; max-height: 320px; width: 100%; height: auto; object-fit: cover;" class="bg-gray-50 dark:bg-black/20 rounded-lg transition-transform duration-300 group-hover:scale-105" @click.stop="openMediaPreview(msg.attachment, 'image')" />
                 
                 <!-- Sending Overlay -->
                 <div v-if="msg.status === 'sending'" class="absolute inset-0 bg-black/40 backdrop-blur-[2px] flex items-center justify-center z-10 transition-opacity duration-300">
                    <div class="bg-white/20 backdrop-blur-md rounded-full p-3 shadow-2xl animate-pulse">
                       <svg class="animate-spin h-6 w-6 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                         <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                         <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                       </svg>
                    </div>
                 </div>
              </div>

              <video v-else-if="msg.type === 'video'" :src="msg.attachment" controls style="max-width: 260px; max-height: 320px;" class="bg-black rounded-lg" @click.stop="openMediaPreview(msg.attachment, 'video')"></video>
              
              <div v-else class="flex items-center gap-3 bg-black/10 dark:bg-white/10 p-3 rounded-lg">
                  <div class="bg-white/20 p-2 rounded-full">
                     <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 3-2 3-2zm0 0v-4.996m9 4.996c0 1.105-1.343 2-3 2s-3-.895-3-2 3-2 3-2zm0 0V11" /></svg>
                  </div>
                  <div class="flex flex-col">
                    <span class="text-sm font-semibold">Voice Message</span>
                    <audio :src="msg.attachment" controls class="h-8 w-40"></audio>
                  </div>
              </div>
              
              <!-- Overlay on hover -->
              <div class="absolute inset-0 bg-black/0 group-hover:bg-black/5 transition-colors pointer-events-none"></div>
            </div>
            
            <span v-if="msg.content" class="block leading-relaxed">{{ msg.content }}</span>
            
            <!-- Quick Reactions (appear on hover) -->
            <div 
               class="absolute -top-9 opacity-0 group-hover/bubble:opacity-100 transition-all duration-200 pointer-events-none group-hover/bubble:pointer-events-auto z-10"
               :class="msg.sender_id === authStore.user?.id ? 'right-0' : 'left-0'"
            >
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
            
            <!-- Message Status/Time -->
            <div v-if="msg.sender_id === authStore.user?.id" class="text-[10px] mt-1.5 flex justify-end gap-1 items-center">
               
               <!-- Sending (Spinner) -->
               <span v-if="msg.status === 'sending'" class="animate-spin text-white/70">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
               </span>

               <!-- Sent (Premium Gradient Check) -->
               <span v-else-if="msg.status === 'sent'" class="bg-gradient-to-br from-white/20 to-white/5 rounded-full p-0.5 backdrop-blur-sm border border-white/20 shadow-sm">
                 <svg xmlns="http://www.w3.org/2000/svg" class="h-2.5 w-2.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
               </span>

               <!-- Delivered (Solid Premium) -->
               <span v-else-if="msg.status === 'delivered'" class="bg-white text-purple-600 rounded-full p-0.5 shadow-sm">
                 <svg xmlns="http://www.w3.org/2000/svg" class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
               </span>

               <!-- Seen (Avatar) -->
               <span v-else-if="msg.status === 'seen'" class="font-bold flex items-center gap-1 text-white/90">
                  <img :src="getOtherUser(activeChat).avatar || 'https://i.pravatar.cc/150'" class="w-3.5 h-3.5 rounded-full border border-white shadow-sm" />
               </span>

               <!-- Failed -->
               <span v-else-if="msg.status === 'failed'" class="text-red-200 cursor-pointer font-bold hover:underline">Retry</span>
            </div>
          </div>
        </div>
      </div>
      
      <!-- Typing Indicator -->
      <div v-if="chatStore.typingUsers[activeChat.id]?.filter(id => id !== authStore.user?.id).length > 0" class="flex items-center gap-2 mt-2 ml-2">
        <img :src="getOtherUser(activeChat).avatar || 'https://i.pravatar.cc/150'" class="w-8 h-8 rounded-full" />
        <div class="flex gap-1 py-2 px-4 bg-gray-100 dark:bg-[#262626] rounded-2xl">
          <div class="w-1.5 h-1.5 bg-gray-400 rounded-full animate-bounce"></div>
          <div class="w-1.5 h-1.5 bg-gray-400 rounded-full animate-bounce [animation-delay:0.2s]"></div>
          <div class="w-1.5 h-1.5 bg-gray-400 rounded-full animate-bounce [animation-delay:0.4s]"></div>
        </div>
      </div>
    </div>

    <!-- Floating Studio Deck (Premium Staging Area) -->
    <Transition name="slideUp">
    <div v-if="stagedFiles.length > 0" class="absolute bottom-[90px] left-4 right-4 z-20 bg-white/90 dark:bg-[#121212]/90 backdrop-blur-xl rounded-2xl shadow-2xl border border-white/20 dark:border-white/10 overflow-hidden flex flex-col animate-[slideUp_0.3s_ease-out]">
       
       <!-- Header -->
       <div class="px-4 py-3 border-b border-gray-100 dark:border-[#333] flex justify-between items-center bg-gray-50/50 dark:bg-[#1e1e1e]/50">
          <span class="text-sm font-bold bg-gradient-to-r from-purple-500 to-blue-500 bg-clip-text text-transparent">
             Studio ({{ stagedFiles.length }})
          </span>
          <button @click="cancelUpload" class="text-gray-400 hover:text-red-500 transition-colors" :disabled="isSending">
             <span v-if="!isSending">Clear</span>
          </button>
       </div>

       <!-- Scrollable Strip -->
       <div class="p-4 overflow-x-auto pb-4 custom-scrollbar flex items-center gap-4">
          <TransitionGroup name="list">
            <div v-for="(file, index) in stagedFiles" :key="file.name + index" class="relative group flex-shrink-0 w-32 h-32 rounded-xl overflow-hidden shadow-lg border border-gray-200 dark:border-[#333] bg-gray-100 dark:bg-[#262626]">
               <img v-if="file.type.startsWith('image/')" :src="file.preview" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110" />
               <video v-else-if="file.type.startsWith('video/')" :src="file.preview" class="w-full h-full object-cover bg-black"></video>
               <div v-else class="w-full h-full flex items-center justify-center">
                  <span class="text-xs text-center p-1 break-words">{{ file.name }}</span>
               </div>
               
               <!-- Remove Button -->
               <button v-if="!isSending" @click="removeStagedFile(index)" class="absolute top-2 right-2 bg-black/50 hover:bg-red-500 text-white p-1 rounded-full backdrop-blur-sm transition-all opacity-0 group-hover:opacity-100 transform translate-y-[-10px] group-hover:translate-y-0">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
               </button>

               <!-- Loading Overlay -->
               <div v-if="isSending" class="absolute inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-10">
                  <div class="w-8 h-8 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>
               </div>
            </div>
          </TransitionGroup>
          
          <!-- Add More Button -->
          <button v-if="!isSending" @click="triggerFileInput" class="flex-shrink-0 w-32 h-32 rounded-xl border-2 border-dashed border-gray-300 dark:border-[#333] flex flex-col items-center justify-center text-gray-400 hover:text-purple-500 hover:border-purple-500 hover:bg-purple-50 dark:hover:bg-purple-900/10 transition-all group">
             <div class="w-10 h-10 rounded-full bg-gray-100 dark:bg-[#262626] group-hover:bg-purple-100 dark:group-hover:bg-purple-500/20 flex items-center justify-center transition-colors mb-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
             </div>
             <span class="text-xs font-bold">Add Media</span>
          </button>
       </div>
       
       <!-- Caption for media -->
       <div class="px-4 pb-4">
          <input 
             v-model="fileCaption" 
             type="text" 
             placeholder="Add a caption..." 
             class="w-full bg-gray-50 dark:bg-[#0a0a0a] rounded-xl px-4 py-3 text-sm border-none outline-none focus:ring-2 focus:ring-purple-500/50 transition-all placeholder-gray-400"
             @keydown.enter="sendMedia"
             :disabled="isSending"
          />
       </div>
    </div>
    </Transition>

    <!-- Input Area (Refined) -->
    <div class="p-4 border-t border-gray-100 dark:border-[#262626] bg-white dark:bg-[#121212]">
       <div v-if="!isChatLocked || isAdmin" class="flex items-center gap-3 bg-gray-50 dark:bg-[#1e1e1e] rounded-[24px] px-3 py-2 border border-transparent focus-within:border-gray-200 dark:focus-within:border-[#333] transition-colors relative">
          
          <button class="p-2 text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white transition-colors rounded-full hover:bg-gray-200 dark:hover:bg-[#333]">
             <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
          </button>

          <textarea
             v-model="newMessage"
             placeholder="Message..." 
             rows="1"
             class="flex-1 bg-transparent border-none outline-none text-[15px] resize-none py-2 no-scrollbar text-gray-900 dark:text-gray-100 max-h-32"
             @keydown.enter.prevent="send"
             ref="messageInput"
          ></textarea>

          <!-- Action Buttons -->
          <div v-if="!newMessage.trim() && stagedFiles.length === 0" class="flex gap-1">
             <!-- Media Upload -->
             <button @click="triggerFileInput" class="p-2 text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white transition-colors rounded-full hover:bg-gray-200 dark:hover:bg-[#333]">
               <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
             </button>
             
             <!-- Audio Record -->
             <button @click="toggleRecording" class="p-2 text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white transition-colors rounded-full hover:bg-gray-200 dark:hover:bg-[#333]" :class="{'text-red-500 bg-red-100': isRecording}">
               <svg v-if="!isRecording" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" /></svg>
               <span v-else class="animate-pulse font-bold text-xs">REC</span>
             </button>
          </div>
          <button v-else @click="stagedFiles.length > 0 ? sendMedia() : send()" class="text-[#0095F6] font-semibold hover:text-[#1877F2] transition-colors text-sm px-2" :disabled="isSending">
            <span v-if="!isSending">Send</span>
            <div v-else class="w-4 h-4 border-2 border-current border-t-transparent rounded-full animate-spin"></div>
          </button>
          
          <input type="file" ref="fileInput" class="hidden" accept="image/*,audio/*,video/*" multiple @change="handleFileUpload" />
       </div>
       
       <!-- Locked State -->
       <div v-else class="bg-gray-100 dark:bg-[#1e1e1e] rounded-[24px] px-6 py-4 flex flex-col items-center justify-center text-center opacity-80">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-400 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
          <span class="text-sm font-semibold text-gray-500 dark:text-gray-400">Only Admins can send messages</span>
       </div>
    </div>

    <!-- Fullscreen Media Preview Modal -->
    <Transition name="fade">
      <div v-if="previewMedia" class="fixed inset-0 z-[100] bg-black/95 flex items-center justify-center" @click="closeMediaPreview">
        <button @click="closeMediaPreview" class="absolute top-5 right-5 text-white/80 hover:text-white p-2 text-3xl hover:scale-110 transition-transform z-10">✕</button>
        
        <div class="w-full h-full flex items-center justify-center p-8" @click.stop>
          <img v-if="previewMediaType === 'image'" :src="previewMedia" class="max-w-[95vw] max-h-[95vh] object-contain rounded-lg shadow-2xl" @click.stop />
          <video v-else-if="previewMediaType === 'video'" :src="previewMedia" controls class="max-w-[95vw] max-h-[95vh] rounded-lg shadow-2xl" @click.stop></video>
        </div>
      </div>
    </Transition>
    
    <GroupInfoModal :isOpen="showGroupInfo" :conversation="activeChat" @close="showGroupInfo = false" />
    <UserInfoModal :isOpen="showUserInfo" :conversation="activeChat" @close="showUserInfo = false" />
  </div>
</template>

<script setup>
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue'
import { useChatStore } from '../../stores/chat'
import { useAuthStore } from '../../stores/auth'
import { usePresenceStore } from '../../stores/presence'
import { useCallStore } from '../../stores/call'
import GroupInfoModal from './GroupInfoModal.vue'
import UserInfoModal from './UserInfoModal.vue'

const chatStore = useChatStore()
const authStore = useAuthStore()
const presenceStore = usePresenceStore()
const callStore = useCallStore()

const newMessage = ref('')
const messageInput = ref(null)
const messagesContainer = ref(null)
const fileInput = ref(null)
const isRecording = ref(false)
const isSending = ref(false)
const showGroupInfo = ref(false)
const showUserInfo = ref(false)
let typingTimeout = null

// Media Preview State
const stagedFiles = ref([]) // Array of File objects with extra 'preview' prop
const fileCaption = ref('')

// Fullscreen Media Viewer
const previewMedia = ref(null)
const previewMediaType = ref(null)

const activeChat = computed(() => chatStore.activeConversation || {})

const isAdmin = computed(() => {
    if (!activeChat.value || activeChat.value.type !== 'group') return true // Always admin in private
    const membership = activeChat.value.users?.find(u => u.id === authStore.user.id)
    return membership?.pivot?.is_admin || false
})

const isChatLocked = computed(() => {
    return activeChat.value.type === 'group' && Boolean(activeChat.value.is_locked)
})

const getOtherUser = (chat) => {
  if (!chat || !chat.users || chat.type === 'group') return {}
  return chat.users.find(u => u.id !== authStore.user?.id) || {}
}

const getChatName = (chat) => {
  if (!chat) return ''
  if (chat.type === 'group') return chat.name
  if (!chat.users) return 'Unknown User'
  const other = chat.users.find(u => u.id !== authStore.user?.id)
  return other?.name || 'Unknown User'
}

const getChatAvatar = (chat) => {
  if (!chat || !chat.users) {
     if (chat?.type === 'group') {
        if (chat.avatar) {
           return chat.avatar.startsWith('http') ? chat.avatar : `${import.meta.env.VITE_BACKEND_URL || 'http://127.0.0.1:8000'}/storage/${chat.avatar}`
        }
        return 'https://ui-avatars.com/api/?name=' + encodeURIComponent(chat.name) + '&background=random'
     }
     return 'https://i.pravatar.cc/150'
  }
  
  if (chat.type === 'group') {
     if (chat.avatar) {
        return chat.avatar.startsWith('http') ? chat.avatar : `${import.meta.env.VITE_BACKEND_URL || 'http://127.0.0.1:8000'}/storage/${chat.avatar}`
     }
     return 'https://ui-avatars.com/api/?name=' + encodeURIComponent(chat.name || 'Group') + '&background=random'
  }
  
  const other = chat.users.find(u => u.id !== authStore.user?.id)
  return other?.avatar || 'https://i.pravatar.cc/150'
}

const closeConversation = () => {
  chatStore.activeConversation = null
}

const startChatCall = (type) => {
  if (activeChat.value.type === 'group') {
    callStore.startCall(null, activeChat.value.id, type)
  } else {
    callStore.startCall(getOtherUser(activeChat.value), activeChat.value.id, type)
  }
}

// Media Handling
const triggerFileInput = () => {
  fileInput.value.click()
}

const handleFileUpload = (event) => {
  const files = Array.from(event.target.files)
  if (!files.length) return
  
  files.forEach(file => {
     // Create object URL for preview
     file.preview = URL.createObjectURL(file)
     stagedFiles.value.push(file)
  })
  
  // Reset input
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

const reactToMessage = (messageIndex, emoji) => {
  const msg = chatStore.messages[messageIndex]
  if (!msg) return
  
  // Initialize reactions array if it doesn't exist
  if (!msg.reactions) {
    msg.reactions = []
  }
  
  // Add reaction (in a real app, you'd send this to the backend)
  msg.reactions.push({
    user_id: authStore.user?.id,
    emoji: emoji
  })
}

const openMediaPreview = (url, type) => {
  previewMedia.value = url
  previewMediaType.value = type
}

const closeMediaPreview = () => {
  previewMedia.value = null
  previewMediaType.value = null
}

const sendMedia = async () => {
  if (stagedFiles.value.length === 0) return

  const formData = new FormData()
  if (activeChat.value.id) {
    formData.append('conversation_id', activeChat.value.id)
  } else if (activeChat.value.receiver_id) {
    formData.append('receiver_id', activeChat.value.receiver_id)
  }
  
  // Handle multiple files
  stagedFiles.value.forEach((file, index) => {
     formData.append('files[]', file)
  })

  // Basic type detection from first file for legacy support if needed
  const mainType = stagedFiles.value[0].type.startsWith('image') ? 'image' : 'file'
  formData.append('type', mainType)
  
  if (fileCaption.value) {
     formData.append('content', fileCaption.value) 
  }
  
  formData.append('uuid', crypto.randomUUID())

  // Clear preview immediately for UI responsiveness
  const currentStaged = [...stagedFiles.value]
  stagedFiles.value = []
  fileCaption.value = ''

  try {
    await chatStore.sendMessage(formData)
    nextTick(scrollToBottom)
    
    // Cleanup URLs
    currentStaged.forEach(file => {
       if (file.preview) URL.revokeObjectURL(file.preview)
    })
  } catch (err) {
    console.error('Failed to upload files:', err)
    // Restore on failure (optional, but good UX)
    alert("Failed to send files")
  }
}

const toggleRecording = () => {
    isRecording.value = !isRecording.value
    // Placeholder for actual recording logic (requires MediaRecorder implementation)
    if(isRecording.value) {
        setTimeout(() => {
            isRecording.value = false;
            alert("Audio recording simulated. (Implement MediaRecorder for real audio)");
        }, 2000);
    }
}

// Subscription Watcher
watch(activeChat, (newChat, oldChat) => {
  if (oldChat?.id) {
    chatStore.unsubscribeFromChat(oldChat.id)
  }
  if (newChat?.id) {
    chatStore.subscribeToChat(newChat.id)
  }
}, { immediate: true })

const send = async () => {
  if (!newMessage.value.trim() || !activeChat.value) return
  
  const content = newMessage.value.trim()
  newMessage.value = ''
  
  if (messageInput.value) messageInput.value.style.height = 'auto'

  try {
    await chatStore.sendMessage({
      conversation_id: activeChat.value.id,
      content,
      uuid: crypto.randomUUID(),
      type: 'text'
    })
    nextTick(scrollToBottom)
  } catch (err) {
    console.error('Failed to send message:', err)
  }
}

const scrollToBottom = () => {
  if (messagesContainer.value) {
    messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight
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
        messageInput.value.style.height = Math.min(messageInput.value.scrollHeight, 120) + 'px'
     }
  })

  // Typing indicator logic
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

onMounted(() => {
  scrollToBottom()
})

onUnmounted(() => {
  if (activeChat.value?.id) {
    chatStore.unsubscribeFromChat(activeChat.value.id)
  }
})
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(0,0,0,0.1);
  border-radius: 10px;
}
.dark .custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(255,255,255,0.1);
}
.no-scrollbar::-webkit-scrollbar {
  display: none;
}

/* Animations */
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

@keyframes slideUp {
   0% {
      opacity: 0;
      transform: translateY(20px);
   }
   100% {
      opacity: 1;
      transform: translateY(0);
   }
}

/* List Transitions for Studio Deck */
.list-enter-active,
.list-leave-active {
  transition: all 0.4s ease;
}
.list-enter-from,
.list-leave-to {
  opacity: 0;
  transform: translateY(20px);
}

/* Fade Transition */
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
