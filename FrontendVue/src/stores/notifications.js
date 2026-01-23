import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../services/api'
import { useAuthStore } from './auth'

export const useNotificationStore = defineStore('notifications', () => {
    const notifications = ref([])
    const unreadCount = ref(0)
    const loading = ref(false)

    // Fetch notifications from API
    const fetchNotifications = async (limit = 20) => {
        loading.value = true
        try {
            const response = await api.get('/notifications', { params: { limit } })
            notifications.value = response.data.notifications.data || []
            unreadCount.value = response.data.unread_count || 0
        } catch (error) {
            console.error('Failed to fetch notifications:', error)
        } finally {
            loading.value = false
        }
    }

    // Add a new notification (from real-time event)
    const addNotification = (notification) => {
        // Check if notification already exists (avoid duplicates)
        const exists = notifications.value.find(n => n.id === notification.id)
        if (!exists) {
            notifications.value.unshift(notification)
            if (!notification.read_status) {
                unreadCount.value++
            }
        }
    }

    // Update existing notification (for aggregation)
    const updateNotification = (notification) => {
        const index = notifications.value.findIndex(n => n.id === notification.id)
        if (index !== -1) {
            notifications.value[index] = notification
        } else {
            addNotification(notification)
        }
    }

    // Mark as read
    const markAsRead = async (notificationId = null) => {
        try {
            const payload = notificationId ? { id: notificationId } : {}
            const response = await api.post('/notifications/mark-read', payload)
            
            if (notificationId) {
                const notification = notifications.value.find(n => n.id === notificationId)
                if (notification) {
                    notification.read_status = true
                }
            } else {
                notifications.value.forEach(n => n.read_status = true)
            }
            
            unreadCount.value = response.data.unread_count || 0
        } catch (error) {
            console.error('Failed to mark as read:', error)
        }
    }

    // Delete notification
    const deleteNotification = async (notificationId) => {
        try {
            await api.delete(`/notifications/${notificationId}`)
            const index = notifications.value.findIndex(n => n.id === notificationId)
            if (index !== -1) {
                const wasUnread = !notifications.value[index].read_status
                notifications.value.splice(index, 1)
                if (wasUnread) {
                    unreadCount.value = Math.max(0, unreadCount.value - 1)
                }
            }
        } catch (error) {
            console.error('Failed to delete notification:', error)
        }
    }

    const playNotificationSound = () => {
        const audio = new Audio('/sounds/notification.mp3')
        audio.play().catch(e => console.warn('Sound play blocked by browser:', e))
    }

    // Subscribe to real-time notifications
    const subscribeToNotifications = (userId) => {
        if (typeof window !== 'undefined' && window.Echo) {
            window.Echo.private(`user.${userId}.notifications`)
                .listen('.notification.received', (e) => {
                    const newNotification = e.notification
                    if (e.actors_data) {
                        newNotification.actors_data = e.actors_data
                    }
                    updateNotification(newNotification)
                    playNotificationSound()
                })
        }
    }

    const init = () => {
        const authStore = useAuthStore();
        if (authStore.user?.id) {
            subscribeToNotifications(authStore.user.id);
        }
    };

    // Unsubscribe
    const unsubscribeFromNotifications = (userId) => {
        if (typeof window !== 'undefined' && window.Echo) {
            window.Echo.leave(`user.${userId}.notifications`)
        }
    }

    return {
        notifications,
        unreadCount,
        loading,
        fetchNotifications,
        addNotification,
        updateNotification,
        markAsRead,
        deleteNotification,
        init,
        subscribeToNotifications,
        unsubscribeFromNotifications
    }
})
