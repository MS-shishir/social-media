import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { useAuthStore } from './auth'
import api from '../services/api'
import { getImageUrl, formatUserAssets } from '../utils/assets'

export const useUserStore = defineStore('user', () => {
  const authStore = useAuthStore()
  
  // Default images
  const DEFAULT_AVATAR = 'https://ui-avatars.com/api/?name=User&background=1877F2&color=fff&size=150'
  const DEFAULT_COVER = 'https://images.unsplash.com/photo-1557683316-973673baf926?w=1000&h=400&fit=crop'
  
  // Use authenticated user from auth store
  const currentUser = computed(() => {
    if (authStore.user) {
      return formatUserAssets(authStore.user)
    }
    
    // Fallback mock data if not authenticated
    return {
      name: 'Guest User',
      username: 'guest',
      avatar: DEFAULT_AVATAR,
      cover: DEFAULT_COVER,
      bio: 'Welcome to ConnectIn',
      job_title: '',
      friendsCount: 0,
      friends: []
    }
  })

  const friends = ref([])
  const friendRequests = ref([])
  const suggestions = ref([])

  // Friend Actions with Optimistic Updates
  const sendFriendRequest = async (userId) => {
    // Optimistic Update: Remove from suggestions immediately
    const suggestionIndex = suggestions.value.findIndex(u => u.id === userId)
    if (suggestionIndex !== -1) {
       suggestions.value.splice(suggestionIndex, 1)
    }

    try {
      await api.post(`/friends/request/${userId}`)
    } catch (error) {
       console.error('Failed to send request', error)
       fetchSuggestions() // Revert
       throw error
    }
  }

  const acceptFriendRequest = async (userId) => {
    // Optimistic: Move from requests to friends
    const requestIndex = friendRequests.value.findIndex(req => req.sender.id === userId)
    if (requestIndex !== -1) {
       const request = friendRequests.value[requestIndex]
       friendRequests.value.splice(requestIndex, 1)
       
       // Add to friends list (temporarily without full friendship object data from backend, but sufficient for UI)
       //Ideally backend returns the new friend object, but for speed we construct it
       friends.value.push({
          ...request.sender,
          pivot: { status: 'accepted' } 
       })
    }

    try {
      await api.post(`/friends/accept/${userId}`)
      // Background refresh to ensure consistency
      fetchFriends()
    } catch (error) {
       console.error('Failed to accept request', error)
       fetchFriendRequests()
       fetchFriends()
    }
  }

  const rejectFriendRequest = async (userId) => {
    // Optimistic: Remove from requests
    const requestIndex = friendRequests.value.findIndex(req => req.sender.id === userId)
    if (requestIndex !== -1) {
       friendRequests.value.splice(requestIndex, 1)
    }

    try {
      await api.post(`/friends/reject/${userId}`)
    } catch (error) {
       console.error('Failed to reject request', error)
       fetchFriendRequests()
    }
  }
  
  const unfriend = async (userId) => {
     // Optimistic: Remove from friends
     const friendIndex = friends.value.findIndex(f => f.id === userId)
     if (friendIndex !== -1) {
        friends.value.splice(friendIndex, 1)
     }

     try {
        await api.delete(`/friends/${userId}`)
     } catch (error) {
        console.error('Failed to unfriend', error)
        fetchFriends()
     }
  }

  const fetchFriendRequests = async () => {
    try {
      const response = await api.get('/friends/requests')
      friendRequests.value = response.data
    } catch (error) {
       console.warn('API Error (FriendRequests):', error)
       friendRequests.value = []
    }
  }

  // Fetch friends from API
  const fetchFriends = async () => {
    try {
       const response = await api.get('/friends')
       friends.value = response.data
    } catch (error) {
       console.warn('API Error (Friends):', error)
       friends.value = []
    }
  }

  // Real-time listener
  const listenForFriendRequests = (userId) => {
    if (typeof window === 'undefined' || !window.Echo) return;

    try {
      window.Echo.private(`user.${userId}`)
        .listen('.FriendRequestSent', (e) => {
          console.log('Friend request received:', e);
          fetchFriendRequests();
        })
        .listen('.FriendRequestAccepted', (e) => {
          console.log('Friend request accepted:', e);
          fetchFriends();
          fetchFriendRequests(); // Refresh list to remove the request
        });
    } catch (e) {
      console.warn('Echo listener failed for friend requests:', e);
    }
  };

  const stopListening = (userId) => {
    if (typeof window !== 'undefined' && window.Echo) {
      window.Echo.leave(`user.${userId}`);
    }
  };

  const init = () => {
    if (authStore.isAuthenticated) {
      listenForFriendRequests(authStore.user.id);
      // Also fetch other initial data
      fetchFriends();
      fetchSuggestions();
      fetchFriendRequests();
    }
  };

  // Fetch suggestions (recommendations)
  const fetchSuggestions = async () => {
    try {
       const response = await api.get('/recommendations')
       suggestions.value = response.data
    } catch (error) {
       console.warn('API Error (Suggestions):', error)
       suggestions.value = []
    }
  }

  // Fetch current user - now delegates to auth store
  const fetchCurrentUser = async () => {
    try {
      await authStore.fetchUser()
      await fetchFriendRequests()
      await fetchFriends()
      await fetchSuggestions()
    } catch (error) {
      console.warn('Failed to fetch user:', error)
    }
  }

  // Fetch specific user profile
  const fetchUserProfile = async (userIdOrName) => {
    try {
      const response = await api.get(`/users/${userIdOrName}`)
      return formatUserAssets(response.data)
    } catch (error) {
      console.warn('Failed to fetch user profile:', error)
      return null
    }
  }

  const checkFriendshipStatus = async (userId) => {
      try {
        const response = await api.get(`/friends/check/${userId}`)
        return response.data.status
      } catch (error) {
        return 'none'
      }
  }

  return { 
    currentUser, 
    friends, 
    friendRequests, 
    suggestions, 
    fetchFriends, 
    fetchSuggestions,
    fetchCurrentUser,
    sendFriendRequest,
    acceptFriendRequest,
    rejectFriendRequest,
    unfriend,
    fetchFriendRequests,
    checkFriendshipStatus,
    fetchUserProfile,
    listenForFriendRequests,
    stopListening,
    init
  }
})
