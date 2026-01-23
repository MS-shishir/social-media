<template>
  <div class="relative group bg-white dark:bg-dark-secondary rounded-lg shadow p-4">
    <div 
      class="flex gap-4 overflow-x-auto overflow-y-hidden select-none cursor-grab active:cursor-grabbing hide-scrollbar" 
      ref="slider"
      @mousedown="startDrag"
      @mousemove="onDrag"
      @mouseup="endDrag"
      @mouseleave="endDrag"
    >
      <!-- Create Story / My Story -->
      <div 
        class="flex flex-col items-center gap-1 cursor-pointer flex-shrink-0 relative" 
        @click.stop="handleClickMyStory"
      >
        <div 
          class="w-16 h-16 rounded-full p-[2px] relative"
          :class="hasMyStory ? 'bg-gradient-to-tr from-yellow-400 via-red-500 to-purple-500' : 'border-2 border-gray-200 dark:border-gray-700'"
        >
          <div class="bg-white dark:bg-dark-secondary p-[2px] rounded-full w-full h-full">
            <img :src="myStory.avatar" alt="User" class="w-full h-full rounded-full object-cover pointer-events-none" />
          </div>
          
          <!-- Plus Icon (Only if no story, or maybe small badge to add more?) Let's show Plus if no story for clear CTA -->
          <div v-if="!hasMyStory" class="absolute bottom-0 right-0 bg-primary w-5 h-5 rounded-full flex items-center justify-center border-2 border-white dark:border-dark-secondary text-white text-xs">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd" d="M10 5a1 1 0 011 1v3h3a1 1 0 110 2h-3v3a1 1 0 11-2 0v-3H6a1 1 0 110-2h3V6a1 1 0 011-1z" clip-rule="evenodd" />
            </svg>
          </div>
        </div>
        <span class="text-xs text-center font-medium text-gray-900 dark:text-gray-100 truncate w-16 pointer-events-none">
          {{ hasMyStory ? 'Your Story' : 'Create Story' }}
        </span>
      </div>

      <!-- Story Items -->
      <div 
        v-for="(user, i) in stories" 
        :key="user.id" 
        class="flex flex-col items-center gap-1 cursor-pointer flex-shrink-0"
        @click="openStory(i)"
      >
        <!-- Gradient Ring -->
        <div class="w-16 h-16 rounded-full p-[2px] bg-gradient-to-tr from-yellow-400 via-red-500 to-purple-500 hover:scale-105 transition-transform duration-200">
          <div class="bg-white dark:bg-dark-secondary p-[2px] rounded-full w-full h-full">
             <img :src="user.avatar" class="w-full h-full rounded-full object-cover pointer-events-none" />
          </div>
        </div>
        <span class="text-xs text-center font-medium text-gray-900 dark:text-gray-100 truncate w-16 pointer-events-none">{{ user.name }}</span>
      </div>
    </div>
    
  </div>

  <!-- Story Viewer Teleport -->
  <Teleport to="body">
    <StoryViewer 
      v-if="isViewerOpen"
      :stories="currentStories"
      :user="currentUser"
      :initialStoryIndex="0"
      @close="closeStory"
    />
    <CreateStory 
      :is-open="isCreateModalOpen"
      @close="isCreateModalOpen = false"
    />
  </Teleport>
</template>

<script setup>
import { ref, computed } from 'vue'
import StoryViewer from './StoryViewer.vue'
import CreateStory from './CreateStory.vue'
import { useStoryStore } from '../../stores/story'

const store = useStoryStore()
const stories = computed(() => store.stories)
const myStory = computed(() => store.myStory)
const hasMyStory = computed(() => myStory.value.stories.length > 0)

const isViewerOpen = ref(false)
const isCreateModalOpen = ref(false)
const currentUser = ref({})
const currentStories = ref([])
const slider = ref(null)

// Drag State
let isDown = false
let startX = 0
let scrollLeft = 0
let isDragging = false

const startDrag = (e) => {
  isDown = true
  isDragging = false
  startX = e.pageX - slider.value.offsetLeft
  scrollLeft = slider.value.scrollLeft
}

const onDrag = (e) => {
  if (!isDown) return
  e.preventDefault()
  const x = e.pageX - slider.value.offsetLeft
  const walk = (x - startX) * 2 // Scroll-fast
  slider.value.scrollLeft = scrollLeft - walk
  if (Math.abs(walk) > 5) isDragging = true
}

const endDrag = () => {
  isDown = false
}

const handleClickMyStory = () => {
  if (isDragging) return
  if (!hasMyStory.value) {
    isCreateModalOpen.value = true
  } else {
    // Open viewer for my story
    currentUser.value = myStory.value
    currentStories.value = myStory.value.stories
    isViewerOpen.value = true
  }
}

const openStory = (index) => {
  if (isDragging) return 
  
  currentUser.value = stories.value[index]
  currentStories.value = stories.value[index].stories
  isViewerOpen.value = true
}

const closeStory = () => {
  isViewerOpen.value = false
}
</script>

<style scoped>
.hide-scrollbar::-webkit-scrollbar {
    display: none;
}
.hide-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
