<template>
  <transition name="fade">
    <div v-if="isOpen" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/90 backdrop-blur-xl">
      <!-- Outgoing/Incoming UI -->
      <div v-if="!callStore.isOngoing" class="w-full max-w-sm bg-dark-secondary rounded-3xl overflow-hidden shadow-2xl border border-white/10 p-8 flex flex-col items-center text-center">
        <div class="relative mb-6">
          <img :src="callStore.remoteUser?.avatar" class="w-24 h-24 rounded-full object-cover ring-4 ring-primary/30" />
          <div v-if="callStore.isCalling" class="absolute -inset-2 border-2 border-primary rounded-full animate-ping opacity-50"></div>
        </div>
        
        <h2 class="text-2xl font-bold text-white mb-1">{{ callStore.remoteUser?.name }}</h2>
        <p class="text-gray-400 mb-12">
          {{ callStore.isCalling ? 'Calling...' : 'Incoming ' + callStore.callType + ' call...' }}
        </p>

        <!-- Controls -->
        <div class="flex items-center gap-8">
          <!-- Decline/Cancel -->
          <button @click="handleDecline" class="w-16 h-16 bg-red-500 hover:bg-red-600 rounded-full flex items-center justify-center text-white transition-all hover:scale-110 active:scale-95 shadow-lg shadow-red-500/30">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8l-8 8m0-8l8 8" />
            </svg>
          </button>

          <!-- Accept (If Incoming) -->
          <button v-if="callStore.isIncoming" @click="callStore.acceptCall" class="w-16 h-16 bg-green-500 hover:bg-green-600 rounded-full flex items-center justify-center text-white transition-all hover:scale-110 active:scale-95 shadow-lg shadow-green-500/30">
            <svg v-if="callStore.callType === 'video'" xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
            </svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
            </svg>
          </button>
        </div>
      </div>

      <!-- Ongoing Call UI -->
      <div v-else class="w-full h-full flex flex-col max-w-5xl">
        <div class="flex-1 relative rounded-3xl overflow-hidden bg-black group shadow-2xl">
          <!-- Remote Video -->
          <video 
            ref="remoteVideo" 
            autoplay 
            playsinline 
            class="w-full h-full object-cover"
          ></video>

          <!-- Local Video (PiP) -->
          <div class="absolute top-6 right-6 w-32 md:w-64 aspect-video bg-dark-secondary rounded-2xl overflow-hidden border-2 border-white/20 shadow-2xl transition-all group-hover:scale-105">
            <video 
              ref="localVideo" 
              autoplay 
              playsinline 
              muted
              class="w-full h-full object-cover flip-x"
            ></video>
          </div>

          <!-- Bottom Overlay Info -->
          <div class="absolute bottom-10 left-10 flex items-center gap-4">
            <div class="bg-black/20 backdrop-blur-md px-4 py-2 rounded-full border border-white/10 flex items-center gap-3">
              <div class="w-2 h-2 bg-red-500 rounded-full animate-pulse"></div>
              <span class="text-white font-medium">{{ callStore.remoteUser?.name }}</span>
            </div>
          </div>

          <!-- Controls Overlay -->
          <div class="absolute bottom-10 left-1/2 -translate-x-1/2 flex items-center gap-4 px-6 py-4 bg-black/20 backdrop-blur-xl border border-white/10 rounded-3xl opacity-0 group-hover:opacity-100 transition-all duration-300 transform translate-y-4 group-hover:translate-y-0">
            <button @click="toggleMic" class="w-12 h-12 rounded-2xl flex items-center justify-center transition-all" :class="micOn ? 'bg-white/10 text-white hover:bg-white/20' : 'bg-red-500 text-white shadow-lg shadow-red-500/30'">
              <svg v-if="micOn" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" />
              </svg>
              <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
              </svg>
            </button>
            
            <button @click="toggleVideo" v-if="callStore.callType === 'video'" class="w-12 h-12 rounded-2xl flex items-center justify-center transition-all" :class="videoOn ? 'bg-white/10 text-white hover:bg-white/20' : 'bg-red-500 text-white shadow-lg shadow-red-500/30'">
              <svg v-if="videoOn" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
              </svg>
              <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
              </svg>
            </button>

            <button @click="callStore.endCall" class="w-16 h-12 bg-red-500 hover:bg-red-600 rounded-2xl flex items-center justify-center text-white transition-all shadow-lg shadow-red-500/30">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8l-8 8m0-8l8 8" />
              </svg>
            </button>
          </div>
        </div>
      </div>
    </div>
  </transition>
</template>

<script setup>
import { computed, ref, watch, onMounted } from 'vue'
import { useCallStore } from '../../stores/call'

const callStore = useCallStore()
const isOpen = computed(() => callStore.isCalling || callStore.isIncoming || callStore.isOngoing)

const localVideo = ref(null)
const remoteVideo = ref(null)
const micOn = ref(true)
const videoOn = ref(true)

// Watch for stream changes to attach to video elements
watch(() => callStore.localStream, (stream) => {
  if (stream && localVideo.value) {
    localVideo.value.srcObject = stream
  }
})

watch(() => callStore.remoteStream, (stream) => {
  if (stream && remoteVideo.value) {
    remoteVideo.value.srcObject = stream
  }
})

const handleDecline = () => {
  if (callStore.isIncoming) {
    callStore.declineCall()
  } else {
    callStore.endCall()
  }
}

const toggleMic = () => {
  if (callStore.localStream) {
    const audioTrack = callStore.localStream.getAudioTracks()[0]
    if (audioTrack) {
      audioTrack.enabled = !audioTrack.enabled
      micOn.value = audioTrack.enabled
    }
  }
}

const toggleVideo = () => {
  if (callStore.localStream) {
    const videoTrack = callStore.localStream.getVideoTracks()[0]
    if (videoTrack) {
      videoTrack.enabled = !videoTrack.enabled
      videoOn.value = videoTrack.enabled
    }
  }
}
</script>

<style scoped>
.fade-enter-active, .fade-leave-active {
  transition: opacity 0.3s ease;
}
.fade-enter-from, .fade-leave-to {
  opacity: 0;
}
.flip-x {
  transform: scaleX(-1);
}
</style>
