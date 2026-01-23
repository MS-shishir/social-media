<template>
  <div class="bg-white dark:bg-dark-secondary rounded-lg shadow p-4 space-y-4">
    <div class="flex items-center gap-3">
      <SkeletonLoader className="w-10 h-10 rounded-full" />
      <div class="space-y-2">
        <SkeletonLoader className="w-32 h-4" />
        <SkeletonLoader className="w-20 h-3" />
      </div>
    </div>
    <div class="space-y-2">
      <SkeletonLoader className="w-full h-4" />
      <SkeletonLoader className="w-3/4 h-4" />
    </div>
    <SkeletonLoader className="w-full h-64 rounded-lg" />
  </div>
</template>

<script setup>
import SkeletonLoader from '../common/SkeletonLoader.vue'
</script>
