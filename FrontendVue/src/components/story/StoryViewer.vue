<template>
  <Teleport to="body">
    <div v-if="storyStore.currentStoryUserId" class="fixed inset-0 z-[100] bg-black">
      <!-- Close Button -->
      <button 
        @click="close"
        class="absolute top-4 right-4 z-10 w-10 h-10 rounded-full bg-black/30 backdrop-blur-sm flex items-center justify-center text-white hover:bg-black/50 transition-colors"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>

      <!-- Progress Bars -->
      <div class="absolute top-4 left-4 right-20 z-10 flex gap-1.5">
        <div 
          v-for="(story, index) in userStories" 
          :key="story.id"
          class="flex-1 h-0.5 bg-white/30 rounded-full overflow-hidden"
        >
          <div 
            class="h-full bg-white transition-all duration-100 ease-linear"
            :style="{ width: getProgressWidth(index) }"
          ></div>
        </div>
      </div>

      <!-- User Info & Options -->
      <div class="absolute top-8 left-4 right-4 z-10 flex items-center justify-between text-white">
        <div class="flex items-center gap-3">
          <img 
            :src="getAvatarUrl(currentStory?.user?.avatar)" 
            :alt="currentStory?.user?.name"
            class="w-9 h-9 rounded-full object-cover border border-white/20"
          />
          <div class="flex flex-col">
            <span class="font-semibold text-sm leading-tight">{{ currentStory?.user?.name }}</span>
            <span class="text-[11px] text-white/70">{{ formatTime(currentStory?.created_at) }}</span>
          </div>
        </div>
      </div>

      <!-- Story Content -->
      <div class="w-full h-full flex items-center justify-center relative">
        <!-- Loading Overlay -->
        <div v-if="isLoading" class="absolute inset-0 flex items-center justify-center z-10 bg-black/20">
          <div class="w-10 h-10 border-4 border-white/20 border-t-white rounded-full animate-spin"></div>
        </div>

        <!-- Click areas for prev/next -->
        <div class="absolute inset-0 flex z-[2]">
          <div class="w-[35%] h-full cursor-pointer" @click="prev"></div>
          <div class="w-[30%] h-full" @mousedown="pause" @mouseup="resume" @touchstart="pause" @touchend="resume"></div>
          <div class="w-[35%] h-full cursor-pointer" @click="next"></div>
        </div>

        <!-- Image Story -->
        <img 
          v-if="currentStory?.media_type === 'image'"
          :src="getMediaUrl(currentStory?.media_url)"
          class="max-w-full max-h-full object-contain pointer-events-none"
          @load="startImageProgress"
        />

        <!-- Video Story -->
        <video 
          v-else-if="currentStory?.media_type === 'video'"
          ref="videoRef"
          :src="getMediaUrl(currentStory?.media_url)"
          class="max-w-full max-h-full object-contain pointer-events-none"
          autoplay
          playsinline
          @timeupdate="updateVideoProgress"
          @ended="next"
        ></video>

        <!-- Text Story -->
        <div 
          v-else-if="currentStory?.media_type === 'text'"
          class="bg-gradient-to-br from-[#833ab4] via-[#fd1d1d] to-[#fcb045] w-full h-full flex items-center justify-center p-12"
        >
          <p class="text-white text-3xl font-bold text-center leading-relaxed drop-shadow-lg">{{ currentStory?.caption }}</p>
        </div>
      </div>

      <!-- Viewer Count & Actions (Only for owner) -->
      <div v-if="isOwner" class="absolute bottom-10 left-4 right-4 z-10 flex items-center justify-between">
        <div 
          @click="showViewerList = true"
          class="flex items-center gap-2 text-white/90 bg-black/30 backdrop-blur-md px-3 py-1.5 rounded-full border border-white/10 hover:bg-black/50 transition-colors cursor-pointer"
        >
          <div v-if="viewerCount > 0" class="flex -space-x-2">
             <div v-for="view in currentStory?.views?.slice(0, 3)" :key="view.id" class="w-5 h-5 rounded-full border-2 border-black bg-gray-600 overflow-hidden">
               <img :src="getAvatarUrl(view.viewer?.avatar)" class="w-full h-full object-cover" />
             </div>
          </div>
          <span class="text-xs font-semibold">{{ viewerCount }} views</span>
        </div>

        <button 
          @click="confirmDelete"
          class="p-2.5 bg-black/30 backdrop-blur-md text-white/90 rounded-full border border-white/10 hover:bg-red-500/50 hover:border-red-500/50 transition-all group"
          title="Delete Story"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 group-hover:scale-110 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
          </svg>
        </button>
      </div>

      <!-- Viewer List Modal/Panel -->
      <div 
        v-if="showViewerList" 
        class="absolute inset-0 z-[110] bg-black/60 backdrop-blur-sm flex items-end justify-center"
        @click.self="showViewerList = false"
      >
        <div class="bg-white dark:bg-dark-secondary w-full max-w-md rounded-t-2xl max-h-[70vh] flex flex-col animate-slide-up">
          <div class="p-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
            <h3 class="font-bold text-lg dark:text-white">Viewers ({{ viewerCount }})</h3>
            <button @click="showViewerList = false" class="p-1 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-full transition-colors">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
          
          <div class="flex-1 overflow-y-auto p-2">
            <div v-if="viewerCount === 0" class="py-12 text-center text-gray-500">
              No views yet
            </div>
            <div 
              v-for="view in currentStory?.views" 
              :key="view.id"
              class="flex items-center gap-3 p-3 hover:bg-gray-50 dark:hover:bg-gray-800/50 rounded-xl transition-colors"
            >
              <img :src="getAvatarUrl(view.viewer?.avatar)" class="w-12 h-12 rounded-full object-cover border border-gray-100 dark:border-gray-700" />
              <div class="flex-1">
                <p class="font-semibold text-sm dark:text-white">{{ view.viewer?.name }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Viewed {{ formatTime(view.viewed_at) }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Caption (if exists) -->
      <div v-if="currentStory?.caption && currentStory?.media_type !== 'text'" 
           class="absolute bottom-10 left-0 right-0 px-8 text-white text-center text-sm drop-shadow-md z-10 pointer-events-none">
        {{ currentStory?.caption }}
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { useStoryStore } from '../../stores/story'
import { useUserStore } from '../../stores/user'
import { useNotificationStore } from '../../stores/notification'

const isLoading = ref(true)
const showViewerList = ref(false)

const storyStore = useStoryStore()
const userStore = useUserStore()
const notificationStore = useNotificationStore()
const videoRef = ref(null)
const progress = ref(0)
let progressInterval = null
const isPaused = ref(false)

const currentStory = computed(() => storyStore.currentStory)
const userStories = computed(() => {
  if (!storyStore.currentStoryUserId) return []
  return storyStore.stories[storyStore.currentStoryUserId] || []
})

const isOwner = computed(() => {
  return currentStory.value?.user_id === userStore.currentUser.id
})

const viewerCount = computed(() => {
  return currentStory.value?.views?.length || 0
})

// Keyboard navigation
const handleKeydown = (e) => {
  if (e.key === 'ArrowRight') next()
  if (e.key === 'ArrowLeft') prev()
  if (e.key === 'Escape') close()
}

onMounted(() => {
  window.addEventListener('keydown', handleKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeydown)
  resetProgress()
})

defineEmits(['create-story'])

// Watch for story changes and record view
watch(() => currentStory.value?.id, (newId) => {
  if (newId) {
    isLoading.value = true
    showViewerList.value = false
    if (!isOwner.value) {
       storyStore.recordView(newId)
    }
    resetProgress()
    // If it's a text story, start progress immediately
    if (currentStory.value?.media_type === 'text') {
      isLoading.value = false
      startImageProgress()
    }
  }
}, { immediate: true })

const startImageProgress = () => {
  isLoading.value = false
  resetProgress()
  const duration = 5000 // 5 seconds
  const step = 20 // Update every 20ms
  const increment = (step / duration) * 100
  
  progressInterval = setInterval(() => {
    if (!isPaused.value && !isLoading.value) {
      progress.value += increment
      if (progress.value >= 100) {
        next()
      }
    }
  }, step)
}

const updateVideoProgress = () => {
  if (videoRef.value && !isPaused.value) {
    isLoading.value = false
    progress.value = (videoRef.value.currentTime / videoRef.value.duration) * 100
  }
}

const resetProgress = () => {
  progress.value = 0
  if (progressInterval) {
    clearInterval(progressInterval)
    progressInterval = null
  }
}

const getProgressWidth = (index) => {
  const currentIndex = storyStore.currentStoryIndex
  if (index < currentIndex) return '100%'
  if (index > currentIndex) return '0%'
  return `${progress.value}%`
}

const next = () => {
  resetProgress()
  storyStore.nextStory()
}

const prev = () => {
  resetProgress()
  storyStore.prevStory()
}

const pause = () => {
  isPaused.value = true
  if (videoRef.value) {
    videoRef.value.pause()
  }
}

const resume = () => {
  isPaused.value = false
  if (videoRef.value) {
    videoRef.value.play()
  }
}

const confirmDelete = async () => {
  if (!currentStory.value) return
  
  if (confirm('Delete this story?')) {
    const storyId = currentStory.value.id
    const userId = currentStory.value.user_id
    try {
      await storyStore.deleteStory(storyId, userId)
      notificationStore.notify('Story deleted', 'success')
      // Check if user still has stories
      if (!storyStore.stories[userId] || storyStore.stories[userId].length === 0) {
        close()
      } else {
        // Move to next available story or current if it was first
        if (storyStore.currentStoryIndex >= storyStore.stories[userId].length) {
          storyStore.currentStoryIndex = Math.max(0, storyStore.stories[userId].length - 1)
        }
      }
    } catch (err) {
      console.error('Delete failed:', err)
      notificationStore.notify('Failed to delete story', 'error')
    }
  }
}

const close = () => {
  resetProgress()
  storyStore.closeStoryViewer()
}

const getMediaUrl = (path) => {
  if (!path) return ''
  if (path.startsWith('http')) return path
  return `${import.meta.env.VITE_BACKEND_URL}/storage/${path}`
}

const getAvatarUrl = (path) => {
  if (!path) return 'https://ui-avatars.com/api/?name=User&background=random'
  if (path.startsWith('http')) return path
  return `${import.meta.env.VITE_BACKEND_URL}/storage/${path}`
}

const formatTime = (date) => {
  if (!date) return ''
  const diff = Math.floor((Date.now() - new Date(date).getTime()) / 1000)
  if (diff < 60) return 'Just now'
  if (diff < 3600) return `${Math.floor(diff / 60)}m`
  if (diff < 86400) return `${Math.floor(diff / 3600)}h`
  return `${Math.floor(diff / 86400)}d`
}

onBeforeUnmount(() => {
  resetProgress()
})
</script>
