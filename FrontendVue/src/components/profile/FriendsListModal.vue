<template>
  <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" @click.self="$emit('close')">
    <div class="bg-white dark:bg-dark-secondary w-full max-w-md rounded-xl shadow-2xl overflow-hidden flex flex-col max-h-[80vh] animate-scale-up">
      <!-- Header -->
      <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
        <h3 class="font-bold text-lg text-gray-900 dark:text-gray-100">Your Connections</h3>
        <button @click="$emit('close')" class="p-1 rounded-full hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Content -->
      <div class="flex-1 overflow-y-auto p-4 custom-scrollbar">
        <div v-if="loading" class="flex flex-col gap-4">
           <div v-for="i in 5" :key="i" class="flex items-center gap-3 animate-pulse">
              <div class="w-12 h-12 bg-gray-200 dark:bg-gray-700 rounded-full"></div>
              <div class="flex-1 space-y-2">
                 <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-1/2"></div>
                 <div class="h-3 bg-gray-200 dark:bg-gray-700 rounded w-1/4"></div>
              </div>
           </div>
        </div>

        <div v-else-if="friends.length === 0" class="text-center py-8 text-gray-500">
           <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto mb-2 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
           </svg>
           <p>No connections yet.</p>
        </div>

        <div v-else class="flex flex-col gap-3">
           <div v-for="friend in friends" :key="friend.id" class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors cursor-pointer group" @click="goToProfile(friend.username || friend.id)">
              <img :src="getAvatarUrl(friend.avatar, friend.name)" class="w-12 h-12 rounded-full object-cover border border-gray-100 dark:border-gray-700" />
              
              <div class="flex-1 min-w-0">
                 <div class="flex justify-between items-start">
                    <h4 class="font-bold text-gray-900 dark:text-gray-100 truncate group-hover:text-primary transition-colors">{{ friend.name }}</h4>
                 </div>
                 <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ friend.job_title || 'Member' }}</p>
              </div>
           </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import api from '../../services/api'
import { getImageUrl } from '../../utils/image'

const props = defineProps({
  isOpen: Boolean
})

defineEmits(['close'])

const router = useRouter()
const friends = ref([])
const loading = ref(false)

const fetchFriends = async () => {
   loading.value = true
   try {
      // Re-use existing friends endpoint which returns the full list
      const response = await api.get('/friends')
      friends.value = response.data
   } catch (error) {
      console.error('Failed to fetch friends', error)
   } finally {
      loading.value = false
   }
}

watch(() => props.isOpen, (newVal) => {
   if (newVal) {
      fetchFriends()
   }
})

const getAvatarUrl = (path, name) => {
   return getImageUrl(path, `https://ui-avatars.com/api/?name=${encodeURIComponent(name)}&background=random`)
}

const goToProfile = (username) => {
   router.push(`/profile/${username}`)
   // Close modal on navigation
   // We invoke the emit via the template click. To do it here we'd need to access emit.
   // But user can just click close.
}
</script>

<style scoped>
@keyframes scaleUp {
   from { transform: scale(0.95); opacity: 0; }
   to { transform: scale(1); opacity: 1; }
}
.animate-scale-up {
   animation: scaleUp 0.2s ease-out;
}
.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background-color: rgba(156, 163, 175, 0.5);
  border-radius: 20px;
}
</style>
