<template>
  <Teleport to="body">
    <div v-if="isOpen" class="fixed inset-0 z-[200] flex items-center justify-center p-4">
      <!-- Backdrop -->
      <div class="absolute inset-0 bg-black/50 backdrop-blur-sm transition-opacity" @click="$emit('cancel')"></div>
      
      <!-- Modal -->
      <div class="relative bg-white dark:bg-dark-secondary rounded-2xl shadow-xl w-full max-w-sm p-6 transform transition-all scale-100 opacity-100">
        <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">{{ title }}</h3>
        <p class="text-gray-600 dark:text-gray-300 mb-6">{{ message }}</p>
        
        <div class="flex gap-3 justify-end">
          <button 
            @click="$emit('cancel')"
            class="px-4 py-2 text-gray-600 dark:text-gray-300 font-semibold hover:bg-gray-100 dark:hover:bg-dark-hover rounded-lg transition-colors"
          >
            Cancel
          </button>
          <button 
            @click="$emit('confirm')"
            class="px-4 py-2 text-white font-semibold rounded-lg transition-colors shadow-sm"
            :class="isDanger ? 'bg-red-500 hover:bg-red-600' : 'bg-black dark:bg-white dark:text-black hover:opacity-90'"
          >
            {{ confirmText }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
defineProps({
  isOpen: Boolean,
  title: {
    type: String,
    default: 'Confirm Action'
  },
  message: {
    type: String,
    default: 'Are you sure you want to proceed?'
  },
  confirmText: {
    type: String,
    default: 'Confirm'
  },
  isDanger: {
    type: Boolean,
    default: false
  }
})

defineEmits(['confirm', 'cancel'])
</script>
