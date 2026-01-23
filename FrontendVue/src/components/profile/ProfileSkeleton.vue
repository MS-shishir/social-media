<template>
  <div class="bg-white dark:bg-dark-secondary rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden mb-4">
    <!-- Cover Photo Skeleton -->
    <SkeletonLoader className="h-32 md:h-48 w-full rounded-none" />

    <div class="px-4 pb-4">
      <div class="flex justify-between items-start mb-4">
        <div class="flex-1 pr-4 pt-4">
          <!-- Name Skeleton -->
          <SkeletonLoader className="h-8 w-48 mb-2" />
          <!-- Username & Info Skeleton -->
          <div class="flex items-center gap-2 mb-4">
            <SkeletonLoader className="h-4 w-24" />
            <SkeletonLoader className="h-4 w-32" />
          </div>
          <!-- Bio Skeleton -->
          <div class="space-y-2 mb-4">
            <SkeletonLoader className="h-4 w-full" />
            <SkeletonLoader className="h-4 w-5/6" />
          </div>
        </div>

        <!-- Avatar Skeleton -->
        <div class="flex-shrink-0 -mt-12 md:-mt-16 z-10 relative">
          <SkeletonLoader className="w-24 h-24 md:w-32 md:h-32 rounded-full border-4 border-white dark:border-dark-secondary shadow-sm" />
        </div>
      </div>

      <!-- Action Buttons Skeleton -->
      <div class="flex gap-3 mb-6">
        <SkeletonLoader className="flex-1 h-10 rounded-xl" />
        <SkeletonLoader className="flex-1 h-10 rounded-xl" />
      </div>

      <!-- Tabs Skeleton -->
      <div class="flex border-b border-gray-200 dark:border-gray-800">
        <div v-for="i in 4" :key="i" class="flex-1 py-4 flex justify-center">
            <SkeletonLoader className="h-6 w-6" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import SkeletonLoader from '../common/SkeletonLoader.vue'
</script>
