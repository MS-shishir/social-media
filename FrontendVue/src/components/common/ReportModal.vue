<template>
  <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <!-- Backdrop -->
    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm transition-opacity" @click="close"></div>
    
    <!-- Modal -->
    <div class="relative bg-white dark:bg-dark-secondary rounded-2xl shadow-xl w-full max-w-sm p-6 transform transition-all">
      <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Report Post</h3>
      
      <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Why are you reporting this post?</label>
          <textarea 
            v-model="reason" 
            class="w-full p-3 bg-gray-50 dark:bg-dark-bg border border-gray-200 dark:border-gray-700 rounded-xl focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition-all resize-none text-gray-900 dark:text-white"
            rows="4"
            placeholder="Please describe the issue..."
          ></textarea>
      </div>
      
      <div class="flex gap-3 justify-end">
        <button 
          @click="close"
          class="px-4 py-2 text-gray-600 dark:text-gray-300 font-semibold hover:bg-gray-100 dark:hover:bg-dark-hover rounded-lg transition-colors"
        >
          Cancel
        </button>
        <button 
          @click="submit"
          class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-lg transition-colors shadow-sm disabled:opacity-50 disabled:cursor-not-allowed"
          :disabled="!reason.trim()"
        >
          Submit Report
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'

const props = defineProps({
  isOpen: Boolean
})

const emit = defineEmits(['close', 'submit'])

const reason = ref('')

watch(() => props.isOpen, (newVal) => {
    if (newVal) {
        reason.value = ''
    }
})

const close = () => {
    emit('close')
}

const submit = () => {
    if (reason.value.trim()) {
        emit('submit', reason.value)
        close()
    }
}
</script>
