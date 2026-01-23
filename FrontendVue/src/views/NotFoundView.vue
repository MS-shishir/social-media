<template>
  <div class="min-h-screen bg-gray-50 dark:bg-dark flex items-center justify-center px-4">
    <div class="max-w-lg w-full text-center">
      <!-- Animated 404 Icon -->
      <div class="mb-8 relative">
        <div class="text-9xl font-bold text-gray-200 dark:text-gray-800 select-none animate-pulse">
          404
        </div>
        <div class="absolute inset-0 flex items-center justify-center">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-32 w-32 text-primary animate-bounce" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
        </div>
      </div>

      <!-- Message -->
      <h1 class="text-3xl font-bold text-gray-900 dark:text-gray-100 mb-4">
        Oops! Page Not Found
      </h1>
      <p class="text-gray-600 dark:text-gray-400 mb-8 text-lg">
        The page you're looking for doesn't exist or has been moved.
      </p>

      <!-- Action Buttons -->
      <div class="flex flex-col sm:flex-row gap-4 justify-center">
        <button 
          @click="goBack"
          class="px-6 py-3 rounded-full bg-gray-200 dark:bg-dark-secondary text-gray-700 dark:text-gray-300 font-semibold hover:bg-gray-300 dark:hover:bg-dark-hover transition-all transform hover:scale-105"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 inline mr-2" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M9.707 16.707a1 1 0 01-1.414 0l-6-6a1 1 0 010-1.414l6-6a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l4.293 4.293a1 1 0 010 1.414z" clip-rule="evenodd" />
          </svg>
          Go Back
        </button>
        <router-link 
          to="/"
          class="px-6 py-3 rounded-full bg-primary text-white font-semibold hover:bg-blue-600 transition-all transform hover:scale-105 inline-flex items-center justify-center"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
            <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z" />
          </svg>
          Go Home
        </router-link>
      </div>

      <!-- Suggestions -->
      <div class="mt-12 pt-8 border-t border-gray-200 dark:border-gray-700">
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">You might be looking for:</p>
        <div class="flex flex-wrap gap-2 justify-center">
          <router-link to="/" class="px-4 py-2 rounded-full bg-white dark:bg-dark-secondary text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors border border-gray-200 dark:border-gray-700">
            Home Feed
          </router-link>
          <router-link to="/profile" class="px-4 py-2 rounded-full bg-white dark:bg-dark-secondary text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors border border-gray-200 dark:border-gray-700">
            My Profile
          </router-link>
          <router-link to="/settings" class="px-4 py-2 rounded-full bg-white dark:bg-dark-secondary text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors border border-gray-200 dark:border-gray-700">
            Settings
          </router-link>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useRouter } from 'vue-router'

const router = useRouter()

const goBack = () => {
  if (window.history.length > 1) {
    router.back()
  } else {
    router.push('/')
  }
}
</script>

<style scoped>
@keyframes float {
  0%, 100% {
    transform: translateY(0px);
  }
  50% {
    transform: translateY(-20px);
  }
}

.animate-float {
  animation: float 3s ease-in-out infinite;
}
</style>
