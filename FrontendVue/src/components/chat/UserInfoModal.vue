<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useChatStore } from '../../stores/chat'
import { useAuthStore } from '../../stores/auth'
import { useNotificationStore } from '../../stores/notification'
import api from '../../services/api'
import ConfirmationModal from '../common/ConfirmationModal.vue'

const props = defineProps({
  isOpen: Boolean,
  conversation: Object
})

const emit = defineEmits(['close'])

const chatStore = useChatStore()
const authStore = useAuthStore()
const notificationStore = useNotificationStore()

const activeTab = ref('overview') // overview, media, links
const sharedMedia = ref([])
const isLoadingMedia = ref(false)

const user = computed(() => {
    if (!props.conversation) return {}
    return props.conversation.users.find(u => u.id !== authStore.user?.id) || {}
})

const getAvatarUrl = (path) => {
    if (!path) return 'https://i.pravatar.cc/150'
    if (path.startsWith('http')) return path
    return `${import.meta.env.VITE_BACKEND_URL || 'http://127.0.0.1:8000'}/storage/${path}`
}

const getCoverUrl = (path) => {
    if (!path) return null
    if (path.startsWith('http')) return path
    return `${import.meta.env.VITE_BACKEND_URL || 'http://127.0.0.1:8000'}/storage/${path}`
}

const isMuting = ref(false)
const isBlocking = ref(false)
const isReporting = ref(false)

const isMuted = computed(() => {
    if (!props.conversation || !authStore.user) return false
    const membership = props.conversation.users.find(u => u.id === authStore.user.id)
    return membership?.pivot?.is_muted || false
})

const viewProfile = () => {
    // Navigate to user profile page
    window.location.href = `/profile/${user.value.username}`
}

const blockUser = async () => {
    isBlocking.value = true
    try {
        await api.post(`/users/${user.value.id}/block`)
        notificationStore.notify(`Blocked ${user.value.name}`, 'success')
        emit('close')
    } catch (err) {
        notificationStore.notify('Failed to block user', 'error')
    } finally {
        isBlocking.value = false
    }
}

const muteChat = async () => {
    isMuting.value = true
    try {
        const newStatus = await chatStore.toggleMute(props.conversation.id)
        notificationStore.notify(newStatus ? 'Chat muted' : 'Chat unmuted', 'success')
    } catch (err) {
        notificationStore.notify('Failed to change mute settings', 'error')
    } finally {
        isMuting.value = false
    }
}

const reportUser = async () => {
    const reason = window.prompt("Reason for reporting this user:")
    if (!reason) return

    isReporting.value = true
    try {
        await api.post(`/users/${user.value.id}/report`, { reason })
        notificationStore.notify('User reported successfully', 'success')
    } catch (err) {
        notificationStore.notify('Failed to report user', 'error')
    } finally {
        isReporting.value = false
    }
}

const fetchSharedMedia = async () => {
    if (!props.conversation?.id) return
    isLoadingMedia.value = true
    try {
        const response = await api.get(`/chat/${props.conversation.id}/media`)
        sharedMedia.value = response.data
    } catch (err) {
        console.error(err)
    } finally {
        isLoadingMedia.value = false
    }
}

const sharedLinks = computed(() => {
    const urls = []
    const urlPattern = /(https?:\/\/[^\s]+)/g
    chatStore.messages.forEach(msg => {
        if (msg.content) {
            const matches = msg.content.match(urlPattern)
            if (matches) {
                matches.forEach(url => urls.push({
                    url,
                    id: msg.id || msg.uuid,
                    date: msg.created_at
                }))
            }
        }
    })
    return urls
})

watch(() => props.isOpen, (newVal) => {
    if (newVal) {
        fetchSharedMedia()
    }
})
</script>

