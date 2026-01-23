<template>
  <div class="fixed inset-0 z-[100] bg-black flex items-center justify-center">
    <!-- Close Button -->
    <button 
      @click="$emit('close')" 
      class="absolute top-4 right-4 z-20 text-white p-2 hover:bg-white/10 rounded-full"
    >
      <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
      </svg>
    </button>

    <!-- Main Content -->
    <div class="relative w-full max-w-md h-full sm:h-[90vh] sm:rounded-xl overflow-hidden bg-gray-900">
      <!-- Progress Bars -->
      <div class="absolute top-0 inset-x-0 z-20 p-2 flex gap-1">
        <div 
          v-for="(s, index) in stories" 
          :key="index"
          class="h-1 flex-1 bg-white/30 rounded-full overflow-hidden"
        >
          <div 
            class="h-full bg-white transition-all duration linear"
            :style="{ width: index === currentIndex ? progress + '%' : (index < currentIndex ? '100%' : '0%') }"
          ></div>
        </div>
      </div>

      <!-- User Info -->
      <div class="absolute top-6 left-4 z-20 flex items-center gap-2">
        <img :src="currentUser.avatar" class="w-8 h-8 rounded-full border border-white/50" />
        <span class="text-white font-semibold text-sm drop-shadow-md">{{ currentUser.name }}</span>
        <span class="text-gray-300 text-xs drop-shadow-md">{{ currentStory.time }}</span>
      </div>

      <!-- Story Image -->
      <img 
        :src="currentStory.image" 
        class="w-full h-full object-cover"
        alt="Story"
      />

      <!-- Navigation Overlays -->
      <div class="absolute inset-0 z-10 flex">
        <div @click="prev" class="w-1/3 h-full"></div>
        <div @click="next" class="w-2/3 h-full"></div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'

const props = defineProps({
  initialStoryIndex: {
    type: Number,
    default: 0
  },
  stories: {
    type: Array,
    required: true
  },
  user: {
     type: Object,
     required: true
  }
})

const emit = defineEmits(['close'])

const currentIndex = ref(props.initialStoryIndex)
const progress = ref(0)
let timer = null
const DURATION = 5000 // 5 seconds per story

const currentStory = computed(() => props.stories[currentIndex.value])
const currentUser = computed(() => props.user)

const startTimer = () => {
  clearInterval(timer)
  progress.value = 0
  const interval = 50 // Update every 50ms
  const step = 100 / (DURATION / interval)
  
  timer = setInterval(() => {
    progress.value += step
    if (progress.value >= 100) {
      next()
    }
  }, interval)
}

const next = () => {
  if (currentIndex.value < props.stories.length - 1) {
    currentIndex.value++
    startTimer()
  } else {
    emit('close')
  }
}

const prev = () => {
  if (currentIndex.value > 0) {
    currentIndex.value--
    startTimer()
  } else {
     // Restart current story or close? Instagram stays on first
     progress.value = 0
     startTimer()
  }
}

onMounted(() => {
  startTimer()
})

onUnmounted(() => {
  clearInterval(timer)
})
</script>
