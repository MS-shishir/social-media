<template>
  <div v-if="uploadingPosts && uploadingPosts.length > 0" class="mb-4 space-y-2">
    <div 
      v-for="post in uploadingPosts" 
      :key="post.id" 
      class="relative overflow-hidden bg-white dark:bg-[#1C1C1E] rounded-2xl border border-gray-100 dark:border-white/5 shadow-sm p-3 animate-fade-in"
    >
      <div class="flex items-center gap-3">
        <!-- Thumbnail -->
        <div class="w-12 h-12 rounded-lg bg-gray-100 dark:bg-white/5 overflow-hidden flex-shrink-0 border border-gray-200 dark:border-white/10 relative">
          <template v-if="post.images && post.images.length > 0">
            <video 
              v-if="isVideo(post.images[0])" 
              :src="getMediaUrl(post.images[0])" 
              class="w-full h-full object-cover"
            ></video>
            <img 
              v-else 
              :src="getMediaUrl(post.images[0])" 
              class="w-full h-full object-cover"
              @error="(e) => e.target.style.display = 'none'"
            />
            <!-- Video Overlay Icon -->
            <div v-if="isVideo(post.images[0])" class="absolute inset-0 flex items-center justify-center bg-black/30">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 24 24">
                <path d="M8 5v14l11-7z" />
              </svg>
            </div>
          </template>
          <div v-else class="w-full h-full flex items-center justify-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7" />
            </svg>
          </div>
        </div>

        <!-- Content Info -->
        <div class="flex-1 min-w-0">
          <div class="flex items-center justify-between mb-1">
            <p class="text-[13px] font-bold text-gray-900 dark:text-gray-100 truncate pr-4">
              {{ post.content || 'Uploading media...' }}
            </p>
            <span class="text-[11px] font-bold" :class="post.status === 'error' ? 'text-red-500' : 'text-primary'">
              {{ post.status === 'error' ? 'Upload failed' : `${post.progress}%` }}
            </span>
          </div>

          <!-- Progress Bar -->
          <div class="h-1.5 w-full bg-gray-100 dark:bg-white/5 rounded-full overflow-hidden">
            <div 
              class="h-full transition-all duration-300 ease-out"
              :class="post.status === 'error' ? 'bg-red-500' : 'bg-primary shadow-[0_0_8px_rgba(59,130,246,0.5)]'"
              :style="{ width: `${post.status === 'error' ? 100 : post.progress}%` }"
            ></div>
          </div>
        </div>

        <!-- Actions (Retry/Dismiss) -->
        <div class="flex items-center gap-1 ml-2">
            <button 
                v-if="post.status === 'error'"
                @click="postStore.removeUploadingPost(post.id)"
                class="p-1.5 hover:bg-gray-100 dark:hover:bg-white/5 rounded-lg text-gray-500 transition-colors"
                title="Dismiss"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
            <div v-else class="w-4 h-4 flex items-center justify-center">
                 <div v-if="post.progress < 100" class="w-3 h-3 border-2 border-primary border-t-transparent rounded-full animate-spin"></div>
            </div>
        </div>
      </div>
      
      <!-- Error Message -->
      <p v-if="post.status === 'error'" class="text-[10px] text-red-500 font-medium mt-2 ml-[52px]">
        Something went wrong. Please check your connection and try again.
      </p>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { usePostStore } from '../../stores/post'

const postStore = usePostStore()
const uploadingPosts = computed(() => postStore.uploadingPosts)

const isVideo = (media) => {
  if (typeof media === 'string') {
    return media.startsWith('data:video') || media.match(/\.(mp4|webm|ogg|mov)$/i)
  }
  if (media instanceof File) {
    return media.type.startsWith('video/')
  }
  return false
}

const getMediaUrl = (media) => {
  if (!media) return ''
  if (typeof media === 'string') return media
  if (media instanceof File) {
    return URL.createObjectURL(media)
  }
  return ''
}
</script>

<style scoped>
.animate-fade-in {
  animation: fadeIn 0.3s ease-out forwards;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(-10px); }
  to { opacity: 1; transform: translateY(0); }
}
</style>
