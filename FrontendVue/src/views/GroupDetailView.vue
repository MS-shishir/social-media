<template>
  <MainLayout>
    <div class="bg-white dark:bg-dark-secondary rounded-lg shadow overflow-hidden mb-4">
      <!-- Cover -->
      <div class="h-48 md:h-64 bg-gray-300 relative">
        <img src="https://picsum.photos/1000/400?random=200" alt="Group Cover" class="w-full h-full object-cover" />
      </div>
      
      <!-- Info -->
      <div class="px-4 pb-4">
        <div class="flex flex-col md:flex-row items-start md:items-end -mt-8 mb-4 gap-4">
          <div class="flex-1">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-gray-100 bg-white/80 dark:bg-black/50 backdrop-blur-sm px-2 rounded inline-block">Tailwind CSS Community</h1>
            <p class="text-gray-500 font-semibold mt-1">Public Group · 54K Members</p>
          </div>
          <div class="flex gap-2 mt-2 md:mt-0">
            <button class="bg-primary text-white px-6 py-2 rounded-lg font-semibold flex items-center gap-2">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
              </svg>
              Joined
            </button>
            <button class="bg-gray-200 dark:bg-dark-hover text-gray-900 dark:text-gray-100 px-4 py-2 rounded-lg font-semibold">
              Invite
            </button>
          </div>
        </div>
        
        <div class="border-t border-gray-300 dark:border-gray-700 pt-1">
          <nav class="flex gap-1">
            <a href="#" class="px-4 py-3 text-primary font-semibold border-b-2 border-primary">Discussion</a>
            <a href="#" class="px-4 py-3 text-gray-600 dark:text-gray-400 font-semibold hover:bg-gray-100 dark:hover:bg-dark-hover rounded-lg">Featured</a>
            <a href="#" class="px-4 py-3 text-gray-600 dark:text-gray-400 font-semibold hover:bg-gray-100 dark:hover:bg-dark-hover rounded-lg">Members</a>
            <a href="#" class="px-4 py-3 text-gray-600 dark:text-gray-400 font-semibold hover:bg-gray-100 dark:hover:bg-dark-hover rounded-lg">Events</a>
          </nav>
        </div>
      </div>
    </div>

    <!-- Feed -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div class="md:col-span-2 space-y-4">
        <CreatePost />
        <PostCard v-for="post in groupPosts" :key="post.id" :post="post" />
      </div>
      
      <div class="space-y-4">
        <div class="bg-white dark:bg-dark-secondary rounded-lg shadow p-4">
          <h2 class="text-lg font-bold mb-2 text-gray-900 dark:text-gray-100">About</h2>
          <p class="text-sm text-gray-600 dark:text-gray-300">A community for Tailwind CSS developers to share tips, tricks, and projects.</p>
          <div class="mt-4 space-y-2 text-sm text-gray-600 dark:text-gray-300">
            <div class="flex items-center gap-2">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <span>Public · Anyone can see who's in the group and what they post.</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </MainLayout>
</template>

<script setup>
import MainLayout from '../components/layout/MainLayout.vue'
import CreatePost from '../components/feed/CreatePost.vue'
import PostCard from '../components/feed/PostCard.vue'
import { ref } from 'vue'

const groupPosts = ref([
  {
    id: 1,
    user: {
      name: 'Adam Wathan',
      avatar: 'https://i.pravatar.cc/150?img=60'
    },
    time: '4h',
    content: 'Check out the new features in Tailwind CSS v4! 🔥',
    image: null,
    likes: '500',
    comments: '120',
    shares: '80'
  }
])
</script>
