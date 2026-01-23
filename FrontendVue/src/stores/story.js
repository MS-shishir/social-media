import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../services/api'

export const useStoryStore = defineStore('story', () => {
  const stories = ref({}) // Grouped by user_id
  const currentStoryUserId = ref(null)
  const currentStoryIndex = ref(0)
  const loading = ref(false)

  // Fetch all active stories (grouped by user)
  const fetchStories = async () => {
    loading.value = true
    try {
      const response = await api.get('/stories')
      stories.value = response.data
    } catch (error) {
      console.error('Failed to fetch stories:', error)
      stories.value = {}
    } finally {
      loading.value = false
    }
  }

  // Create a new story
  const createStory = async (formData) => {
    try {
      const response = await api.post('/stories', formData, {
        headers: {
          'Content-Type': 'multipart/form-data'
        }
      })
      
      // Add to local state (avoid duplicates)
      const userId = response.data.story.user_id
      if (!stories.value[userId]) {
        stories.value[userId] = []
      }
      
      const exists = stories.value[userId].some(s => s.id === response.data.story.id)
      if (!exists) {
        stories.value[userId].unshift(response.data.story)
      }
      
      return response.data.story
    } catch (error) {
      console.error('Failed to create story:', error)
      throw error
    }
  }

  // Record a view on a story
  const recordView = async (storyId) => {
    try {
      await api.post(`/stories/${storyId}/view`)
      
      // Update local state to mark as viewed
      for (const userId in stories.value) {
        const story = stories.value[userId].find(s => s.id === storyId)
        if (story) {
          story.is_viewed = true
          break
        }
      }
    } catch (error) {
      console.error('Failed to record view:', error)
    }
  }

  // Delete a story
  const deleteStory = async (storyId, userId) => {
    try {
      await api.delete(`/stories/${storyId}`)
      
      // Remove from local state
      if (stories.value[userId]) {
        stories.value[userId] = stories.value[userId].filter(s => s.id !== storyId)
      }
    } catch (error) {
      console.error('Failed to delete story:', error)
      throw error
    }
  }

  // Navigation
  const openStoryViewer = (userId, index = 0) => {
    currentStoryUserId.value = userId
    currentStoryIndex.value = index
  }

  const closeStoryViewer = () => {
    currentStoryUserId.value = null
    currentStoryIndex.value = 0
  }

  const nextStory = () => {
    const userStories = stories.value[currentStoryUserId.value]
    if (!userStories) return

    if (currentStoryIndex.value < userStories.length - 1) {
      currentStoryIndex.value++
    } else {
      // Move to next user's stories
      const userIds = Object.keys(stories.value)
      const currentUserIndex = userIds.indexOf(String(currentStoryUserId.value))
      
      if (currentUserIndex !== -1 && currentUserIndex < userIds.length - 1) {
        currentStoryUserId.value = parseInt(userIds[currentUserIndex + 1])
        currentStoryIndex.value = 0
      } else {
        closeStoryViewer() // No more stories
      }
    }
  }

  const prevStory = () => {
    if (currentStoryIndex.value > 0) {
      currentStoryIndex.value--
    } else {
      // Move to previous user's stories
      const userIds = Object.keys(stories.value)
      const currentUserIndex = userIds.indexOf(String(currentStoryUserId.value))
      
      if (currentUserIndex > 0) {
        const prevUserId = parseInt(userIds[currentUserIndex - 1])
        currentStoryUserId.value = prevUserId
        currentStoryIndex.value = stories.value[prevUserId].length - 1
      }
    }
  }

  // Real-time listener
  const listenForNewStories = () => {
    if (typeof window === 'undefined' || !window.Echo) return

    try {
      window.Echo.channel('stories')
        .listen('StoryCreated', (e) => {
          const userId = e.story.user_id
          if (!stories.value[userId]) {
            stories.value[userId] = []
          }
          
          const exists = stories.value[userId].some(s => s.id === e.story.id)
          if (!exists) {
            stories.value[userId].unshift(e.story)
          }
        })
    } catch (e) {
      // Slient fail
    }
  }

  const stopListening = () => {
    if (typeof window !== 'undefined' && window.Echo) {
      window.Echo.leave('stories')
    }
  }

  // Computed
  const currentStory = computed(() => {
    if (!currentStoryUserId.value) return null
    const userStories = stories.value[currentStoryUserId.value]
    return userStories ? userStories[currentStoryIndex.value] : null
  })

  const hasStories = computed(() => {
    return Object.keys(stories.value).length > 0
  })

  return {
    stories,
    loading,
    currentStoryUserId,
    currentStoryIndex,
    currentStory,
    hasStories,
    fetchStories,
    createStory,
    recordView,
    deleteStory,
    openStoryViewer,
    closeStoryViewer,
    nextStory,
    prevStory,
    listenForNewStories,
    stopListening
  }
})
