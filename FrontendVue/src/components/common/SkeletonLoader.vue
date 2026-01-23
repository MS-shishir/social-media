<template>
  <div class="animate-pulse bg-gray-200 dark:bg-dark-hover rounded" :class="className"></div>
</template>

<script setup>
defineProps({
  className: {
    type: String,
    default: 'w-full h-4'
  }
})
</script>
