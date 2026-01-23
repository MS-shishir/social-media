<template>
  <div v-if="isOpen" class="fixed inset-0 z-[60] bg-black/80 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-dark-secondary rounded-xl w-full max-w-md overflow-hidden relative shadow-2xl animate-fade-in-up">
      <!-- Header -->
      <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
        <h3 class="font-bold text-lg dark:text-gray-100">Create Story</h3>
        <button @click="$emit('close')" class="p-2 hover:bg-gray-100 dark:hover:bg-dark-hover rounded-full transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Content -->
      <div class="p-6 flex flex-col items-center">
        <!-- Image Preview -->
        <div v-if="previewImage" class="relative w-full h-80 bg-gray-100 dark:bg-dark-hover rounded-lg overflow-hidden mb-4 group">
           <img :src="previewImage" class="w-full h-full object-contain" />
           <button @click="clearImage" class="absolute top-2 right-2 bg-black/50 text-white p-1 rounded-full opacity-0 group-hover:opacity-100 transition-opacity">
             <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
               <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
             </svg>
           </button>
        </div>

        <!-- Upload Placeholder -->
        <div 
          v-else 
          class="w-full h-52 border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg flex flex-col items-center justify-center cursor-pointer hover:bg-gray-50 dark:hover:bg-dark-hover/50 transition-colors"
          @click="triggerFileInput"
        >
          <div class="bg-blue-100 dark:bg-blue-900/30 p-4 rounded-full mb-3 text-primary">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
          </div>
          <p class="font-medium text-gray-500">Select Image to Share</p>
        </div>

        <input 
          type="file" 
          ref="fileInput" 
          class="hidden" 
          accept="image/*"
          @change="handleFileSelect"
        />
      </div>

      <!-- Footer -->
      <div class="p-4 border-t border-gray-100 dark:border-gray-700 flex justify-end">
        <button 
          @click="postStory" 
          :disabled="!previewImage"
          class="bg-primary text-white px-6 py-2 rounded-lg font-semibold hover:bg-primary-dark transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
        >
          Share to Story
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useStoryStore } from '../../stores/story'

defineProps({
  isOpen: Boolean
})

const emit = defineEmits(['close'])
const store = useStoryStore()
const fileInput = ref(null)
const previewImage = ref(null)

const triggerFileInput = () => {
  fileInput.value.click()
}

const handleFileSelect = (event) => {
  const file = event.target.files[0]
  if (file) {
    const reader = new FileReader()
    reader.onload = (e) => {
      previewImage.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const clearImage = () => {
  previewImage.value = null
  if (fileInput.value) fileInput.value.value = ''
}

const postStory = () => {
  if (previewImage.value) {
    store.addStory(previewImage.value)
    clearImage()
    emit('close')
  }
}
</script>

<style scoped>
@keyframes fadeInUp {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}
.animate-fade-in-up {
  animation: fadeInUp 0.3s ease-out;
}
</style>
