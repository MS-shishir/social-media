<template>
  <div class="bg-white dark:bg-dark-secondary rounded-xl shadow-sm border border-gray-100 dark:border-gray-700/50 p-4 flex flex-col items-center animate-pulse h-[240px]">
    <!-- Cover Skeleton -->
    <div class="w-full h-16 bg-gray-200 dark:bg-gray-700 rounded-lg mb-8 relative">
        <!-- Avatar Skeleton -->
        <div class="absolute -bottom-6 left-1/2 transform -translate-x-1/2 w-16 h-16 rounded-full bg-gray-300 dark:bg-gray-600 border-2 border-white dark:border-dark-secondary"></div>
    </div>
    
    <!-- Text Skeletons -->
    <div class="w-2/3 h-4 bg-gray-200 dark:bg-gray-700 rounded mt-2 mb-2"></div>
    <div class="w-1/2 h-3 bg-gray-200 dark:bg-gray-700 rounded mb-4"></div>
    
    <!-- Button Skeletons -->
    <div class="w-full mt-auto flex gap-2">
        <div class="flex-1 h-9 bg-gray-200 dark:bg-gray-700 rounded-lg"></div>
        <div class="flex-1 h-9 bg-gray-200 dark:bg-gray-700 rounded-lg"></div>
    </div>
  </div>
</template>
