<template>
  <Teleport to="body">
    <div v-if="isOpen" class="fixed inset-0 z-[110] bg-black flex items-center justify-center">
      <!-- Background Close -->
      <div class="absolute inset-0 bg-black/60 backdrop-blur-md" @click="handleClose"></div>

      <!-- Modal Container -->
      <div 
        class="relative w-full max-w-lg h-[90vh] md:h-[85vh] bg-white dark:bg-dark-secondary md:rounded-[32px] overflow-hidden flex flex-col shadow-2xl animate-scale-in"
        @click.stop
      >
        <!-- Header -->
        <div class="absolute top-0 left-0 right-0 z-20 flex items-center justify-between p-6 bg-gradient-to-b from-black/40 to-transparent">
          <button 
            @click="handleClose" 
            class="w-10 h-10 rounded-full bg-black/20 backdrop-blur-md flex items-center justify-center text-white hover:bg-black/40 transition-all active:scale-90"
          >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
          <span class="text-white font-bold text-lg drop-shadow-md">New Story</span>
          <div class="w-10"></div> <!-- Spacer for balance -->
        </div>

        <!-- Main Content (Preview Area) -->
        <div class="flex-1 relative bg-gray-900 flex items-center justify-center overflow-hidden">
          
          <!-- State: Empty Upload -->
          <div v-if="!preview && type !== 'text'" class="text-center p-8 animate-fade-in">
            <div 
              @click="$refs.fileInput.click()"
              class="w-24 h-24 rounded-full bg-primary/10 flex items-center justify-center mx-auto mb-6 cursor-pointer hover:bg-primary/20 transition-all group active:scale-95"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-primary group-hover:scale-110 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
              </svg>
            </div>
            <h4 class="text-white text-xl font-bold mb-2">Upload {{ type }}</h4>
            <p class="text-gray-400 text-sm mb-8">Choose a photo or video for your story</p>
            <input 
              type="file" 
              ref="fileInput"
              :accept="type === 'image' ? 'image/*' : 'video/*'"
              @change="handleFileChange"
              class="hidden"
            />
            <button 
              @click="$refs.fileInput.click()"
              class="px-8 py-3 bg-white text-black font-bold rounded-full hover:bg-gray-100 transition-colors"
            >
              Select from gallery
            </button>
          </div>

          <!-- State: Text Story -->
          <div 
            v-else-if="type === 'text'" 
            class="w-full h-full flex items-center justify-center p-12 bg-gradient-to-br from-[#833ab4] via-[#fd1d1d] to-[#fcb045] animate-fade-in"
          >
            <textarea 
              v-model="caption"
              ref="textInput"
              placeholder="Start typing..."
              class="w-full bg-transparent text-white text-4xl font-bold text-center placeholder:text-white/40 focus:outline-none resize-none leading-tight drop-shadow-lg"
              maxlength="150"
              @input="autoResize"
            ></textarea>
          </div>

          <!-- State: Loaded Media (Image/Video) -->
          <div v-else class="w-full h-full relative group animate-fade-in">
            <!-- Media -->
            <img v-if="type === 'image'" :src="preview" class="w-full h-full object-cover" />
            <video v-if="type === 'video'" :src="preview" autoplay muted loop class="w-full h-full object-cover"></video>

            <!-- Overlay Caption Input -->
            <div class="absolute inset-x-0 bottom-24 p-6 bg-gradient-to-t from-black/60 to-transparent">
              <input 
                v-model="caption"
                placeholder="Add a caption..."
                class="w-full bg-black/30 backdrop-blur-md text-white border border-white/20 rounded-full px-5 py-3 focus:outline-none focus:ring-2 focus:ring-white/50 transition-all placeholder:text-white/60 text-sm"
              />
            </div>
            
            <!-- Remove Current Media -->
            <button 
              @click="clearMedia"
              class="absolute top-24 right-6 w-10 h-10 rounded-full bg-black/40 text-white flex items-center justify-center hover:bg-red-500 transition-colors opacity-0 group-hover:opacity-100"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
              </svg>
            </button>
          </div>
        </div>

        <!-- Footer / Controls -->
        <div class="p-6 bg-white dark:bg-dark-secondary">
          <div class="flex items-center justify-between gap-4">
            <!-- Mode Switcher -->
            <div class="flex bg-gray-100 dark:bg-dark-hover p-1 rounded-2xl">
              <button 
                v-for="mode in ['image', 'video', 'text']" 
                :key="mode"
                @click="switchType(mode)"
                :class="type === mode ? 'bg-white dark:bg-dark-secondary shadow-md text-primary' : 'text-gray-500 dark:text-gray-400'"
                class="px-5 py-2 rounded-xl text-xs font-bold capitalize transition-all"
              >
                {{ mode }}
              </button>
            </div>

            <!-- Share Button -->
            <button 
              @click="submit"
              :disabled="!canSubmit || uploading"
              class="flex-1 py-3.5 bg-primary text-white font-bold rounded-2xl hover:opacity-95 transition-all active:scale-95 disabled:opacity-50 disabled:grayscale disabled:cursor-not-allowed flex items-center justify-center gap-2"
            >
              <span v-if="uploading" class="w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              {{ uploading ? 'Posting...' : 'Share to Story' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, computed, nextTick } from 'vue'
