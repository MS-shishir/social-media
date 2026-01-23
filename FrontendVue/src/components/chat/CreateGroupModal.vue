<script setup>
import { ref, computed } from 'vue'
import { useChatStore } from '../../stores/chat'
import { useAuthStore } from '../../stores/auth'

const props = defineProps(['isOpen'])
const emit = defineEmits(['close'])

const chatStore = useChatStore()
const authStore = useAuthStore()

const step = ref(1) // 1: Select Users, 2: Group Info
const searchQuery = ref('')
const selectedUsers = ref([])
const groupName = ref('')
const groupAvatar = ref(null)
const previewAvatar = ref(null)
const isLoading = ref(false)

const filteredFriends = computed(() => {
  if (!searchQuery.value) return chatStore.friends
  return chatStore.friends.filter(friend => 
    friend.name.toLowerCase().includes(searchQuery.value.toLowerCase())
  )
})

const toggleUser = (user) => {
  const index = selectedUsers.value.findIndex(u => u.id === user.id)
  if (index === -1) {
    selectedUsers.value.push(user)
  } else {
    selectedUsers.value.splice(index, 1)
  }
}

const handleAvatarUpload = (e) => {
  const file = e.target.files[0]
  if (file) {
    groupAvatar.value = file
    previewAvatar.value = URL.createObjectURL(file)
  }
}

const createGroup = async () => {
  if (!groupName.value || selectedUsers.value.length < 2) return
  
  isLoading.value = true
  try {
    const formData = new FormData()
    formData.append('name', groupName.value)
    selectedUsers.value.forEach(u => formData.append('users[]', u.id))
    if (groupAvatar.value) {
      formData.append('avatar', groupAvatar.value)
    }
    
    await chatStore.createGroup(formData)
    emit('close')
    
    // Reset state
    step.value = 1
    selectedUsers.value = []
    groupName.value = ''
    groupAvatar.value = null
    previewAvatar.value = null
  } catch (err) {
    alert('Failed to create group')
  } finally {
    isLoading.value = false
  }
}
</script>

