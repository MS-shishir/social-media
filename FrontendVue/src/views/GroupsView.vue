<template>
  <MainLayout>
    <div class="space-y-6">
      <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Groups</h1>
        <button class="bg-gray-200 dark:bg-dark-hover text-primary px-4 py-2 rounded-lg font-semibold hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors">
          + Create New Group
        </button>
      </div>

      <!-- Suggested Groups -->
      <div>
        <h2 class="text-lg font-semibold text-gray-700 dark:text-gray-300 mb-3">Suggested for you</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div v-for="i in 4" :key="i" class="bg-white dark:bg-dark-secondary rounded-lg shadow overflow-hidden flex flex-col">
            <img :src="`https://picsum.photos/400/150?random=${i+100}`" class="h-24 object-cover w-full" />
            <div class="p-4 flex-1 flex flex-col">
              <h3 class="font-bold text-lg text-gray-900 dark:text-gray-100">Vue.js Developers {{ i }}</h3>
              <p class="text-sm text-gray-500 mb-4">12K Members · 5 posts a day</p>
              <button class="mt-auto w-full bg-primary/10 text-primary hover:bg-primary/20 py-2 rounded-lg font-semibold transition-colors">
                Join Group
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Your Groups -->
      <div>
        <h2 class="text-lg font-semibold text-gray-700 dark:text-gray-300 mb-3">Your Groups</h2>
        <div class="space-y-2">
          <router-link to="/groups/1" v-for="i in 3" :key="i" class="flex items-center gap-4 p-3 bg-white dark:bg-dark-secondary rounded-lg shadow hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors">
            <img :src="`https://picsum.photos/100/100?random=${i+200}`" class="w-16 h-16 rounded-lg object-cover" />
            <div>
              <h3 class="font-bold text-gray-900 dark:text-gray-100">Tailwind CSS Community</h3>
              <p class="text-sm text-gray-500">Last active 2 hours ago</p>
            </div>
          </router-link>
        </div>
      </div>
    </div>
  </MainLayout>
</template>

<script setup>
import MainLayout from '../components/layout/MainLayout.vue'
</script>