import { useStoryStore } from '../../stores/story'
import { useNotificationStore } from '../../stores/notification'

const props = defineProps({
  isOpen: Boolean
})

const emit = defineEmits(['close'])

const storyStore = useStoryStore()
const notificationStore = useNotificationStore()
const type = ref('image')
const caption = ref('')
const mediaFile = ref(null)
const preview = ref(null)
const uploading = ref(false)
const textInput = ref(null)

const canSubmit = computed(() => {
  if (type.value === 'text') return caption.value.trim().length > 0
  return mediaFile.value !== null
})

const handleFileChange = (event) => {
  const file = event.target.files[0]
  if (!file) return

  // Basic validation
  if (file.type.startsWith('video/') && file.size > 50 * 1024 * 1024) {
    notificationStore.notify('Video size must be less than 50MB', 'error')
    return
  }

  mediaFile.value = file
  preview.value = URL.createObjectURL(file)
}

const clearMedia = () => {
  mediaFile.value = null
  preview.value = null
}

const switchType = (newType) => {
  if (uploading.value) return
  type.value = newType
  clearMedia()
  if (newType === 'text') {
    nextTick(() => textInput.value?.focus())
  }
}

const autoResize = (event) => {
  const el = event.target
  el.style.height = 'auto'
  el.style.height = el.scrollHeight + 'px'
}

const handleClose = () => {
  if (uploading.value) return
  if (canSubmit.value && !confirm('Discard story?')) return
  emit('close')
}

const submit = async () => {
  if (!canSubmit.value) return

  uploading.value = true
  try {
    const formData = new FormData()
    formData.append('media_type', type.value)
    
    if (type.value !== 'text' && mediaFile.value) {
      formData.append('media', mediaFile.value)
    }
    
    if (caption.value) {
      formData.append('caption', caption.value)
    }

    await storyStore.createStory(formData)
    
    // Reset
    type.value = 'image'
    caption.value = ''
    mediaFile.value = null
    preview.value = null
    
    emit('close')
  } catch (error) {
    console.error('Failed to create story:', error)
    notificationStore.notify(error.response?.data?.message || 'Failed to create story. Please try again.', 'error')
  } finally {
    uploading.value = false
  }
}
</script>

<style scoped>
.animate-scale-in {
  animation: scaleIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.animate-fade-in {
  animation: fadeIn 0.4s ease-out;
}

.animate-slide-up {
  animation: slideUp 0.3s ease-out;
}

@keyframes scaleIn {
  from { opacity: 0; transform: scale(0.9); }
  to { opacity: 1; transform: scale(1); }
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes slideUp {
  from { transform: translateY(100%); }
  to { transform: translateY(0); }
}
</style>
