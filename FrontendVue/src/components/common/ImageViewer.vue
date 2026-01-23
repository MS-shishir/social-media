<template>
  <div class="fixed inset-0 z-[100] bg-black/90 flex items-center justify-center fade-in backdrop-blur-sm select-none" @click.self="$emit('close')">
    <button 
      @click="$emit('close')" 
      class="absolute top-4 right-4 text-white/70 hover:text-white transition-colors z-50 p-2 bg-black/20 rounded-full hover:bg-white/20"
    >
      <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
      </svg>
    </button>
    
    <div 
      class="w-full h-full flex items-center justify-center relative p-4 cursor-grab active:cursor-grabbing"
      @mousedown="startDrag"
      @mousemove="onDrag"
      @mouseup="endDrag"
      @mouseleave="endDrag"
      @touchstart="startDrag"
      @touchmove="onDrag"
      @touchend="endDrag"
    >
      <video
        v-if="isVideo(currentSrc)"
        :key="`video-${currentIndex}`"
        :src="currentSrc"
        class="max-w-full max-h-[90vh] rounded-md shadow-2xl"
        :style="{ transform: `translateX(${dragOffset}px) scale(${1 - Math.abs(dragOffset)/1000})` }"
        controls
        autoplay
        playsinline
        draggable="false"
        @click.stop
      ></video>
      <img 
        v-else
        :key="`img-${currentIndex}`"
        :src="currentSrc" 
        class="max-w-full max-h-[90vh] object-contain rounded-md shadow-2xl" 
        :class="{ 'transition-transform duration-200': !isDragging }"
        :style="{ transform: `translateX(${dragOffset}px) scale(${1 - Math.abs(dragOffset)/1000})` }"
        draggable="false"
      />

      <!-- Pagination Dots -->
      <div v-if="images.length > 1" class="absolute bottom-4 flex gap-2">
         <div 
            v-for="(img, i) in images" 
            :key="i"
            class="w-2 h-2 rounded-full transition-colors"
            @click.stop="currentIndex = i"
            :class="i === currentIndex ? 'bg-white' : 'bg-white/30'"
            style="cursor: pointer;"
         ></div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'

const props = defineProps({
  images: {
    type: Array,
    required: true
  },
  initialIndex: {
    type: Number,
    default: 0
  }
})

const emit = defineEmits(['close'])

const currentIndex = ref(props.initialIndex)
const dragOffset = ref(0)
const isDragging = ref(false)
let startX = 0

const currentSrc = computed(() => {
   if (typeof props.images === 'string') return props.images
   return props.images[currentIndex.value]
})

const isVideo = (url) => {
    if (!url) return false
    const u = url.toLowerCase()
    return u.endsWith('.mp4') || u.endsWith('.webm') || u.endsWith('.ogg') || u.endsWith('.mov')
}

const next = () => {
    if (currentIndex.value < props.images.length - 1) {
        currentIndex.value++
    } else {
        currentIndex.value = 0 // Loop
    }
}

const prev = () => {
    if (currentIndex.value > 0) {
        currentIndex.value--
    } else {
        currentIndex.value = props.images.length - 1 // Loop
    }
}

const startDrag = (e) => {
   // Don't drag if clicking controls on video
   if (e.target.tagName === 'VIDEO') return
   
   isDragging.value = true
   startX = e.type.includes('mouse') ? e.clientX : e.touches[0].clientX
}

const onDrag = (e) => {
   if (!isDragging.value) return
   
   const currentX = e.type.includes('mouse') ? e.clientX : e.touches[0].clientX
   dragOffset.value = currentX - startX
}

const endDrag = () => {
   if (!isDragging.value) return
   isDragging.value = false
   
   const threshold = 50 // px to trigger switch
   if (dragOffset.value < -threshold) {
       next()
   } else if (dragOffset.value > threshold) {
       prev()
   }
   
   dragOffset.value = 0
}

const handleKey = (e) => {
   if (e.key === 'Escape') emit('close')
   if (e.key === 'ArrowRight') next()
   if (e.key === 'ArrowLeft') prev()
}

onMounted(() => {
   window.addEventListener('keydown', handleKey)
})

onUnmounted(() => {
   window.removeEventListener('keydown', handleKey)
})
</script>

<style scoped>
.fade-in {
  animation: fadeIn 0.2s ease-out;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}
</style>