<template>
  <Transition name="fade">
    <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm">
      <div class="bg-white dark:bg-[#1e1e1e] w-full max-w-md rounded-2xl shadow-2xl border border-gray-100 dark:border-[#333] overflow-hidden flex flex-col max-h-[85vh]">
        
        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-100 dark:border-[#333] flex justify-between items-center bg-gray-50/50 dark:bg-[#262626]/50">
           <h3 class="text-lg font-bold bg-gradient-to-r from-purple-500 to-blue-500 bg-clip-text text-transparent">
             {{ step === 1 ? 'New Group' : 'Group Details' }}
           </h3>
           <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
             <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
           </button>
        </div>

        <!-- Step 1: Select Members -->
        <div v-if="step === 1" class="flex-1 overflow-hidden flex flex-col">
           <!-- Search -->
           <div class="p-4 border-b border-gray-100 dark:border-[#333]">
              <input v-model="searchQuery" type="text" placeholder="Search friends..." class="w-full bg-gray-100 dark:bg-[#121212] rounded-xl px-4 py-2 text-sm outline-none focus:ring-2 focus:ring-purple-500/50 transition-all text-gray-900 dark:text-gray-100" />
           </div>
           
           <!-- List -->
           <div class="flex-1 overflow-y-auto custom-scrollbar p-2 space-y-1">
              <div v-for="friend in filteredFriends" :key="friend.id" 
                 @click="toggleUser(friend)"
                 class="flex items-center gap-3 p-3 rounded-xl cursor-pointer hover:bg-gray-50 dark:hover:bg-[#262626] transition-colors"
                 :class="{ 'bg-purple-50 dark:bg-purple-900/20': selectedUsers.find(u => u.id === friend.id) }"
              >
                 <img :src="friend.avatar || 'https://i.pravatar.cc/150'" class="w-10 h-10 rounded-full object-cover" />
                 <div class="flex-1">
                    <h4 class="font-semibold text-sm text-gray-900 dark:text-gray-100">{{ friend.name }}</h4>
                    <p class="text-xs text-gray-500">@{{ friend.username }}</p>
                 </div>
                 <div v-if="selectedUsers.find(u => u.id === friend.id)" class="w-6 h-6 bg-purple-500 rounded-full flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                 </div>
                 <div v-else class="w-6 h-6 border-2 border-gray-300 dark:border-gray-600 rounded-full"></div>
              </div>
           </div>

           <!-- Footer -->
           <div class="p-4 border-t border-gray-100 dark:border-[#333] flex justify-between items-center bg-gray-50 dark:bg-[#1e1e1e]">
              <span class="text-sm text-gray-500">{{ selectedUsers.length }} selected</span>
              <button 
                 @click="step = 2" 
                 :disabled="selectedUsers.length < 2"
                 class="px-6 py-2 bg-gradient-to-r from-purple-500 to-blue-500 text-white rounded-full font-semibold text-sm disabled:opacity-50 disabled:cursor-not-allowed hover:shadow-lg transition-all transform hover:scale-105"
              >
                 Next
              </button>
           </div>
        </div>

        <!-- Step 2: Group Info -->
        <div v-else class="flex-1 p-6 flex flex-col items-center">
           <!-- Avatar Upload -->
           <div class="relative group cursor-pointer mb-6" @click="$refs.avatarInput.click()">
              <div class="w-24 h-24 rounded-full bg-gray-100 dark:bg-[#262626] border-2 border-dashed border-gray-300 dark:border-gray-600 flex items-center justify-center overflow-hidden hover:border-purple-500 transition-colors">
                 <img v-if="previewAvatar" :src="previewAvatar" class="w-full h-full object-cover" />
                 <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-gray-400 group-hover:text-purple-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
              </div>
              <div class="absolute bottom-0 right-0 bg-purple-500 rounded-full p-1.5 shadow-md">
                 <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
              </div>
              <input ref="avatarInput" type="file" class="hidden" accept="image/*" @change="handleAvatarUpload" />
           </div>

           <!-- Group Name -->
           <div class="w-full space-y-2 mb-6">
              <label class="text-xs font-bold text-gray-500 uppercase">Group Name</label>
              <input v-model="groupName" type="text" placeholder="e.g. Project Alpha Team" class="w-full bg-gray-100 dark:bg-[#121212] rounded-xl px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-purple-500/50 transition-all text-gray-900 dark:text-gray-100 border border-transparent focus:border-purple-500" />
           </div>

           <!-- Participants Preview -->
           <div class="w-full mb-auto">
              <label class="text-xs font-bold text-gray-500 uppercase mb-2 block">Members ({{ selectedUsers.length }})</label>
              <div class="flex -space-x-2 overflow-x-auto pb-2">
                 <img v-for="user in selectedUsers" :key="user.id" :src="user.avatar || 'https://i.pravatar.cc/150'" class="w-8 h-8 rounded-full border-2 border-white dark:border-[#1e1e1e]" :title="user.name" />
              </div>
           </div>

           <!-- Actions -->
           <div class="w-full flex gap-3 mt-4">
              <button @click="step = 1" class="flex-1 py-3 rounded-xl border border-gray-200 dark:border-[#333] font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-[#262626] transition-colors">Back</button>
              <button 
                 @click="createGroup" 
                 :disabled="!groupName || isLoading"
                 class="flex-1 py-3 bg-gradient-to-r from-purple-500 to-blue-500 text-white rounded-xl font-bold hover:shadow-lg hover:scale-[1.02] transition-all disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
              >
                 <span v-if="isLoading" class="animate-spin w-4 h-4 border-2 border-white/30 border-t-white rounded-full"></span>
                 <span>{{ isLoading ? 'Creating...' : 'Create Group' }}</span>
              </button>
           </div>
        </div>

      </div>
    </div>
  </Transition>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
