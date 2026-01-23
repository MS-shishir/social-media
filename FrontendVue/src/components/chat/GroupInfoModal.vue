<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useChatStore } from '../../stores/chat'
import { useAuthStore } from '../../stores/auth'
import { useNotificationStore } from '../../stores/notification'
import api from '../../services/api' // Direct API access for management specifically
import ConfirmationModal from '../common/ConfirmationModal.vue'

const props = defineProps({
  isOpen: Boolean,
  conversation: Object
})

const emit = defineEmits(['close'])

const chatStore = useChatStore()
const authStore = useAuthStore()
const notificationStore = useNotificationStore()

onMounted(() => {
    if (chatStore.friends.length === 0) {
        chatStore.fetchFriends()
    }
})

// Confirmation State
const isConfirmOpen = ref(false)
const confirmTitle = ref('')
const confirmMessage = ref('')
const confirmAction = ref(null)
const confirmButtonText = ref('Confirm')
const isDangerAction = ref(false)

const openConfirmModal = ({ title, message, confirmText = 'Confirm', isDanger = false, onConfirm }) => {
    confirmTitle.value = title
    confirmMessage.value = message
    confirmButtonText.value = confirmText
    isDangerAction.value = isDanger
    confirmAction.value = onConfirm
    isConfirmOpen.value = true
}

const handleConfirm = async () => {
    if (confirmAction.value) {
        await confirmAction.value()
    }
    isConfirmOpen.value = false
}

const activeTab = ref('members') // members, add, settings
const searchQuery = ref('')
const selectedUsersToAdd = ref([])
const friends = computed(() => chatStore.friends)
const isSaving = ref(false)
const isLocked = ref(false)

// Edit Group State
const editName = ref('')
const editAvatar = ref(null)
const editAvatarPreview = ref(null)

const isAdmin = computed(() => {
    if (!props.conversation) return false
    const membership = props.conversation.users.find(u => u.id === authStore.user.id)
    return membership?.pivot?.is_admin || false // Ensure pivot data is available
})

const filteredFriends = computed(() => {
  if (!searchQuery.value) return friends.value
  return friends.value.filter(user => 
    user && user.name && user.name.toLowerCase().includes(searchQuery.value.toLowerCase())
  )
})

const memberList = computed(() => {
    return props.conversation?.users || []
})

const getAvatarUrl = (path) => {
    if (!path) return null
    if (path.startsWith('http')) return path
    return `${import.meta.env.VITE_BACKEND_URL || 'http://127.0.0.1:8000'}/storage/${path}`
}

watch(() => props.conversation, (newVal) => {
    if (newVal) {
        editName.value = newVal.name
        editAvatarPreview.value = getAvatarUrl(newVal.avatar)
        isLocked.value = Boolean(newVal.is_locked)
    }
}, { immediate: true })

const handleAvatarUpload = (event) => {
  const file = event.target.files[0]
  if (file) {
    editAvatar.value = file
    editAvatarPreview.value = URL.createObjectURL(file)
  }
}

const toggleLock = async () => {
    isSaving.value = true
    const newState = !isLocked.value
    try {
        const formData = new FormData()
        formData.append('is_locked', newState ? '1' : '0')
        
        const response = await api.post(`/chat/${props.conversation.id}/update`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })
        isLocked.value = newState
        // Update local
        updateLocalConversation(response.data)
        notificationStore.notify('Chat Locked', 'success')
    } catch (err) {
        console.error(err)
        notificationStore.notify('Failed to update lock status', 'error')
    } finally {
        isSaving.value = false
    }
}

const promoteUser = (userId) => {
    openConfirmModal({
        title: 'Promote User',
        message: 'Promote this user to Admin?',
        confirmText: 'Promote',
        onConfirm: async () => {
             try {
                await api.post(`/chat/${props.conversation.id}/promote`, { user_id: userId })
                updateLocalUserRole(userId, true)
                notificationStore.notify('User promoted to Admin', 'success')
            } catch (err) {
                console.error(err)
                notificationStore.notify('Failed to promote user', 'error')
            }
        }
    })
}

const demoteUser = (userId) => {
    openConfirmModal({
        title: 'Dismiss Admin',
        message: 'Remove admin privileges from this user?',
        confirmText: 'Dismiss',
        isDanger: true,
        onConfirm: async () => {
            try {
                await api.post(`/chat/${props.conversation.id}/demote`, { user_id: userId })
                updateLocalUserRole(userId, false)
                notificationStore.notify('Admin dismissed', 'success')
            } catch (err) {
                console.error(err)
                notificationStore.notify('Failed to dismiss admin', 'error')
            }
        }
    })
}



