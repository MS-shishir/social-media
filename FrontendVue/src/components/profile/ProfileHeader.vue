<template>
  <div class="bg-white dark:bg-dark-secondary rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden mb-4">
    <!-- Cover Photo -->
    <div class="h-32 md:h-48 relative">
       <img :src="getImageUrl(user.cover, 'https://picsum.photos/800/200')" alt="Cover" class="w-full h-full object-cover" />
    </div>

    <div class="px-4 pb-4">
      <!-- Header Content -->
      <div class="flex justify-between items-start mb-4">
        <!-- Left: Info -->
        <div class="flex-1 pr-4">
          <h1 class="text-2xl mt-3 font-bold leading-tight text-gray-900 dark:text-gray-100">{{ user.name }}</h1>
          <div class="flex items-center gap-2 mt-1 mb-3">
            <span class="text-sm text-gray-500 font-medium">@{{ user.username || user.name.toLowerCase().replace(/\s+/g, '') }}</span>
            <a v-if="user.website" :href="user.website" target="_blank" class="bg-gray-100 dark:bg-dark-hover text-xs text-gray-500 px-2 py-1 rounded-full hover:underline truncate max-w-[150px]">
               {{ user.website.replace(/^https?:\/\/(www\.)?/, '').replace(/\/$/, '') }}
            </a>
          </div>
          <p class="whitespace-pre-line text-[15px] leading-relaxed mb-3 text-gray-800 dark:text-gray-300">{{ user.bio || 'No bio yet.' }}</p>
          
          <!-- Followers / Link -->
          <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
             <!-- Real Avatar Stack -->
             <div class="flex -space-x-1.5" v-if="user.followers_sample && user.followers_sample.length > 0" @click="isFriendsModalOpen = true">
                <img v-for="(avatar, i) in user.followers_sample" :key="i" :src="getAvatarUrl(avatar)" class="w-5 h-5 rounded-full border border-white dark:border-dark-secondary object-cover cursor-pointer" />
             </div>
             <span @click="isFriendsModalOpen = true" class="cursor-pointer font-medium" v-if="user.friendsCount !== undefined">{{ user.friendsCount }} followers</span>
          </div>
        </div>

        <!-- Right: Avatar -->
        <div class="flex-shrink-0 -mt-12 md:-mt-16 z-10 relative">
           <img :src="getImageUrl(user.avatar, 'https://ui-avatars.com/api/?name=User&background=random')" alt="Profile" class="w-24 h-24 md:w-32 md:h-32 rounded-full border-4 border-white dark:border-dark-secondary object-cover shadow-sm bg-white dark:bg-dark-secondary" />
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="flex gap-3 mb-6">
        <template v-if="isCurrentUser">
           <button 
             @click="isEditModalOpen = true"
             class="flex-1 border border-gray-300 dark:border-gray-700 rounded-xl py-1.5 text-[15px] font-semibold hover:bg-gray-50 dark:hover:bg-dark-hover transition active:scale-95 text-center"
           >
             Edit Profile
           </button>
        </template>
        
        <template v-else>
           <!-- Add Friend -->
           <button 
             v-if="friendStatus === 'none'"
             @click="handleFriendAction('add')"
             :disabled="loadingAction"
             class="flex-1 bg-black dark:bg-white text-white dark:text-black rounded-xl py-1.5 text-[15px] font-semibold hover:opacity-90 transition active:scale-95 text-center disabled:opacity-50"
           >
             {{ loadingAction ? 'Sending...' : 'Connect+' }}
           </button>
           
           <!-- Cancel Request -->
           <button 
             v-else-if="friendStatus === 'sent'"
             @click="handleFriendAction('cancel')"
             :disabled="loadingAction"
             class="flex-1 border border-gray-300 dark:border-gray-700 text-gray-500 rounded-xl py-1.5 text-[15px] font-semibold hover:bg-gray-50 dark:hover:bg-dark-hover transition active:scale-95 text-center"
           >
             Connect Sent
           </button>
           
           <!-- Accept Request -->
           <button 
             v-else-if="friendStatus === 'received'"
             @click="handleFriendAction('accept')"
             :disabled="loadingAction"
             class="flex-1 bg-primary text-white rounded-xl py-1.5 text-[15px] font-semibold hover:bg-blue-600 transition active:scale-95 text-center"
           >
             Accept
           </button>
           
           <!-- Friends / Unfriend -->
           <button 
             v-else-if="friendStatus === 'friends'"
             @click="handleFriendAction('unfriend')"
             :disabled="loadingAction"
             class="flex-1 border border-gray-300 dark:border-gray-700 bg-gray-100 dark:bg-dark-hover rounded-xl py-1.5 text-[15px] font-semibold transition active:scale-95 text-center"
           >
             Unfollow
           </button>
        </template>
        <button 
          @click="shareProfile"
          class="flex-1 border border-gray-300 dark:border-gray-700 rounded-xl py-1.5 text-[15px] font-semibold hover:bg-gray-50 dark:hover:bg-dark-hover transition active:scale-95 text-center"
        >
          Share Profile
        </button>
      </div>

      <!-- Tabs -->
      <div class="flex border-b border-gray-200 dark:border-gray-800">
         <button 
           v-for="tab in tabs" 
           :key="tab.id"
           @click="selectTab(tab.id)"
           class="flex-1 pb-3 flex justify-center items-center relative transition-colors"
           :class="activeTab === tab.id ? 'text-gray-900 dark:text-white' : 'text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300'"
           :title="tab.label"
         >
           <!-- Grid Icon (All) -->
           <svg v-if="tab.id === 'all'" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
           
           <!-- Repeat Icon (Reposts) -->
           <svg v-if="tab.id === 'reposts'" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6"><polyline points="17 1 21 5 17 9"></polyline><path d="M3 11V9a4 4 0 0 1 4-4h14"></path><polyline points="7 23 3 19 7 15"></polyline><path d="M21 13v2a4 4 0 0 1-4 4H3"></path></svg>
           
           <!-- Bookmark Icon (Saved) -->
           <svg v-if="tab.id === 'saved'" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path></svg>
           
           <!-- Tag Icon (Tagged) -->
           <svg v-if="tab.id === 'tagged'" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>

           <span 
             v-if="activeTab === tab.id" 
             class="absolute bottom-0 left-0 w-full h-[1px] bg-black dark:bg-white"
           ></span>
         </button>
      </div>
    </div>
  </div>

  <EditProfileModal :isOpen="isEditModalOpen" @close="isEditModalOpen = false" />
  <FriendsListModal :isOpen="isFriendsModalOpen" @close="isFriendsModalOpen = false" />
