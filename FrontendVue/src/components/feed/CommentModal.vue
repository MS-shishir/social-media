<template>
  <div v-if="isOpen" class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 animate-fade-in" @click.self="$emit('close')">
    <div class="bg-white dark:bg-dark-secondary w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[80vh] animate-scale-up">
      <!-- Header -->
      <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center bg-white dark:bg-dark-secondary sticky top-0 z-10">
         <h3 class="font-bold text-lg text-gray-900 dark:text-gray-100">Comments</h3>
         <button @click="$emit('close')" class="p-2 hover:bg-gray-100 dark:hover:bg-dark-hover rounded-full transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
               <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
         </button>
      </div>

      <!-- Comments List -->
      <div class="flex-1 overflow-y-auto p-4 space-y-4 scrollbar-hide">
         <div v-if="post.comments.length === 0" class="text-center py-8 text-gray-500">
            No comments yet. Be the first to say something!
         </div>
         
         <!-- Render top-level comments only (where parent_id is null) -->
         <div v-else>
            <CommentItem
              v-for="comment in topLevelComments"
              :key="comment.id"
              :comment="comment"
              :post-id="post.id"
              :post-owner-id="post.user_id || post.user?.id"
              :level="0"
              @reply="initiateReply"
              @like="toggleLike"
              @delete="handleDelete"
              @hide="handleHide"
              @edit="handleEdit"
            />
         </div>

         <!-- Skeleton Loader for New Comment -->
         <div v-if="isPosting" class="flex gap-3 animate-pulse">
            <div class="w-8 h-8 bg-gray-200 dark:bg-gray-700 rounded-full flex-shrink-0"></div>
            <div class="flex-1 space-y-2">
               <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-1/3"></div>
               <div class="h-3 bg-gray-200 dark:bg-gray-700 rounded w-3/4"></div>
            </div>
         </div>
       </div>



       <!-- Footer Input -->
      <div class="p-4 border-t border-gray-100 dark:border-gray-700 bg-white dark:bg-dark-secondary sticky bottom-0 z-10 flex flex-col gap-2">
         <div v-if="replyingTo" class="flex justify-between items-center text-xs text-gray-500 px-2">
            <span>Replying to <span class="font-bold text-primary">@{{ replyingTo.user?.name }}</span></span>
            <button @click="cancelReply" class="hover:text-red-500">Cancel</button>
         </div>
         <div class="flex gap-2 items-center">
            <img :src="getAvatarUrl(user?.avatar)" class="w-8 h-8 rounded-full border border-gray-100 dark:border-gray-700 object-cover" />
            <input 
               ref="inputRef"
               v-model="newComment"
               type="text" 
               :placeholder="replyingTo ? 'Write a reply...' : 'Write a comment...'" 
               class="flex-1 bg-gray-100 dark:bg-dark-hover rounded-full px-4 py-2.5 outline-none text-gray-900 dark:text-gray-100 placeholder-gray-500 border border-transparent focus:border-primary/50 transition-all"
               @keyup.enter="submitComment"
            />
            <button 
               @click="submitComment"
               :disabled="!newComment.trim()"
               class="p-2 rounded-full bg-primary text-white disabled:opacity-50 disabled:cursor-not-allowed hover:bg-blue-600 transition-colors flex-shrink-0"
            >
               <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                  <path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z" />
               </svg>
            </button>
         </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, nextTick, computed, watch, onBeforeUnmount } from 'vue'
import { usePostStore } from '../../stores/post'
import { useNotificationStore } from '../../stores/notification'
import { useUserStore } from '../../stores/user'
import CommentItem from './CommentItem.vue'

const props = defineProps({
  isOpen: Boolean,
  post: Object
})

const emit = defineEmits(['close'])

const postStore = usePostStore()
const userStore = useUserStore()
const notificationStore = useNotificationStore()
const user = computed(() => userStore.currentUser)

const newComment = ref('')
const replyingTo = ref(null)
const inputRef = ref(null)

const isPosting = ref(false)

watch(() => props.isOpen, (newVal) => {
  if (newVal && props.post?.id) {
    // PostCard already handles listenForPostEvents
  }
}, { immediate: true })

// Removed duplicate listener - PostCard already handles listenForPostEvents



// Filter to get only top-level comments (no parent_id)
const topLevelComments = computed(() => {
  return props.post.comments.filter(comment => !comment.parent_id)
})

const toggleLike = (comment) => {
   postStore.likeComment(props.post.id, comment.id)
}

const initiateReply = (comment) => {
   replyingTo.value = comment
   nextTick(() => {
      inputRef.value?.focus()
   })
}

const cancelReply = () => {
   replyingTo.value = null
}

const submitComment = () => {
   if (!newComment.value.trim()) return

   const content = newComment.value
   const replyTarget = replyingTo.value
   
   newComment.value = ''
   replyingTo.value = null
   
   isPosting.value = true

   // Use a smaller delay (300ms) for better feel while still showing some status
   setTimeout(() => {
      if (replyTarget) {
         postStore.replyToComment(props.post.id, replyTarget.id, content, user.value)
      } else {
         postStore.addComment(props.post.id, content, user.value)
      }
      isPosting.value = false
   }, 300)
}

const handleDelete = (comment) => {
  postStore.deleteComment(props.post.id, comment.id)
  notificationStore.notify('Comment deleted! ✓', 'success')
}

const handleHide = (comment) => {
  postStore.hideComment(props.post.id, comment.id)
  // Since we toggle, check generic message or new state if possible. 
  // Ideally store should return state, but for now we can assume toggle.
  // Actually, we can check comment.is_hidden after a small delay or assume the action.
  // Better: The store updates the object ref.
  setTimeout(() => {
     const msg = comment.is_hidden ? 'Comment hidden! ✓' : 'Comment unhidden! ✓'
     notificationStore.notify(msg, 'info')
  }, 100)
}

const handleEdit = (data) => {
  postStore.editComment(props.post.id, data.comment.id, data.newText)
  notificationStore.notify('Comment updated! ✓', 'success')
}

const getAvatarUrl = (path) => {
  if (!path) return 'https://ui-avatars.com/api/?name=User&background=1877F2&color=fff'
  if (path.startsWith('http')) return path
  const BACKEND_URL = import.meta.env.VITE_BACKEND_URL || 'http://localhost:8000'
  return `${BACKEND_URL}/storage/${path}`
}
</script>

<style scoped>
</style>
