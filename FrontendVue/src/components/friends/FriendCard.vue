<template>
  <div class="bg-white dark:bg-dark-secondary rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden hover:shadow-md transition-all">
    <!-- Cover Photo -->
    <div 
      class="h-16 bg-gradient-to-r from-blue-400 to-blue-600 relative"
      :style="friend.cover ? { backgroundImage: `url(${getAvatarUrl(friend.cover, 'default_cover')})`, backgroundSize: 'cover', backgroundPosition: 'center' } : {}"
    >
    </div>
    
    <!-- Profile Picture (Overlapping) -->
    <div class="flex flex-col items-center -mt-10 px-4 relative z-10 cursor-pointer" @click="goToProfile">
      <img 
        :src="getAvatarUrl(friend.avatar, friend.name)" 
        alt="Friend" 
        class="w-20 h-20 rounded-full object-cover border-4 border-white dark:border-dark-secondary shadow-md bg-white dark:bg-dark-secondary" 
      />
      
      <!-- Name & Info -->
      <div class="text-center mt-3 mb-1 w-full" @click="goToProfile">
        <h3 class="font-semibold text-base text-gray-900 dark:text-gray-100 truncate px-2 hover:underline">{{ friend.name }}</h3>
        <p class="text-xs text-gray-600 dark:text-gray-400 mt-0.5 max-w-full truncate px-2 min-h-[1rem]">{{ friend.job_title || friend.username || 'Member' }}</p>
        
        <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 flex items-center justify-center gap-1 min-h-[1rem]">
           <template v-if="friend.mutual_friends_count > 0">
              <span class="flex -space-x-1">
                 <img v-for="mf in (friend.mutual_friends || []).slice(0, 5)" :key="mf.id" :src="getAvatarUrl(mf.avatar, mf.name)" :title="mf.name" class="w-4 h-4 rounded-full border border-white dark:border-dark-secondary" />
                 <span v-if="friend.mutual_friends_count > 5" class="w-4 h-4 rounded-full bg-gray-200 dark:bg-gray-700 text-[10px] flex items-center justify-center border border-white dark:border-dark-secondary font-bold">
                    +{{ friend.mutual_friends_count - 5 }}
                 </span>
              </span>
              <span class="ml-1">{{ friend.mutual_friends_count }} mutual</span>
           </template>
           <span v-else>New to Connection</span>
        </div>
      </div>
    </div>
    
    <!-- Action Buttons -->
    <div class="px-4 pb-4 pt-2">
      <!-- Friend Request Actions -->
      <div v-if="type === 'request'" class="flex gap-2">
        <button 
          @click="$emit('accept', friend.sender_id || friend.id)"
          class="flex-1 bg-primary text-white py-2 rounded-full font-semibold hover:bg-blue-700 transition-colors text-sm"
        >
          Accept
        </button>
        <button 
          @click="$emit('reject', friend.sender_id || friend.id)"
          class="flex-1 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 py-2 rounded-full font-semibold hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors text-sm"
        >
          Ignore
        </button>
      </div>

      <!-- Suggestion Actions (Connect Button) -->
      <button 
        v-if="type === 'suggestion'"
        @click="$emit('connect', friend.id)"
        class="w-full border-2 border-primary text-primary py-2 rounded-full font-semibold hover:bg-primary/10 transition-colors text-sm flex items-center justify-center gap-2"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
          <path d="M8 9a3 3 0 100-6 3 3 0 000 6zM8 11a6 6 0 016 6H2a6 6 0 016-6zM16 7a1 1 0 10-2 0v1h-1a1 1 0 100 2h1v1a1 1 0 102 0v-1h1a1 1 0 100-2h-1V7z" />
        </svg>
        Connect
      </button>

      <!-- Friend Actions -->
      <button 
        v-if="type === 'friend'"
        @click="$emit('message', friend.id)"
        class="w-full border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 py-2 rounded-full font-semibold hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors text-sm flex items-center justify-center gap-2"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M18 10c0 3.866-3.582 7-8 7a8.841 8.841 0 01-4.083-.98L2 17l1.338-3.123C2.493 12.767 2 11.434 2 10c0-3.866 3.582-7 8-7s8 3.134 8 7zM7 9H5v2h2V9zm8 0h-2v2h2V9zM9 9h2v2H9V9z" clip-rule="evenodd" />
        </svg>
        Message
      </button>
    </div>
  </div>
</template>

<script setup>
defineEmits(['accept', 'reject', 'connect', 'message', 'unfriend'])

import { useRouter } from 'vue-router'
const router = useRouter()

const props = defineProps({
  friend: {
    type: Object,
    required: true
  },
  type: {
    type: String,
    default: 'suggestion',
    validator: (value) => ['friend', 'request', 'suggestion'].includes(value)
  }
})

const getAvatarUrl = (path, name) => {
  if (!path) return `https://ui-avatars.com/api/?name=${encodeURIComponent(name || 'User')}&background=random`
  if (path.startsWith('http')) return path
  return `${import.meta.env.VITE_BACKEND_URL}/storage/${path}`
}

const goToProfile = () => {
    const target = props.friend.username || props.friend.id
    router.push(`/profile/${target}`)
}
</script>