</template>


<script setup>
import { ref, watch, onMounted, computed } from 'vue'
import EditProfileModal from './EditProfileModal.vue'
import FriendsListModal from './FriendsListModal.vue'
import { useUserStore } from '../../stores/user'
import { useAuthStore } from '../../stores/auth'
import { useNotificationStore } from '../../stores/notification'
import { getImageUrl } from '../../utils/image'

const props = defineProps({
  user: {
    type: Object,
    required: true
  }
})

const getAvatarUrl = (path) => {
   return getImageUrl(path, 'https://ui-avatars.com/api/?name=User&background=random')
}

const emit = defineEmits(['change-tab'])

const userStore = useUserStore()
const authStore = useAuthStore()
const notificationStore = useNotificationStore()
const isEditModalOpen = ref(false)
const isFriendsModalOpen = ref(false)
const activeTab = ref('all')
const friendStatus = ref('none') // none, sent, received, friends
const loadingAction = ref(false)

const isCurrentUser = computed(() => {
    return authStore.user && authStore.user.id === props.user.id
})

const checkStatus = async () => {
    if (!authStore.user || isCurrentUser.value) return
    friendStatus.value = await userStore.checkFriendshipStatus(props.user.id)
}

watch(() => props.user.id, () => {
    checkStatus()
})

onMounted(() => {
    checkStatus()
})

const handleFriendAction = async (action) => {
    if (loadingAction.value) return
    loadingAction.value = true
    
    try {
        if (action === 'add') {
            await userStore.sendFriendRequest(props.user.id)
            friendStatus.value = 'sent'
        } else if (action === 'accept') {
            await userStore.acceptFriendRequest(props.user.id)
            friendStatus.value = 'friends'
        } else if (action === 'unfriend' || action === 'cancel') {
            await userStore.unfriend(props.user.id)
            friendStatus.value = 'none'
        }
    } catch (e) {
        console.error('Friend action failed:', e)
    } finally {
        loadingAction.value = false
    }
}

const tabs = computed(() => {
    const baseTabs = [
        { id: 'all', label: 'All' },
        { id: 'reposts', label: 'Reposts' }
    ]

    if (isCurrentUser.value) {
        baseTabs.push(
            { id: 'saved', label: 'Saved' },
            { id: 'tagged', label: 'Private' }
        )
    }

    return baseTabs
})

const selectTab = (tabId) => {
    activeTab.value = tabId
    emit('change-tab', tabId)
}

const shareProfile = () => {
   const url = window.location.href
   navigator.clipboard.writeText(url).then(() => {
      notificationStore.notify('Profile link copied!', 'success')
   })
}
</script>
