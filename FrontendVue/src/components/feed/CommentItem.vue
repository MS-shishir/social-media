<template>
  <div class="comment-wrapper">
    <!-- Main Comment -->
    <div class="flex gap-3">
      <!-- Hidden State -->
      <div v-if="comment.is_hidden" class="flex-1 p-3 bg-gray-50 dark:bg-dark-hover rounded-xl flex items-center justify-between group">
        <span class="text-sm text-gray-500 italic">This comment has been hidden.</span>
        <button 
          v-if="isPostOwner"
          @click="$emit('hide', comment)" 
          class="text-sm font-semibold text-primary hover:underline hover:text-blue-600"
        >
          Unhide
        </button>
      </div>

      <!-- Visible State -->
      <template v-else>
        <!-- Avatar -->
        <div class="flex-shrink-0">
          <img 
            :src="getAvatarUrl(comment.user?.avatar)" 
            :class="avatarSize" 
            class="rounded-full border border-gray-200 dark:border-gray-700 object-cover" 
          />
        </div>

        <!-- Comment Content -->
        <div class="flex-1 min-w-0 group">
          <!-- Edit Mode Overlay (Click outside to save) -->
          <div v-if="isEditing" class="fixed inset-0 z-[90]" @click="saveEdit"></div>
          
          <!-- Comment Bubble with Menu Button -->
          <div class="flex items-start gap-1">
            <!-- Edit Mode -->
            <div v-if="isEditing" class="flex-1 relative z-[91]">
              <input 
                ref="editInputRef"
                v-model="editText"
                type="text"
                class="w-full bg-gray-100 dark:bg-dark-hover rounded-2xl px-4 py-2 outline-none text-gray-900 dark:text-gray-100 border-2 border-primary focus:border-primary"
                @keyup.enter="saveEdit"
                @keyup.esc="cancelEdit"
              />
            </div>
            
            <!-- Normal Comment Display -->
            <div v-else class="comment-bubble bg-gray-100 dark:bg-dark-hover rounded-2xl px-4 py-2 inline-block max-w-full shadow-sm">
              <h4 :class="nameSize" class="font-bold text-gray-900 dark:text-gray-100">
                {{ comment.user?.name || 'User' }}
              </h4>
              <p :class="textSize" class="text-gray-800 dark:text-gray-200 break-words">
                {{ comment.text || comment.content }}
              </p>
            </div>
            
            <!-- 3-Dot Menu Button (next to comment) -->
            <button 
              @click.stop="toggleMenu"
              class="p-1 rounded-full hover:bg-gray-200 dark:hover:bg-gray-700 opacity-0 group-hover:opacity-100 transition-opacity flex-shrink-0 mt-1"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-500 dark:text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z" />
              </svg>
            </button>
          </div>
          
          <!-- Action Buttons -->
          <div :class="actionSize" class="flex gap-4 mt-1 ml-2 text-gray-500 dark:text-gray-400 font-semibold items-center">
            <span class="text-gray-500 dark:text-gray-400">{{ formatTimeAgo(comment.created_at) }}</span>
            
            <button 
              @click.stop="handleLike" 
              class="p-1.5 rounded-full hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors group flex items-center gap-1"
              :class="{'text-red-500': comment.isLiked}"
            >
              <svg 
                xmlns="http://www.w3.org/2000/svg" 
                class="h-4 w-4 transition-colors"
                :class="comment.isLiked ? 'text-red-500' : 'text-gray-400 group-hover:text-red-500'"
                :fill="comment.isLiked ? 'currentColor' : 'none'"
                viewBox="0 0 24 24" 
                :stroke="comment.isLiked ? 'none' : 'currentColor'"
                stroke-width="2"
              >
                 <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
              </svg>
              <span v-if="comment.likes > 0" class="text-xs font-semibold text-gray-500 dark:text-gray-400">{{ comment.likes }}</span>
            </button>
            
            <button @click.stop="handleReply" class="hover:text-gray-900 dark:hover:text-gray-100 transition-colors">
              Reply
            </button>
          </div>
        </div>
      </template>
    </div>

    <!-- Comment Action Menu -->
    <Teleport to="body">
      <div v-if="isMenuOpen" class="fixed inset-0 z-[100] bg-black/60 backdrop-blur-[1px] flex justify-center items-end md:items-center p-4 md:p-0" @click.self="isMenuOpen = false">
        <div class="w-full md:w-80 flex flex-col gap-2 animate-slide-up md:animate-scale-up">
          <!-- Actions Group -->
          <div class="bg-white dark:bg-dark-secondary rounded-xl overflow-hidden shadow-2xl">
            <button v-if="isCommentOwner" class="w-full p-4 text-left font-bold text-[0.95rem] border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors flex items-center gap-3 text-gray-900 dark:text-gray-100" @click="handleEdit">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
              </svg>
              Edit Comment
            </button>
            <button v-if="isPostOwner" class="w-full p-4 text-left font-bold text-[0.95rem] border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors flex items-center gap-3 text-gray-900 dark:text-gray-100" @click="handleHide">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-900 dark:text-gray-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
              </svg>
              {{ comment.is_hidden ? 'Unhide Comment' : 'Hide Comment' }}
            </button>
            <button v-if="isCommentOwner" class="w-full p-4 text-left font-bold text-[0.95rem] hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors flex items-center gap-3 text-red-500" @click="handleDelete">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
              </svg>
              Delete
            </button>
          </div>
          
          <!-- Cancel Button (Mobile) -->
          <div class="bg-white dark:bg-dark-secondary rounded-xl md:hidden shadow-sm">
            <button class="w-full p-4 text-center font-bold text-[0.95rem] hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors" @click="isMenuOpen = false">Cancel</button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Nested Replies with Thread Line -->
    <div v-if="hasReplies" class="replies-container relative mt-3 ml-11">
      <!-- Vertical Thread Line -->
      <div 
        class="thread-line absolute w-0.5 bg-gray-300 dark:bg-gray-600 rounded-full"
        :style="{ 
          left: '-28px',
          top: '-48px',
          bottom: '12px'
        }"
      ></div>
      
      <!-- See More Replies Toggle -->
      <button 
        v-if="hasReplies && !showReplies" 
        @click="showReplies = true"
        class="flex items-center gap-1 mt-2  mb-2 mx-4 text-xs font-medium text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300 transition-colors"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
        </svg>
        {{ comment.replies.length }} {{ comment.replies.length === 1 ? ' View reply' : 'View replies' }} 
      </button>
      
      <!-- Each Reply -->
      <div v-if="showReplies">
        <div 
          v-for="(reply, index) in comment.replies" 
          :key="reply.id"
          class="reply-item relative"
          :class="{ 'mt-3': index > 0 }"
        >
          <!-- Horizontal Connector -->
          <div 
            class="connector absolute w-6 h-0.5 bg-gray-300 dark:bg-gray-600 rounded-full"
            :style="{ 
              left: '-28px',
              top: '20px'
            }"
          ></div>
          
          <!-- Nested Comment Component -->
          <CommentItem
            :comment="reply"
            :post-id="postId"
            :post-owner-id="postOwnerId"
            :level="level + 1"
            @like="$emit('like', $event)"
            @reply="$emit('reply', $event)"
            @delete="$emit('delete', $event)"
            @edit="$emit('edit', $event)"
            @hide="$emit('hide', $event)"
          />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, nextTick } from 'vue'

