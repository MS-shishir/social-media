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
         
         <div v-if="hasMorePages" class="flex justify-center py-4">
            <button 
              @click="loadMore" 
              :disabled="loading"
              class="px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600 disabled:opacity-50"
            >
              {{ loading ? 'Loading...' : 'Load More' }}
            </button>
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

const loadMore = () => {
  if (hasMorePages.value && !loading.value) {
    postStore.fetchPosts(postStore.pagination.currentPage + 1)
  }
}

const showNewPosts = () => {
  postStore.showNewPosts()
}

onMounted(() => {
  postStore.fetchPosts().then(() => {
     postStore.init()
  })
})

onUnmounted(() => {
  postStore.stopListeningForNewPosts()
})
</script>
