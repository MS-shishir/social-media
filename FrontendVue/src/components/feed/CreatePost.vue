<template>
  <div class="bg-white dark:bg-dark-secondary rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800/50 p-3 sm:p-4 transition-all hover:shadow-md">
    <div class="flex items-center gap-3 sm:gap-4">
      <!-- User Avatar with Status -->
      <div class="relative group shrink-0">
        <div class="absolute -inset-0.5 bg-gradient-to-tr from-primary to-blue-400 rounded-full opacity-20 group-hover:opacity-40 transition-opacity blur-[2px]"></div>
        <img :src="getAvatarUrl(user.avatar)" alt="User" class="relative w-11 h-11 rounded-full object-cover border-2 border-white dark:border-gray-800 shadow-sm transition-transform group-hover:scale-105" />
        <div class="absolute bottom-0 right-0 w-3 h-3 bg-green-500 border-2 border-white dark:border-gray-800 rounded-full shadow-sm"></div>
      </div>
      
      <!-- Interactive Input Bar -->
      <div 
        @click="openModal" 
        class="flex-1 bg-gray-50/80 dark:bg-[#1a1c21]/80 hover:bg-gray-100 dark:hover:bg-[#25282f] rounded-full px-4 sm:px-6 py-2 sm:py-2.5 transition-all cursor-pointer group flex items-center justify-between border border-gray-100 dark:border-gray-800 focus-within:ring-2 focus-within:ring-primary/20 shadow-inner min-w-0"
      >
        <span class="text-gray-500 dark:text-gray-400 font-medium select-none truncate text-sm sm:text-base mr-2 flex-1 min-w-0">What's on your mind, {{ user.name.split(' ')[0] }}?</span>
        <div class="flex gap-2 sm:gap-3 opacity-60 sm:opacity-40 group-hover:opacity-100 transition-all duration-300 shrink-0">
           <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-400 group-hover:text-green-500 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
           </svg>
           <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-400 group-hover:text-primary transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
           </svg>
        </div>
      </div>
    </div>

    <!-- Create Post Modal -->
    <Teleport to="body">
       <Transition name="fade">
        <div v-if="isModalOpen" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/60 backdrop-blur-[6px] p-4" @click.self="closeModal">
          <div class="bg-white dark:bg-[#1C1C1E] rounded-[24px] shadow-[0_20px_60px_-15px_rgba(0,0,0,0.3)] w-full max-w-[550px] overflow-hidden flex flex-col animate-modal-pop border border-white/20 dark:border-white/5 ring-1 ring-black/5">
            <!-- Header -->
            <div class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-white/5 relative bg-white/50 dark:bg-black/10 backdrop-blur-md">
              <h2 class="text-lg font-extrabold text-center w-full tracking-tight text-gray-900 dark:text-white">Create Post</h2>
              <button @click="closeModal" class="absolute right-5 p-2 bg-gray-100 dark:bg-white/5 hover:bg-gray-200 dark:hover:bg-white/10 rounded-full text-gray-500 dark:text-gray-400 transition-all active:scale-90">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>

            <!-- Scrollable Content Section -->
            <div class="flex-1 overflow-y-auto max-h-[70vh] custom-scrollbar">
                <!-- Modal User Profile -->
                <div class="p-5 flex items-center gap-4">
                  <div class="relative">
                    <img :src="getAvatarUrl(user.avatar)" alt="User" class="w-12 h-12 rounded-full object-cover ring-2 ring-primary/10 p-0.5" />
                    <div class="absolute -bottom-0.5 -right-0.5 w-4 h-4 bg-green-500 border-[3px] border-white dark:border-[#1C1C1E] rounded-full shadow-sm"></div>
                  </div>
                  <div>
                    <h3 class="font-bold text-[16px] text-gray-900 dark:text-white tracking-tight">{{ user.name }}</h3>
                    <div 
                      @click="cyclePrivacy"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-gray-100 dark:bg-white/5 text-[11px] font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-white/10 transition-all cursor-pointer select-none border border-transparent hover:border-gray-300 dark:hover:border-white/10 mt-1 active:scale-95 shadow-sm"
                    >
                      <template v-if="privacy === 'Public'">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM4.332 8.027a6.012 6.012 0 011.912-2.706C6.512 5.73 6.974 6 7.5 6A1.5 1.5 0 019 7.5V8a2 2 0 004 0 2 2 0 011.523-1.943A5.977 5.977 0 0116 10c0 .34-.028.675-.083 1H15a2 2 0 00-2 2v2.197A5.973 5.973 0 0110 18z" clip-rule="evenodd" />
                        </svg>
                        Public
                      </template>
                      <template v-else-if="privacy === 'Friends'">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                          <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3.005 3.005 0 013.75-2.906z" />
                        </svg>
                        Friends
                      </template>
                      <template v-else>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                          <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                        </svg>
                        Only Me
                      </template>
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-3 h-3 text-gray-400 ml-0.5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                      </svg>
                    </div>
                  </div>
                </div>

                <!-- Text Area Section -->
                <div class="px-5">
                  <textarea
                    v-model="content"
                    @paste="handlePaste"
                    :placeholder="`What's on your mind, ${user.name.split(' ')[0]}?`"
                    class="w-full bg-transparent text-[1.25rem] resize-none outline-none min-h-[140px] text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-white/20 font-medium leading-[1.6] transition-all focus:placeholder-transparent"
                  ></textarea>

                  <!-- Image/Video Preview Grid (Ultra Polished) -->
                  <div v-if="images.length > 0" class="group/media relative mt-2 mb-6 rounded-3xl overflow-hidden border border-gray-100 dark:border-white/5 shadow-2xl bg-gray-50 dark:bg-black/20">
                     <div class="absolute top-4 left-4 z-20 flex gap-2.5 opacity-0 group-hover/media:opacity-100 transition-all duration-300 transform translate-y-[-5px] group-hover/media:translate-y-0">
                        <button @click="triggerFileInput" class="bg-white/90 dark:bg-black/60 backdrop-blur-xl p-2.5 rounded-[14px] shadow-2xl border border-white/40 dark:border-white/10 hover:bg-white dark:hover:bg-black hover:scale-105 transition-all text-xs font-bold text-gray-800 dark:text-white flex items-center gap-2">
                           <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                           </svg>
                           Add Content
                        </button>
                        <button @click="clearImages" class="bg-red-500/90 backdrop-blur-xl p-2.5 rounded-[14px] shadow-2xl hover:bg-red-600 hover:scale-105 transition-all text-white font-bold text-xs flex items-center gap-2">
                           <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                           </svg>
                        </button>
                     </div>
                     
                     <div :class="{
                        'grid grid-cols-1': images.length === 1,
                        'grid grid-cols-2 gap-1.5': images.length > 1
                     }">
                        <div v-for="(media, index) in images" :key="index" class="relative group/item h-full min-h-[350px] bg-gray-100 dark:bg-black flex items-center justify-center overflow-hidden">
                           <video 
                             v-if="isVideo(media)" 
                             :src="media" 
                             controls 
                             class="max-w-full max-h-[550px] relative z-10"
                           ></video>
                           <img 
                             v-else 
                             :src="media" 
                             class="w-full h-full object-cover relative z-10 transition-transform duration-700 group-hover/item:scale-110" 
                           />
                           <div class="absolute inset-0 bg-black/5 group-hover/item:bg-black/0 transition-colors z-0"></div>
                           <button @click="removeImage(index)" class="absolute top-4 right-4 bg-white/20 dark:bg-black/40 backdrop-blur-md p-2 rounded-full text-white opacity-0 group-hover/item:opacity-100 transition-all z-30 hover:bg-red-500 hover:scale-110 shadow-lg">
                              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12" />
                              </svg>
                           </button>
                        </div>
                     </div>
                  </div>
                </div>
            </div>

            <!-- Redesigned Action Footer -->
            <div class="p-5 bg-white dark:bg-[#1C1C1E]">
                <div class="bg-gray-50/80 dark:bg-white/5 border border-gray-100 dark:border-white/5 rounded-[20px] p-2 flex items-center justify-between mb-5 shadow-inner">
                   <span class="font-bold text-gray-900 dark:text-gray-200 text-sm tracking-tight pl-2">Add to your post</span>
                   <div class="flex items-center gap-1.5">
                      <button @click="triggerFileInput" class="p-2.5 hover:bg-white dark:hover:bg-white/10 rounded-xl transition-all hover:shadow-md active:scale-95 group relative" title="Media">
                         <div class="absolute inset-0 bg-green-500/10 rounded-xl opacity-0 group-hover:opacity-100 transition-opacity"></div>
                         <img src="https://static.xx.fbcdn.net/rsrc.php/v3/yC/r/a6OjkIIE-R0.png" alt="Media" class="w-6 h-6 relative z-10 transition-transform group-hover:rotate-3" />
                      </button>
                      <!-- <button class="p-2.5 hover:bg-white dark:hover:bg-white/10 rounded-xl transition-all hover:shadow-md active:scale-95 group relative" title="Feeling">
                         <div class="absolute inset-0 bg-yellow-500/10 rounded-xl opacity-0 group-hover:opacity-100 transition-opacity"></div>
                         <img src="https://static.xx.fbcdn.net/rsrc.php/v3/yk/r/yMDSr9ad-p9.png" alt="Feeling" class="w-6 h-6 relative z-10 transition-transform group-hover:-rotate-3" />
                      </button>
                      <button class="p-2.5 hover:bg-white dark:hover:bg-white/10 rounded-xl transition-all hover:shadow-md active:scale-95 group relative" title="Location">
                         <img src="https://static.xx.fbcdn.net/rsrc.php/v3/yE/r/86_pI8A_S5O.png" alt="Location" class="w-6 h-6 relative z-10" />
                      </button> -->
                      <!-- <div class="w-[1px] h-6 bg-gray-200 dark:bg-white/10 mx-1"></div>
                      <button class="p-2.5 hover:bg-white dark:hover:bg-white/10 rounded-xl transition-all">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                           <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h.01M12 12h.01M19 12h.01M6 12a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0z" />
                        </svg>
                      </button> -->
                   </div>
                   <input type="file" ref="fileInput" multiple accept="image/*,video/*" class="hidden" @change="handleFileSelect" />
                </div>

                <button 
                  @click="handleCreatePost" 
                  :disabled="(!content.trim() && images.length === 0) || isLoading"
                  class="w-full bg-primary hover:bg-blue-600 text-white h-[52px] rounded-[18px] font-extrabold text-[15px] transition-all shadow-[0_8px_20px_-5px_rgba(59,130,246,0.3)] hover:shadow-[0_12px_25px_-5px_rgba(59,130,246,0.4)] active:scale-[0.97] disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-3 relative overflow-hidden"
                >
                  <div v-if="isLoading" class="flex items-center gap-3">
                    <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span class="tracking-tight">Publishing...</span>
                  </div>
                  <span v-else class="tracking-tight">Publish Post</span>
                </button>
            </div>
          </div>
        </div>
       </Transition>
    </Teleport>

    <ConfirmationModal 
      :isOpen="isDiscardModalOpen" 
      title="Discard Post" 
      message="Are you sure you want to discard your post? Your draft will be lost."
      confirmText="Discard"
      isDanger
      @cancel="isDiscardModalOpen = false" 
      @confirm="handleResetAndClose" 
    />
  </div>
