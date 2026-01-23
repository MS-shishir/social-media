import { defineStore } from 'pinia'
import { ref } from 'vue'

export const usePresenceStore = defineStore('presence', () => {
  const onlineUsers = ref(new Set())

  const isOnline = (userId) => {
    return onlineUsers.value.has(userId)
  }

  const joinGlobalPresence = () => {
    if (typeof window === 'undefined' || !window.Echo) return
    
    try {
      window.Echo.join('global.presence')
        .here((users) => {
          users.forEach(u => onlineUsers.value.add(u.id))
        })
        .joining((user) => {
          onlineUsers.value.add(user.id)
        })
        .leaving((user) => {
          onlineUsers.value.delete(user.id)
        })
    } catch (e) {
      console.warn('Presence join failed:', e)
    }
  }

  const subscribeToConversationPresence = (conversationId) => {
    // We already have global presence, but we can still use this for specific chat indicators
    // like "Active in this chat" if needed.
  }

  const unsubscribeFromConversationPresence = (conversationId) => {
    if (window.Echo) {
      window.Echo.leave(`presence-chat.${conversationId}`)
    }
  }

  return {
    onlineUsers,
    isOnline,
    isUserOnline: isOnline,
    joinGlobalPresence,
    subscribeToConversationPresence,
    unsubscribeFromConversationPresence
  }
})