const updateLocalConversation = (data) => {
    const index = chatStore.conversations.findIndex(c => c.id === props.conversation.id)
    if (index !== -1) {
        chatStore.conversations[index] = { ...chatStore.conversations[index], ...data }
        chatStore.activeConversation = chatStore.conversations[index]
    }
}

const updateLocalUserRole = (userId, isAdmin) => {
    const index = chatStore.conversations.findIndex(c => c.id === props.conversation.id)
    if (index !== -1) {
         const users = [...chatStore.conversations[index].users]
         const userIndex = users.findIndex(u => u.id === userId)
         if (userIndex !== -1) {
             users[userIndex].pivot.is_admin = isAdmin
             chatStore.conversations[index].users = users
             chatStore.activeConversation.users = users
         }
    }
}

const updateGroupInfo = async () => {
    isSaving.value = true
    try {
        const formData = new FormData()
        if (editName.value !== props.conversation.name) {
            formData.append('name', editName.value)
        }
        if (editAvatar.value) {
            formData.append('avatar', editAvatar.value)
        }
        
        const response = await api.post(`/chat/${props.conversation.id}/update`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })
        
        updateLocalConversation(response.data)
        notificationStore.notify('Group updated successfully', 'success')
    } catch (err) {
        console.error(err)
        notificationStore.notify('Failed to update group', 'error')
    } finally {
        isSaving.value = false
    }
}

const addMembers = async () => {
    if (selectedUsersToAdd.value.length === 0) return
    isSaving.value = true
    try {
        const response = await api.post(`/chat/${props.conversation.id}/members`, {
            users: selectedUsersToAdd.value
        })
        
        // Update local users list
        const updatedUsers = response.data.users
        const index = chatStore.conversations.findIndex(c => c.id === props.conversation.id)
        if (index !== -1) {
             chatStore.conversations[index].users = updatedUsers
             chatStore.activeConversation.users = updatedUsers
        }
        
        selectedUsersToAdd.value = []
        notificationStore.notify('Members added', 'success')
    } catch (err) {
        console.error(err)
        notificationStore.notify('Failed to add members', 'error')
    } finally {
        isSaving.value = false
    }
}

const removeMember = (userId) => {
    openConfirmModal({
        title: 'Remove User',
        message: 'Are you sure you want to remove this user?',
        confirmText: 'Remove',
        isDanger: true,
        onConfirm: async () => {
            try {
                await api.post(`/chat/${props.conversation.id}/remove-member`, { user_id: userId })
                
                // Update local
                const newUsers = props.conversation.users.filter(u => u.id !== userId)
                 const index = chatStore.conversations.findIndex(c => c.id === props.conversation.id)
                if (index !== -1) {
                     chatStore.conversations[index].users = newUsers
                     chatStore.activeConversation.users = newUsers
                }
                notificationStore.notify('User removed', 'success')
            } catch (err) {
                console.error(err)
                notificationStore.notify('Failed to remove member', 'error')
            }
        }
    })
}

const leaveGroup = () => {
    openConfirmModal({
        title: 'Leave Group',
        message: 'Are you sure you want to leave this group?',
        confirmText: 'Leave',
        isDanger: true,
        onConfirm: async () => {
            try {
                await api.post(`/chat/${props.conversation.id}/leave`)
                // Remove from list and deselect
                chatStore.conversations = chatStore.conversations.filter(c => c.id !== props.conversation.id)
                chatStore.activeConversation = null
                emit('close')
                notificationStore.notify('Left group successfully', 'success')
            } catch (err) {
                console.error(err)
                notificationStore.notify('Failed to leave group', 'error')
            }
        }
    })
}

const toggleUserSelection = (userId) => {
    if (selectedUsersToAdd.value.includes(userId)) {
        selectedUsersToAdd.value = selectedUsersToAdd.value.filter(id => id !== userId)
    } else {
        selectedUsersToAdd.value.push(userId)
    }
}

const isMember = (userId) => {
    return props.conversation?.users.some(u => u.id === userId)
}
</script>