</template>

<script setup>
import { ref, computed, nextTick } from 'vue'
import { usePostStore } from '../../stores/post'
import { useUserStore } from '../../stores/user'
import { useNotificationStore } from '../../stores/notification'
import ConfirmationModal from '../common/ConfirmationModal.vue'

const postStore = usePostStore()
const userStore = useUserStore()
const notificationStore = useNotificationStore()
const user = computed(() => userStore.currentUser)

const content = ref('')
const images = ref([])
const isModalOpen = ref(false)
const fileInput = ref(null)
const privacy = ref('Friends')

const isLoading = ref(false)

const isDiscardModalOpen = ref(false)

const openModal = () => isModalOpen.value = true
const closeModal = () => {
  if (content.value.trim() || images.value.length > 0) {
     isDiscardModalOpen.value = true
     return
  }
  handleResetAndClose()
}

const handleResetAndClose = () => {
  resetForm()
  isModalOpen.value = false
  isDiscardModalOpen.value = false
}

const resetForm = () => {
   content.value = ''
   images.value = []
   privacy.value = 'Friends'
   isLoading.value = false
}

const cyclePrivacy = () => {
  const levels = ['Public', 'Friends', 'Private']
  const currentIndex = levels.indexOf(privacy.value)
  privacy.value = levels[(currentIndex + 1) % levels.length]
}

