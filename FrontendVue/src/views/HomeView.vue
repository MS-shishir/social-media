<template>
  <MainLayout>
    <div class="space-y-4">
      <StoryBar @create-story="isCreateStoryOpen = true" />
      <CreatePost />
      <PostUploadStatus />
      
      <div v-if="loading && posts.length === 0" class="space-y-4">
        <PostSkeleton v-for="i in 3" :key="i" />
      </div>
      <template v-else>
         <!-- New Posts Pill -->
         <div v-if="hasNewPosts" class="sticky top-20 z-30 flex justify-center mb-4 transition-all duration-300 animate-bounce">
            <button 
              @click="showNewPosts" 
              class="flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-full shadow-lg hover:bg-blue-600 transition-colors font-semibold text-sm cursor-pointer"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 01-1.414 1.414L11 7.414V15a1 1 0 11-2 0V7.414L6.707 9.707a1 1 0 01-1.414 0z" clip-rule="evenodd" />
              </svg>
              New Posts
            </button>
         </div>

         <PostCard v-for="post in posts" :key="post.id" :post="post" />
         
         <!-- Infinite Scroll Sentinel -->
         <div ref="sentinel" class="flex justify-center py-6">
            <!-- Loading Spinner (shown while fetching more pages) -->
            <div v-if="loading && posts.length > 0" class="flex items-center gap-2 text-gray-400 text-sm">
               <svg class="animate-spin h-5 w-5 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
               </svg>
               <span>Loading more posts...</span>
            </div>
            <!-- End of feed message -->
            <div v-else-if="!hasMorePages && posts.length > 0" class="text-gray-400 text-sm py-2">
               You're all caught up! 🎉
            </div>
         </div>
      </template>
    </div>

    <!-- Story Viewer -->
    <StoryViewer />
    
    <!-- Create Story Modal -->
    <CreateStoryModal :isOpen="isCreateStoryOpen" @close="isCreateStoryOpen = false" />
  </MainLayout>
</template>

<script setup>
import MainLayout from '../components/layout/MainLayout.vue'
import StoryBar from '../components/story/StoryBar.vue'
import StoryViewer from '../components/story/StoryViewer.vue'
import CreateStoryModal from '../components/story/CreateStoryModal.vue'
import CreatePost from '../components/feed/CreatePost.vue'
import PostUploadStatus from '../components/feed/PostUploadStatus.vue'
import PostCard from '../components/feed/PostCard.vue'
import PostSkeleton from '../components/feed/PostSkeleton.vue'
import { onMounted, onUnmounted, computed, ref } from 'vue'
import { usePostStore } from '../stores/post'

const isCreateStoryOpen = ref(false)

const postStore = usePostStore()
const posts = computed(() => postStore.posts)
const loading = computed(() => postStore.loading)
const hasMorePages = computed(() => postStore.pagination.currentPage < postStore.pagination.lastPage)
const hasNewPosts = computed(() => postStore.hasNewPosts)

const sentinel = ref(null)
let observer = null

const loadMore = () => {
  if (hasMorePages.value && !loading.value) {
    postStore.fetchPosts(postStore.pagination.currentPage + 1)
  }
}

const showNewPosts = () => {
  postStore.showNewPosts()
}

const setupIntersectionObserver = () => {
  if (!sentinel.value) return

  observer = new IntersectionObserver(
    (entries) => {
      const entry = entries[0]
      if (entry.isIntersecting) {
        loadMore()
      }
    },
    {
      root: null,
      rootMargin: '200px',
      threshold: 0,
    }
  )

  observer.observe(sentinel.value)
}

onMounted(() => {
  // Start real-time listener immediately, fetch posts in parallel
  postStore.init()
  postStore.fetchPosts().then(() => {
    setupIntersectionObserver()
  })
})

onUnmounted(() => {
  postStore.stopListeningForNewPosts()
  if (observer) {
    observer.disconnect()
    observer = null
  }
})
</script>
