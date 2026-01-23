<template>
  <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" @click.self="$emit('close')">
    <div class="bg-white dark:bg-dark-secondary w-full max-w-md rounded-xl shadow-2xl overflow-hidden flex flex-col max-h-[80vh] animate-scale-up">
      <!-- Header -->
      <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
        <h3 class="font-bold text-lg text-gray-900 dark:text-gray-100">Profile Viewers</h3>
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

        <div v-else-if="viewers.length === 0" class="text-center py-8 text-gray-500">
           <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto mb-2 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
           </svg>
           <p>No profile views yet.</p>
        </div>

        <div v-else class="flex flex-col gap-3">
           <div v-for="view in viewers" :key="view.id" class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors cursor-pointer group" @click="goToProfile(view.viewer.username || view.viewer.id)">
              <img :src="getAvatarUrl(view.viewer.avatar, view.viewer.name)" class="w-12 h-12 rounded-full object-cover border border-gray-100 dark:border-gray-700" />
              
              <div class="flex-1 min-w-0">
                 <div class="flex justify-between items-start">
                    <h4 class="font-bold text-gray-900 dark:text-gray-100 truncate group-hover:text-primary transition-colors">{{ view.viewer.name }}</h4>
                    <span class="text-xs text-gray-400 whitespace-nowrap">{{ formatTimeAgo(view.last_viewed_at) }}</span>
                 </div>
                 <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ view.viewer.job_title || 'Member' }}</p>
                 <div class="mt-1">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">
                       Viewed {{ view.interaction_count }} times
                    </span>
                 </div>
              </div>
           </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '../../services/api'
import { getImageUrl } from '../../utils/image'

const props = defineProps({
  isOpen: Boolean
})

defineEmits(['close'])

const router = useRouter()
const viewers = ref([])
const loading = ref(false)

const fetchViewers = async () => {
   loading.value = true
   try {
      const response = await api.get('/profile-viewers')
      viewers.value = response.data.data
   } catch (error) {
      console.error('Failed to fetch viewers', error)
   } finally {
      loading.value = false
   }
}

watch(() => props.isOpen, (newVal) => {
   if (newVal) {
      fetchViewers()
   }
})

const getAvatarUrl = (path, name) => {
   return getImageUrl(path, `https://ui-avatars.com/api/?name=${encodeURIComponent(name)}&background=random`)
}

const goToProfile = (username) => {
   router.push(`/profile/${username}`)
}

const formatTimeAgo = (date) => {
  const now = new Date()
  const postDate = new Date(date)
  const diffInSeconds = Math.floor((now - postDate) / 1000)
  
  if (diffInSeconds < 60) return 'Just now'
  
  const diffInMinutes = Math.floor(diffInSeconds / 60)
  if (diffInMinutes < 60) return `${diffInMinutes}m ago`
  
  const diffInHours = Math.floor(diffInMinutes / 60)
  if (diffInHours < 24) return `${diffInHours}h ago`
  
  const diffInDays = Math.floor(diffInHours / 24)
  if (diffInDays < 7) return `${diffInDays}d ago`
  
  return postDate.toLocaleDateString()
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
