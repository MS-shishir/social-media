<template>
  <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 transition-opacity">
    <div class="bg-white dark:bg-dark-secondary rounded-xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col max-h-[90vh]">
      <!-- Header -->
      <div class="flex items-center justify-between p-4 border-b border-gray-200 dark:border-gray-700">
        <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">Edit Profile</h2>
        <button @click="$emit('close')" class="p-2 hover:bg-gray-100 dark:hover:bg-dark-hover rounded-full text-gray-500 transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Content -->
      <div class="p-6 space-y-6 overflow-y-auto">
        <!-- Cover Photo -->
        <div class="space-y-2">
           <div class="flex justify-between items-center">
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Cover Photo</label>
              <button 
                @click="$refs.coverInput.click()" 
                class="text-primary text-sm font-semibold hover:text-blue-600"
              >
                Change
              </button>
              <input 
                ref="coverInput" 
                type="file" 
                class="hidden" 
                accept="image/*"
                @change="(e) => handleFileChange(e, 'cover')"
              >
           </div>
           <div class="relative h-32 rounded-lg overflow-hidden bg-gray-100 dark:bg-dark-hover group">
              <img :src="previews.cover" alt="Cover" class="w-full h-full object-cover" />
              <div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center pointer-events-none">
                 <span class="text-white font-medium text-sm">Change Cover</span>
              </div>
           </div>
        </div>

        <!-- Profile Picture -->
        <div class="space-y-2">
           <div class="flex justify-between items-center">
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Profile Picture</label>
              <button 
                 @click="$refs.avatarInput.click()"
                 class="text-primary text-sm font-semibold hover:text-blue-600"
              >
                Change
              </button>
              <input 
                 ref="avatarInput" 
                 type="file" 
                 class="hidden" 
                 accept="image/*"
                 @change="(e) => handleFileChange(e, 'avatar')"
              >
           </div>
           <div class="flex items-center gap-4">
              <div class="relative group cursor-pointer" @click="$refs.avatarInput.click()">
                 <img :src="previews.avatar" alt="Avatar" class="w-20 h-20 rounded-full object-cover border-2 border-gray-200 dark:border-gray-700" />
                 <div class="absolute inset-0 bg-black/30 rounded-full opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                 </div>
              </div>
              <div class="text-xs text-gray-500">
                 Recommended: Square JPG, PNG. Max 2MB.
              </div>
           </div>
        </div>

        <!-- Name -->
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Display Name</label>
          <input 
            v-model="form.name"
            type="text" 
            class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-dark-hover focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition-all"
            placeholder="Your name"
          />
        </div>

        <!-- Job Title -->
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Job Title</label>
          <input 
            v-model="form.job_title"
            type="text" 
            class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-dark-hover focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition-all"
            placeholder="Software Engineer, Designer, etc."
          />
        </div>

        <!-- Bio -->
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Bio</label>
          <textarea 
            v-model="form.bio"
            rows="3" 
            class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-dark-hover focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition-all resize-none"
            placeholder="Tell us a bit about yourself..."
          ></textarea>
        </div>

         <!-- Privacy Toggle -->
         <div class="flex items-center justify-between pt-2">
            <div>
               <h4 class="font-medium text-gray-900 dark:text-white">Private Profile</h4>
               <p class="text-sm text-gray-500">Only your friends can see your posts and info.</p>
            </div>
            <button 
               @click="form.is_private = !form.is_private"
               class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2"
               :class="form.is_private ? 'bg-primary' : 'bg-gray-200 dark:bg-gray-600'"
            >
               <span
                  class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform"
                  :class="form.is_private ? 'translate-x-6' : 'translate-x-1'"
               />
            </button>
         </div>
      </div>

      <!-- Footer -->
      <div class="p-4 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-3 bg-gray-50 dark:bg-dark-secondary">
        <button 
          @click="$emit('close')" 
          class="px-5 py-2 rounded-lg text-gray-700 dark:text-gray-300 font-medium hover:bg-gray-200 dark:hover:bg-dark-hover transition-colors"
        >
          Cancel
        </button>
        <button 
          @click="save" 
          :disabled="authStore.loading"
          class="bg-primary text-white px-6 py-2 rounded-lg font-semibold hover:bg-blue-600 transition-colors disabled:opacity-50 flex items-center gap-2"
        >
          <span v-if="authStore.loading" class="animate-spin h-4 w-4 border-2 border-white border-t-transparent rounded-full"></span>
          {{ authStore.loading ? 'Saving...' : 'Save Changes' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, computed } from 'vue'
import { useUserStore } from '../../stores/user'
import { useAuthStore } from '../../stores/auth'
import { useNotificationStore } from '../../stores/notification'

const props = defineProps({
  isOpen: Boolean
})

const emit = defineEmits(['close'])

const userStore = useUserStore()
const authStore = useAuthStore()
const notificationStore = useNotificationStore()

const form = ref({
    name: '',
    bio: '',
    job_title: '',
    is_private: false,
    avatar: null,
    cover_photo: null
})

const previews = ref({
    avatar: null,
    cover: null
})

// Initialize form when modal opens
watch(() => props.isOpen, (newVal) => {
    if (newVal && userStore.currentUser) {
        form.value.name = userStore.currentUser.name || ''
        form.value.bio = userStore.currentUser.bio || ''
        form.value.job_title = userStore.currentUser.job_title || ''
        form.value.is_private = !!userStore.currentUser.is_private
        
        // Reset previews
        previews.value.avatar = userStore.currentUser.avatar || 'https://ui-avatars.com/api/?name=User'
        previews.value.cover = userStore.currentUser.cover || 'https://picsum.photos/800/200'
        
        // Reset files
        form.value.avatar = null
        form.value.cover_photo = null
    }
})

const handleFileChange = (event, type) => {
    const file = event.target.files[0]
    if (!file) return
    
    if (type === 'avatar') {
        form.value.avatar = file
        previews.value.avatar = URL.createObjectURL(file)
    } else {
        form.value.cover_photo = file
        previews.value.cover = URL.createObjectURL(file)
    }
}

const save = async () => {
    const formData = new FormData()
    formData.append('name', form.value.name)
    formData.append('bio', form.value.bio || '')
    formData.append('job_title', form.value.job_title || '')
    formData.append('is_private', form.value.is_private ? 1 : 0)
    
    if (form.value.avatar) {
        formData.append('avatar', form.value.avatar)
    }
    if (form.value.cover_photo) {
        formData.append('cover_photo', form.value.cover_photo)
    }
    
    try {
        await authStore.updateProfile(formData)
        emit('close')
    } catch (e) {
        console.error('Update failed:', e)
        notificationStore.notify('Failed to update profile. Please try again.', 'error')
    }
}
</script>
