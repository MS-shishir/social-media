<template>
  <transition-group
    name="toast"
    tag="div"
    class="fixed top-20 right-4 z-[9999] space-y-2"
  >
    <div
      v-for="toast in toasts"
      :key="toast.id"
      class="bg-white dark:bg-dark-secondary shadow-2xl rounded-lg p-4 max-w-sm border border-gray-200 dark:border-dark-hover flex items-start gap-3 cursor-pointer hover:shadow-xl transition"
      @click="handleToastClick(toast)"
    >
      <!-- Avatar -->
      <img 
        :src="toast.avatar || '/default-avatar.png'" 
        class="w-10 h-10 rounded-full object-cover flex-shrink-0"
        alt="Avatar"
      />
      
      <!-- Content -->
      <div class="flex-1 min-w-0">
        <p class="text-sm font-medium dark:text-gray-200" v-html="toast.content"></p>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Just now</p>
      </div>

      <!-- Close button -->
      <button 
        @click.stop="removeToast(toast.id)"
        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 flex-shrink-0"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
        </svg>
      </button>
    </div>
  </transition-group>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useAuthStore } from '../../stores/auth'
import { useRouter } from 'vue-router'

const authStore = useAuthStore()
const router = useRouter()

const toasts = ref([])
let toastId = 0

const addToast = (notification) => {
  const toast = {
    id: ++toastId,
    ...notification,
    avatar: notification.actors_data && notification.actors_data[0]?.avatar
  }
  
  toasts.value.push(toast)
  
  // Auto-remove after 5 seconds
  setTimeout(() => {
    removeToast(toast.id)
  }, 5000)
}

const removeToast = (id) => {
  const index = toasts.value.findIndex(t => t.id === id)
  if (index !== -1) {
    toasts.value.splice(index, 1)
  }
}

const handleToastClick = (toast) => {
  removeToast(toast.id)
  if (toast.post_id) {
    router.push(`/post/${toast.post_id}`)
  }
}

onMounted(() => {
  // Listen for new notifications from Echo
  if (authStore.user?.id) {
    window.Echo?.private(`user.${authStore.user.id}.notifications`)
      .listen('.notification.received', (e) => {
        console.log('Toast notification received:', e.notification)
        addToast(e.notification)
      })
  }
})

onUnmounted(() => {
  if (authStore.user?.id) {
    window.Echo?.leave(`user.${authStore.user.id}.notifications`)
  }
})
</script>

<style scoped>
.toast-enter-active,
.toast-leave-active {
  transition: all 0.3s ease;
}

.toast-enter-from {
  opacity: 0;
  transform: translateX(100px);
}

.toast-leave-to {
  opacity: 0;
  transform: translateX(100px) scale(0.9);
}
</style>
