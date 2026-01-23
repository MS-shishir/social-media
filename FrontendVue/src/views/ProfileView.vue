<template>
  <MainLayout>
    <div class="max-w-2xl mx-auto py-6">
      <ProfileSkeleton v-if="loading" />
      <ProfileHeader v-else-if="displayUser" :user="displayUser" @change-tab="handleTabChange" />
      <div v-else class="text-center py-12">User not found.</div>
      
      <!-- Feed / Content -->
      <!-- Feed / Content -->
      <div v-if="displayUser" class="mt-2 space-y-0 border-t border-gray-200 dark:border-gray-800">
         
         <!-- Private Account Message -->
         <div v-if="isPrivate" class="py-16 text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 dark:bg-dark-hover mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-gray-500" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                </svg>
            </div>
            <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-1">This account is private</h3>
            <p class="text-gray-500 text-sm">Follow this account to see their photos and videos.</p>
         </div>

         <!-- Feed -->
         <div v-else>
             <div v-if="postStore.loading" class="space-y-4">
                 <PostSkeleton v-for="i in 3" :key="i" />
             </div>
             <div v-else-if="filteredPosts.length === 0" class="py-12 text-center text-gray-500">
                <p v-if="currentTab === 'reposts'">No reposts yet.</p>
                <p v-else-if="currentTab === 'saved'">No saved posts yet.</p>
                <p v-else-if="currentTab === 'tagged'">No tagged posts yet.</p>
                <p v-else>No posts to show.</p>
             </div>

             <CreatePost v-if="currentTab === 'all' && isCurrentUser" class="border-none mb-4 shadow-none bg-transparent" @created="handlePostCreated" />
             <PostCard 
                v-for="post in filteredPosts" 
                :key="post.id" 
                :post="post" 
                class="mb-4"
             />
         </div>
      </div>
    </div>
  </MainLayout>
</template>

<script setup>
import MainLayout from '../components/layout/MainLayout.vue'
import ProfileHeader from '../components/profile/ProfileHeader.vue'
import ProfileSkeleton from '../components/profile/ProfileSkeleton.vue'
import CreatePost from '../components/feed/CreatePost.vue'
import PostCard from '../components/feed/PostCard.vue'
import PostSkeleton from '../components/feed/PostSkeleton.vue'
import { computed, ref, onMounted, watch, onBeforeUnmount } from 'vue'
import { useUserStore } from '../stores/user'
import { usePostStore } from '../stores/post'
import { useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const userStore = useUserStore()
const postStore = usePostStore()
const authStore = useAuthStore()
const route = useRoute()

const profileUser = ref(null)
const loading = ref(false)
const currentTab = ref('all')
const friendStatus = ref('none')

const handleTabChange = async (tab) => {
   currentTab.value = tab
   const userId = displayUser.value.id
   
   // Guard clauses for private/protected tabs
   if ((tab === 'saved' || tab === 'tagged') && !isCurrentUser.value) {
       // Reset to 'all' if trying to access restricted tabs as non-owner
       currentTab.value = 'all'
       await postStore.fetchUserPosts(userId)
       return
   }

   if (tab === 'reposts') {
       await postStore.fetchUserReposts(userId)
   } else if (tab === 'saved') {
       await postStore.fetchUserSavedPosts(userId)
   } else if (tab === 'tagged') {
       await postStore.fetchUserPrivatePosts(userId)
   } else {
       await postStore.fetchUserPosts(userId)
   }
}

const handlePostCreated = (newPost) => {
    // PostStore handles the update effectively now since we use its state
    // But if we want to ensure it's at the top:
    // postStore.posts.unshift(newPost) is already done in store.createPost if valid
}

const fetchProfile = async () => {
   const username = route.params.username
   if (username) {
      loading.value = true
      // Fetch User
      profileUser.value = await userStore.fetchUserProfile(username)
      
      // Determine Friend Status
      if(profileUser.value && authStore.user && profileUser.value.id !== authStore.user.id) {
          friendStatus.value = await userStore.checkFriendshipStatus(profileUser.value.id)
      } else {
          friendStatus.value = 'none' 
      }
      
      loading.value = false
   } else {
      profileUser.value = null 
      // Ensure we have current user data
      if (!userStore.currentUser) {
          await userStore.fetchCurrentUser()
      }
   }
   
   const targetUser = displayUser.value
   if (targetUser) {
       // Stop listening to previous user if any
       // Ideally we track previous ID, but here we can just ensure we start fresh or rely on store managing subscriptions
       
       // Start listening for real-time posts
       postStore.listenForProfilePosts(targetUser.id)

       // If private and not self and not friend -> don't fetch or handle empty return
       if (isPrivate.value) {
           postStore.posts = []
       } else {
           // Default to 'all' posts
           handleTabChange('all')
       }
   }
}

onBeforeUnmount(() => {
    const targetUser = displayUser.value
    if (targetUser) {
        postStore.stopListeningForProfile(targetUser.id)
    }
})

watch(() => route.params.username, fetchProfile)
onMounted(fetchProfile)

const displayUser = computed(() => profileUser.value || userStore.currentUser)

const isCurrentUser = computed(() => {
    return authStore.user && displayUser.value && authStore.user.id === displayUser.value.id
})

const isPrivate = computed(() => {
    if (!displayUser.value) return false
    if (isCurrentUser.value) return false
    // Check privacy flag
    // Note: Backend JSON should return is_private boolean (cast in model)
    const isPrivateAccount = displayUser.value.is_private
    if (!isPrivateAccount) return false
    
    // If friend, then it's visible
    if (friendStatus.value === 'friends') return false
    
    return true
})

const filteredPosts = computed(() => {
   return postStore.posts
})
</script>

<style scoped>
/* Optional: specific overrides if components have forced bg colors we can't touch via classes */
</style>