const isVideo = (src) => {
  return typeof src === 'string' && src.startsWith('data:video')
}

const getAvatarUrl = (path) => {
  if (!path) return 'https://ui-avatars.com/api/?name=User&background=random'
  if (path.startsWith('http')) return path
  return `${import.meta.env.VITE_BACKEND_URL}/storage/${path}`
}

const handlePaste = (event) => {
  const items = (event.clipboardData || event.originalEvent.clipboardData).items
  for (const item of items) {
    if (item.type.indexOf('image') !== -1 || item.type.indexOf('video') !== -1) {
      const blob = item.getAsFile()
      const reader = new FileReader()
      reader.onload = (e) => {
        images.value.push(e.target.result)
      }
      reader.readAsDataURL(blob)
      if (!isModalOpen.value) openModal()
    }
  }
}

const triggerFileInput = () => {
   fileInput.value.click()
}

const triggerSimpleFile = () => {
   openModal()
   nextTick(() => {
      fileInput.value.click()
   })
}

const handleFileSelect = (event) => {
   const files = event.target.files
   if (!files) return
   
   for (const file of files) {
      const reader = new FileReader()
      reader.onload = (e) => {
         images.value.push(e.target.result)
      }
      reader.readAsDataURL(file)
   }
}

const removeImage = (index) => {
   images.value.splice(index, 1)
}