const props = defineProps({
  comment: {
    type: Object,
    required: true
  },
  postId: {
    type: [Number, String],
    required: true
  },
  level: {
    type: Number,
    default: 0
  },
  postOwnerId: {
    type: Number,
    required: true
  }
})

// Debug logging
import { onMounted } from 'vue'
onMounted(() => {
   if (props.comment.replies && props.comment.replies.length > 0) {
      // console.log(`Comment ${props.comment.id} has ${props.comment.replies.length} replies:`, props.comment.replies)
   }
})

const emit = defineEmits(['reply', 'like', 'delete', 'hide', 'edit'])

// Toggle state for showing/hiding replies
const showReplies = ref(false)

import { useUserStore } from '../../stores/user'
const userStore = useUserStore()
const currentUser = computed(() => userStore.currentUser)

const isCommentOwner = computed(() => {
   return currentUser.value?.id == props.comment.user_id || currentUser.value?.id == props.comment.user?.id
})

const isPostOwner = computed(() => {
   return currentUser.value?.id == props.postOwnerId
})

// Menu state
const isMenuOpen = ref(false)

// Edit mode state
const isEditing = ref(false)
const editText = ref('')
const editInputRef = ref(null)

// Handler functions
const toggleMenu = () => {
  isMenuOpen.value = !isMenuOpen.value
}