<template>
  <Transition name="fade">
  <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm" @click="$emit('close')">
    <div class="bg-white dark:bg-[#1e1e1e] w-[450px] h-[650px] rounded-3xl shadow-2xl flex flex-col overflow-hidden" @click.stop>
        
        <!-- Header / Cover -->
        <div class="relative h-40 bg-gradient-to-br from-purple-600 to-blue-600">
            <img v-if="user.cover" :src="getCoverUrl(user.cover)" class="w-full h-full object-cover" />
            <button @click="$emit('close')" class="absolute top-4 right-4 p-2 bg-black/20 hover:bg-black/40 text-white rounded-full backdrop-blur-md transition-colors z-10">
               <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>

        <!-- Profile Info Overlap -->
        <div class="px-6 pb-6 -mt-12 relative flex flex-col items-center">
            <div class="relative">
                <img :src="getAvatarUrl(user.avatar)" class="w-24 h-24 rounded-full border-4 border-white dark:border-[#1e1e1e] shadow-xl object-cover bg-gray-200" />
                <span v-if="user.is_verified" class="absolute bottom-1 right-1 bg-blue-500 text-white p-1 rounded-full border-2 border-white dark:border-[#1e1e1e]">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="currentColor" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
                </span>
            </div>
            
            <h2 class="mt-3 text-2xl font-bold text-gray-900 dark:text-white">{{ user.name }}</h2>
            <p class="text-gray-500 dark:text-gray-400 font-medium text-sm">@{{ user.username }}</p>
            
            <div v-if="user.job_title" class="mt-2 px-3 py-1 bg-gray-100 dark:bg-[#262626] rounded-full text-xs text-gray-600 dark:text-gray-300 font-bold">
                {{ user.job_title }}
            </div>
        </div>

        <!-- Content -->
        <div class="flex-1 overflow-y-auto custom-scrollbar">
            
            <!-- Bio Section -->
            <div class="px-8 mb-6 text-center">
                <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed italic">
                    {{ user.bio || "No bio available." }}
                </p>
            </div>

            <!-- Tabs -->
            <div class="flex px-8 border-b border-gray-100 dark:border-[#333] mb-4">
                <button @click="activeTab = 'overview'" class="flex-1 pb-3 font-bold text-xs uppercase tracking-wider transition-colors relative" :class="activeTab === 'overview' ? 'text-purple-600 dark:text-purple-400' : 'text-gray-500'">
                    Actions
                    <span v-if="activeTab === 'overview'" class="absolute bottom-0 left-0 right-0 h-0.5 bg-purple-600 dark:bg-purple-400"></span>
                </button>
                <button @click="activeTab = 'media'" class="flex-1 pb-3 font-bold text-xs uppercase tracking-wider transition-colors relative" :class="activeTab === 'media' ? 'text-purple-600 dark:text-purple-400' : 'text-gray-500'">
                    Media
                    <span v-if="activeTab === 'media'" class="absolute bottom-0 left-0 right-0 h-0.5 bg-purple-600 dark:bg-purple-400"></span>
                </button>
                <button @click="activeTab = 'links'" class="flex-1 pb-3 font-bold text-xs uppercase tracking-wider transition-colors relative" :class="activeTab === 'links' ? 'text-purple-600 dark:text-purple-400' : 'text-gray-500'">
                    Links
                    <span v-if="activeTab === 'links'" class="absolute bottom-0 left-0 right-0 h-0.5 bg-purple-600 dark:bg-purple-400"></span>
                </button>
            </div>

            <!-- Overview / Actions -->
            <div v-if="activeTab === 'overview'" class="px-6 space-y-2">
                <button @click="viewProfile" class="w-full flex items-center justify-between p-4 hover:bg-gray-50 dark:hover:bg-[#262626] rounded-2xl transition-all group">
                    <div class="flex items-center gap-4">
                        <div class="p-2.5 rounded-xl bg-blue-50 dark:bg-blue-900/10 text-blue-600 dark:text-blue-400 group-hover:scale-110 transition-transform">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        </div>
                        <span class="font-bold text-gray-800 dark:text-gray-200">View Profile</span>
                    </div>
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" /></svg>
                </button>

                <button @click="muteChat" :disabled="isMuting" class="w-full flex items-center justify-between p-4 hover:bg-gray-50 dark:hover:bg-[#262626] rounded-2xl transition-all group">
                    <div class="flex items-center gap-4">
                        <div class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/20 text-gray-600 dark:text-gray-400 group-hover:scale-110 transition-transform">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                        </div>
                        <span class="font-bold text-gray-800 dark:text-gray-200">Mute Notifications</span>
                    </div>
                     <div class="w-10 h-5 rounded-full relative transition-colors" :class="isMuted ? 'bg-purple-500' : 'bg-gray-200 dark:bg-gray-700'">
                        <span class="absolute top-1 left-1 bg-white w-3 h-3 rounded-full transition-transform" :class="isMuted ? 'translate-x-5' : 'translate-x-0'"></span>
                    </div>
                </button>

                <div class="h-px bg-gray-100 dark:bg-[#333] my-2 mx-4"></div>

                <button @click="blockUser" :disabled="isBlocking" class="w-full flex items-center gap-4 p-4 hover:bg-red-50 dark:hover:bg-red-900/10 rounded-2xl transition-all group">
                    <div class="p-2.5 rounded-xl bg-red-50 dark:bg-red-900/10 text-red-500 group-hover:scale-110 transition-transform">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
                    </div>
                    <span class="font-bold text-red-500">{{ isBlocking ? 'Blocking...' : 'Block User' }}</span>
                </button>

                <button @click="reportUser" :disabled="isReporting" class="w-full flex items-center gap-4 p-4 hover:bg-yellow-50 dark:hover:bg-yellow-900/10 rounded-2xl transition-all group">
                    <div class="p-2.5 rounded-xl bg-yellow-50 dark:bg-yellow-900/10 text-yellow-600 group-hover:scale-110 transition-transform">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    </div>
                    <span class="font-bold text-yellow-600 dark:text-yellow-500">{{ isReporting ? 'Reporting...' : 'Report User' }}</span>
                </button>
            </div>

            <!-- Media Tab -->
            <div v-if="activeTab === 'media'" class="px-6">
                <div v-if="isLoadingMedia" class="flex items-center justify-center h-40">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-purple-600"></div>
                </div>
                <div v-else-if="sharedMedia.length === 0" class="flex flex-col items-center justify-center h-40 text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 opacity-20 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    <p class="text-sm">No media shared yet.</p>
                </div>
                <div v-else class="grid grid-cols-3 gap-2">
                    <div v-for="msg in sharedMedia" :key="msg.uuid" class="relative aspect-square rounded-xl overflow-hidden bg-gray-100 dark:bg-[#262626]">
                        <img :src="getCoverUrl(msg.attachment)" class="w-full h-full object-cover cursor-pointer hover:scale-110 transition-transform" />
                        <div v-if="msg.type === 'video'" class="absolute inset-0 flex items-center justify-center bg-black/20">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Links Tab -->
            <div v-if="activeTab === 'links'" class="px-6 space-y-3">
                <div v-if="sharedLinks.length === 0" class="flex flex-col items-center justify-center h-40 text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 opacity-20 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" /></svg>
                    <p class="text-sm">No links found.</p>
                </div>
                <a 
                    v-for="link in sharedLinks" 
                    :key="link.id" 
                    :href="link.url" 
                    target="_blank" 
                    class="block p-3 bg-gray-50 dark:bg-[#262626] rounded-xl hover:bg-purple-50 dark:hover:bg-purple-900/10 transition-colors group"
                >
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-white dark:bg-[#1e1e1e] rounded-lg shadow-sm text-purple-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" /></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-gray-900 dark:text-white truncate group-hover:text-purple-600">{{ link.url }}</p>
                            <p class="text-[10px] text-gray-400 mt-1">{{ chatStore.formatTime(link.date) }}</p>
                        </div>
                    </div>
                </a>
            </div>

        </div>

        <!-- Footer / Contact Info -->
        <div class="p-6 bg-gray-50 dark:bg-[#1a1a1a] border-t border-gray-100 dark:border-[#333] text-center">
            <p class="text-[10px] text-gray-400 dark:text-gray-500 uppercase tracking-widest font-bold">
                Member since {{ new Date(user.created_at).toLocaleDateString() }}
            </p>
        </div>
    </div>
  </div>
  </Transition>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(0,0,0,0.1);
  border-radius: 10px;
}
.dark .custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(255,255,255,0.05);
}

.fade-enter-active, .fade-leave-active {
  transition: opacity 0.3s ease;
}
.fade-enter-from, .fade-leave-to {
  opacity: 0;
}
</style>
