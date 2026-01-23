<template>
  <Teleport to="body">
    <Transition name="social-pill">
      <div v-if="show" class="fixed top-8 left-1/2 -translate-x-1/2 z-[9999] pointer-events-none">
        <div class="flex items-center gap-3 px-5 py-2.5 rounded-full shadow-[0_8px_32px_rgba(0,0,0,0.4)] border backdrop-blur-2xl pointer-events-auto transition-all duration-300"
          :class="containerClasses">
          
          <!-- Animated Icon Section -->
          <div class="flex-shrink-0 w-6 h-6 flex items-center justify-center">
            <svg v-if="type === 'success'" viewBox="0 0 24 24" class="w-full h-full stroke-current fill-none">
              <path class="success-path" d="M4 12l5 5L20 7" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <svg v-else-if="type === 'error'" viewBox="0 0 24 24" class="w-full h-full stroke-current fill-none">
              <path class="error-path-1" d="M6 18L18 6" stroke-width="3" stroke-linecap="round" />
              <path class="error-path-2" d="M6 6l12 12" stroke-width="3" stroke-linecap="round" />
            </svg>
            <svg v-else viewBox="0 0 24 24" class="w-full h-full stroke-current fill-none">
              <circle cx="12" cy="12" r="10" stroke-width="2.5" />
              <path d="M12 16v-4m0-4h.01" stroke-width="3" stroke-linecap="round" />
            </svg>
          </div>

          <!-- Message Section -->
          <p class="text-[14px] font-bold tracking-tight whitespace-nowrap text-white">
            {{ message }}
          </p>

          <!-- Status Dot (Subtle Pulse) -->
          <div class="w-1.5 h-1.5 rounded-full animate-pulse" :class="dotClasses"></div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, watch } from 'vue'

const props = defineProps({
  show: Boolean,
  message: String,
  type: {
    type: String,
    default: 'success'
  },
  duration: {
    type: Number,
    default: 2000
  }
})

const emit = defineEmits(['close'])

watch(() => props.show, (newVal) => {
  if (newVal) {
    setTimeout(() => {
      emit('close')
    }, props.duration)
  }
})

const containerClasses = computed(() => {
  return [
    'bg-black/80 dark:bg-zinc-900/90 border-white/10 ring-1 ring-white/5',
    props.type === 'error' ? 'text-rose-400' : (props.type === 'success' ? 'text-emerald-400' : 'text-blue-400')
  ]
})

const dotClasses = computed(() => {
  switch (props.type) {
    case 'success': return 'bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.6)]'
    case 'error': return 'bg-rose-500 shadow-[0_0_8px_rgba(244,63,94,0.6)]'
    default: return 'bg-blue-500 shadow-[0_0_8px_rgba(59,130,246,0.6)]'
  }
})
</script>

<style scoped>
.social-pill-enter-active {
  transition: all 0.5s cubic-bezier(0.18, 0.89, 0.32, 1.28);
}
.social-pill-leave-active {
  transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.social-pill-enter-from {
  opacity: 0;
  transform: translate(-50%, -40px) scale(0.85);
}
.social-pill-leave-to {
  opacity: 0;
  transform: translate(-50%, -10px) scale(0.95);
}

/* Success Path Animation */
.success-path {
  stroke-dasharray: 100;
  stroke-dashoffset: 100;
  animation: draw 0.6s ease-out forwards 0.2s;
}

/* Error Path Animations */
.error-path-1 {
  stroke-dasharray: 100;
  stroke-dashoffset: 100;
  animation: draw 0.4s ease-out forwards 0.2s;
}
.error-path-2 {
  stroke-dasharray: 100;
  stroke-dashoffset: 100;
  animation: draw 0.4s ease-out forwards 0.3s;
}

@keyframes draw {
  to {
    stroke-dashoffset: 0;
  }
}

@keyframes pulse {
  0%, 100% { transform: scale(1); opacity: 1; }
  50% { transform: scale(1.2); opacity: 0.7; }
}
.animate-pulse {
  animation: pulse 2s infinite ease-in-out;
}
</style>