const handleLike = () => {
  emit('like', props.comment)
}

const handleReply = () => {
  emit('reply', props.comment)
}

const handleEdit = () => {
  isEditing.value = true
  editText.value = props.comment.content || props.comment.text
  isMenuOpen.value = false
  
  // Focus input after DOM update
  nextTick(() => {
    editInputRef.value?.focus()
  })
}

const saveEdit = () => {
  if (!editText.value.trim()) {
    // If empty, just cancel
    cancelEdit()
    return
  }
  
  emit('edit', {
    comment: props.comment,
    newText: editText.value
  })
  
  // Close edit mode
  isEditing.value = false
  editText.value = ''
}

const cancelEdit = () => {
  isEditing.value = false
  editText.value = ''
}

const handleDelete = () => {
  emit('delete', props.comment)
  isMenuOpen.value = false
}

const handleHide = () => {
  emit('hide', props.comment)
  isMenuOpen.value = false
}

// Responsive sizing based on nesting level
const avatarSize = computed(() => {
  if (props.level === 0) return 'w-8 h-8'
  if (props.level === 1) return 'w-7 h-7'
  return 'w-6 h-6'
})

const nameSize = computed(() => {
  if (props.level === 0) return 'text-sm'
  return 'text-xs'
})

const textSize = computed(() => {
  if (props.level === 0) return 'text-[0.95rem]'
  if (props.level === 1) return 'text-sm'
  return 'text-xs'
})

const actionSize = computed(() => {
  if (props.level === 0) return 'text-xs'
  return 'text-[10px]'
})

const iconSize = computed(() => {
  if (props.level === 0) return 'h-4 w-4'
  return 'h-3.5 w-3.5'
})

const hasReplies = computed(() => {
  return props.comment.replies && props.comment.replies.length > 0
})

const getAvatarUrl = (path) => {
  if (!path) return 'https://ui-avatars.com/api/?name=User&background=1877F2&color=fff'
  if (path.startsWith('http')) return path
  const BACKEND_URL = import.meta.env.VITE_BACKEND_URL || 'http://localhost:8000'
  return `${BACKEND_URL}/storage/${path}`
}

const formatTimeAgo = (date) => {
  if (!date) return 'Just now'
  
  const now = new Date()
  const commentDate = new Date(date)
  const diffInSeconds = Math.floor((now - commentDate) / 1000)
  
  if (diffInSeconds < 60) return 'Just now'
  
  const diffInMinutes = Math.floor(diffInSeconds / 60)
  if (diffInMinutes < 60) return `${diffInMinutes}m`
  
  const diffInHours = Math.floor(diffInMinutes / 60)
  if (diffInHours < 24) return `${diffInHours}h`
  
  const diffInDays = Math.floor(diffInHours / 24)
  if (diffInDays < 7) return `${diffInDays}d`
  
  return commentDate.toLocaleDateString()
}
</script>
