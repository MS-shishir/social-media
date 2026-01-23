<template>
  <div class="min-h-screen bg-light dark:bg-dark text-gray-900 dark:text-gray-100 font-sans transition-colors duration-300">
    <!-- Router View for Page Content -->
    <router-view v-slot="{ Component }">
      <transition name="fade" mode="out-in">
        <component :is="Component" />
      </transition>
    </router-view>

    <!-- Global Premium Alert -->
    <PremiumAlert 
      :show="notificationStore.show"
      :message="notificationStore.message"
      :type="notificationStore.type"
      :duration="notificationStore.duration"
      @close="notificationStore.close"
    />

    <!-- Global Notification Toast -->
    <NotificationToast />

    <!-- Chat Messenger -->
    <FloatingChat v-if="authStore.isAuthenticated" />

    <!-- Call System -->
    <CallModal v-if="authStore.isAuthenticated" />
  </div>
</template>

<script setup>
import { watch, onMounted } from 'vue'
import { useAuthStore } from './stores/auth'
import { useChatStore } from './stores/chat'
import { useThemeStore } from './stores/theme'
import { usePresenceStore } from './stores/presence'
import { useNotificationStore } from './stores/notification'
import { useNotificationStore as useNotificationsStore } from './stores/notifications'
import { usePostStore } from './stores/post'
import { useUserStore } from './stores/user'
import { useCallStore } from './stores/call'
import FloatingChat from './components/common/FloatingChat.vue'
import CallModal from './components/chat/CallModal.vue'
import PremiumAlert from './components/common/PremiumAlert.vue'
import NotificationToast from './components/layout/NotificationToast.vue'

const authStore = useAuthStore()
const chatStore = useChatStore()
const themeStore = useThemeStore()
const presenceStore = usePresenceStore()
const notificationStore = useNotificationStore()
const notificationsStore = useNotificationsStore()
const postStore = usePostStore()
const userStore = useUserStore()
const callStore = useCallStore()

onMounted(() => {
    themeStore.initTheme()
})

watch(() => authStore.isAuthenticated, async (isAuth) => {
    if (isAuth) {
        await Promise.all([
          chatStore.init(),
          notificationsStore.init(),
          postStore.init(),
          userStore.init(),
          callStore.init()
        ])
        if (typeof window !== 'undefined' && window.Echo) {
            presenceStore.joinGlobalPresence()
        }
    }
}, { immediate: true })
</script>

<style>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