<template>
  <Transition name="fade">
  <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm" @click="$emit('close')">
    <div class="bg-white dark:bg-[#1e1e1e] w-[500px] h-[600px] rounded-3xl shadow-2xl flex flex-col overflow-hidden" @click.stop>
        
        <!-- Header -->
        <div class="p-6 border-b border-gray-100 dark:border-[#333] flex justify-between items-center bg-white/50 dark:bg-[#1e1e1e]/50 backdrop-blur-md">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Group Info</h2>
            <button @click="$emit('close')" class="p-2 hover:bg-gray-100 dark:hover:bg-[#333] rounded-full transition-colors">
               <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>

        <!-- Content -->
        <div class="flex-1 overflow-y-auto custom-scrollbar p-6">
            
            <!-- Group Details -->
            <div class="flex flex-col items-center mb-8">
                <div class="relative group cursor-pointer mb-4" v-if="isAdmin">
                    <img :src="editAvatarPreview || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(editName) + '&background=random'" class="w-24 h-24 rounded-full object-cover border-4 border-white dark:border-[#333] shadow-lg" />
                    <div class="absolute inset-0 bg-black/40 rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                         <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" /></svg>
                    </div>
                    <input type="file" class="absolute inset-0 opacity-0 cursor-pointer" @change="handleAvatarUpload" accept="image/*" />
                </div>
                <img v-else :src="getAvatarUrl(conversation.avatar) || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(conversation.name) + '&background=random'" class="w-24 h-24 rounded-full object-cover border-4 border-white dark:border-[#333] shadow-lg mb-4" />

                <div v-if="isAdmin" class="w-full">
                    <input v-model="editName" class="w-full text-center text-xl font-bold bg-transparent border-b border-gray-200 dark:border-[#333] focus:border-purple-500 outline-none pb-2 mb-2 text-gray-900 dark:text-white" placeholder="Group Name" />
                    <button @click="updateGroupInfo" class="mx-auto block text-sm text-purple-500 font-semibold hover:text-purple-600" :disabled="isSaving">Save Changes</button>
                </div>
                <h3 v-else class="text-xl font-bold text-gray-900 dark:text-white">{{ conversation.name }}</h3>
                <p class="text-sm text-gray-500">{{ memberList.length }} members</p>
            </div>

            <!-- Tabs -->
            <div class="flex border-b border-gray-100 dark:border-[#333] mb-6">
                <button @click="activeTab = 'members'" class="flex-1 pb-3 font-medium text-sm transition-colors relative" :class="activeTab === 'members' ? 'text-purple-600 dark:text-purple-400' : 'text-gray-500'">
                    Members
                    <span v-if="activeTab === 'members'" class="absolute bottom-0 left-0 right-0 h-0.5 bg-purple-600 dark:bg-purple-400"></span>
                </button>
                <button v-if="isAdmin" @click="activeTab = 'add'" class="flex-1 pb-3 font-medium text-sm transition-colors relative" :class="activeTab === 'add' ? 'text-purple-600 dark:text-purple-400' : 'text-gray-500'">
                    Add Users
                    <span v-if="activeTab === 'add'" class="absolute bottom-0 left-0 right-0 h-0.5 bg-purple-600 dark:bg-purple-400"></span>
                </button>
                <button v-if="isAdmin" @click="activeTab = 'settings'" class="flex-1 pb-3 font-medium text-sm transition-colors relative" :class="activeTab === 'settings' ? 'text-purple-600 dark:text-purple-400' : 'text-gray-500'">
                    Permissions
                    <span v-if="activeTab === 'settings'" class="absolute bottom-0 left-0 right-0 h-0.5 bg-purple-600 dark:bg-purple-400"></span>
                </button>
            </div>

            <!-- Members List -->
            <div v-if="activeTab === 'members'" class="space-y-4">
                <div v-for="user in memberList" :key="user.id" class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <img :src="user.avatar || 'https://i.pravatar.cc/150'" class="w-10 h-10 rounded-full object-cover" />
                        <div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-white">
                                {{ user.name }} 
                                <span v-if="user.id === authStore.user.id" class="text-xs text-gray-400">(You)</span>
                            </p>
                            <span v-if="user.pivot?.is_admin" class="text-[10px] bg-purple-100 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 px-1.5 py-0.5 rounded font-bold">ADMIN</span>
                        </div>
                    </div>
                    <div v-if="isAdmin && user.id !== authStore.user.id" class="flex items-center gap-2">
                         <div class="relative group/actions">
                             <button class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 p-1">
                                 <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z" /></svg>
                             </button>
                             <div class="absolute right-0 top-6 w-40 bg-white dark:bg-[#1e1e1e] rounded-xl shadow-xl border border-gray-100 dark:border-[#333] hidden group-hover/actions:block z-10 overflow-hidden">
                                 <button v-if="!user.pivot?.is_admin" @click="promoteUser(user.id)" class="w-full text-left px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-[#333]">Make Admin</button>
                                 <button v-else @click="demoteUser(user.id)" class="w-full text-left px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-[#333]">Dismiss Admin</button>
                                 <button @click="removeMember(user.id)" class="w-full text-left px-4 py-2 text-sm text-red-500 hover:bg-red-50 dark:hover:bg-red-900/10">Remove User</button>
                             </div>
                         </div>
                    </div>
                </div>
                
                <div class="border-t border-gray-100 dark:border-[#333] pt-4 mt-6">
                    <button @click="leaveGroup" class="w-full text-left flex items-center gap-3 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/10 p-3 rounded-xl transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                        Leave Group
                    </button>
                </div>
            </div>

            <!-- Add Users Tab -->
            <div v-else-if="activeTab === 'add'" class="space-y-4">
                <input v-model="searchQuery" placeholder="Search friends..." class="w-full bg-gray-100 dark:bg-[#121212] rounded-xl px-4 py-2 text-sm outline-none focus:ring-2 focus:ring-purple-500/50" />
                
                <div class="h-[250px] overflow-y-auto custom-scrollbar space-y-2">
                     <template v-for="friend in filteredFriends" :key="friend.id">
                        <div 
                             v-if="friend && !isMember(friend.id)"
                             @click="toggleUserSelection(friend.id)"
                             class="flex items-center justify-between p-2 rounded-xl cursor-pointer hover:bg-gray-50 dark:hover:bg-[#262626]"
                             :class="{'bg-purple-50 dark:bg-purple-900/10': selectedUsersToAdd.includes(friend.id)}"
                        >
                           <div class="flex items-center gap-3">
                               <img :src="friend.avatar || 'https://i.pravatar.cc/150'" class="w-10 h-10 rounded-full object-cover" />
                                <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ friend.name }}</span>
                           </div>
                           <div class="w-5 h-5 rounded-full border-2 flex items-center justify-center transition-colors"
                                :class="selectedUsersToAdd.includes(friend.id) ? 'bg-purple-500 border-purple-500' : 'border-gray-300 dark:border-gray-600'"
                           >
                               <svg v-if="selectedUsersToAdd.includes(friend.id)" xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 text-white" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>
                           </div>
                        </div>
                     </template>
                </div>
                
                <button 
                  @click="addMembers" 
                  class="w-full py-3 rounded-xl bg-gradient-to-r from-purple-600 to-blue-600 text-white font-bold shadow-lg hover:shadow-purple-500/30 transition-all disabled:opacity-50 disabled:cursor-not-allowed"
                  :disabled="selectedUsersToAdd.length === 0 || isSaving"
                >
                  <span v-if="!isSaving">Add Selected ({{ selectedUsersToAdd.length }})</span>
                  <span v-else>Adding...</span>
                </button>
            </div>

            <!-- Settings / Permissions Tab -->
            <div v-else-if="activeTab === 'settings'" class="space-y-4">
                 <div class="bg-gray-50 dark:bg-[#262626] rounded-xl p-4 flex items-center justify-between">
                     <div>
                         <h4 class="font-bold text-gray-900 dark:text-white">Lock Chat</h4>
                         <p class="text-xs text-gray-500 mt-1">Only Admins can send messages</p>
                     </div>
                     <button @click="toggleLock" class="w-12 h-6 rounded-full transition-colors relative" :class="isLocked ? 'bg-purple-500' : 'bg-gray-300 dark:bg-gray-600'">
                         <span class="absolute top-1 left-1 bg-white w-4 h-4 rounded-full transition-transform" :class="isLocked ? 'translate-x-6' : 'translate-x-0'"></span>
                     </button>
                 </div>

                 <div class="text-center text-xs text-gray-400 mt-4">
                     More role settings coming soon (Discord-style)
                 </div>
            </div>

        </div>
    </div>
  </div>
  </Transition>
  <ConfirmationModal
    :is-open="isConfirmOpen"
    :title="confirmTitle"
    :message="confirmMessage"
    :confirm-text="confirmButtonText"
    :is-danger="isDangerAction"
    @cancel="isConfirmOpen = false"
    @confirm="handleConfirm"
  />
</template>