const clearImages = () => {
   images.value = []
}

const emit = defineEmits(['created'])

const handleCreatePost = async () => {
    if (content.value.trim() || images.value.length > 0) {
    const postContent = content.value
    const postImages = [...images.value]
    let privacyParam = 'public'
    if (privacy.value === 'Private') privacyParam = 'only_me'
    else if (privacy.value === 'Friends') privacyParam = 'friends'
    
    // Close and reset immediately
    isModalOpen.value = false
    resetForm()
    notificationStore.notify('Post upload started...', 'info')
    
    try {
        await postStore.createPost(postContent, postImages, privacyParam)
        notificationStore.notify('Post published successfully!', 'success')
    } catch (error) {
        notificationStore.notify(error.response?.data?.message || 'Failed to publish post.', 'error')
    }
  }
}
</script>

<style scoped>
.fade-enter-active, .fade-leave-active {
  transition: opacity 0.3s ease;
}
.fade-enter-from, .fade-leave-to {
  opacity: 0;
}

@keyframes modal-pop {
  from { opacity: 0; transform: scale(0.9) translateY(20px); }
  to { opacity: 1; transform: scale(1) translateY(0); }
}

.animate-modal-pop {
  animation: modal-pop 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}

/* Custom Scrollbar for Modal Content */
.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(0, 0, 0, 0.1);
  border-radius: 10px;
}
.dark .custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.1);
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: rgba(0, 0, 0, 0.2);
}
.dark .custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: rgba(255, 255, 255, 0.2);
}
</style>
