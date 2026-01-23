<template>
  <div class="min-h-screen bg-light dark:bg-dark">
    <Navbar />
    <div class="flex justify-between">
      <Sidebar />
      <main class="flex-1 w-full max-w-[700px] mx-auto py-6 px-4 mb-14 lg:mb-0">
        <slot></slot>
      </main>
      <RightSidebar />
    </div>
    <BottomNav />
  </div>
</template>

<script setup>
import Navbar from './Navbar.vue'
import Sidebar from './Sidebar.vue'
import RightSidebar from './RightSidebar.vue'
import BottomNav from './BottomNav.vue'
import { useThemeStore } from '../../stores/theme'
import { onMounted } from 'vue'

const themeStore = useThemeStore()

onMounted(() => {
  themeStore.initTheme()
})
</script>
