<template>
  <div
    class="story-bar bg-white dark:bg-dark-secondary border-b border-gray-200 dark:border-gray-800 px-4 py-4"
  >
    <div class="flex gap-5 overflow-x-auto hide-scrollbar">
      <!-- Permanent Create Button (Always Visible) -->
      <div
        class="flex-shrink-0 cursor-pointer group"
        @click="$emit('create-story')"
      >
        <div class="relative">
          <div
            class="w-[68px] h-[68px] rounded-full border border-gray-100 dark:border-gray-800 p-[2px] transition-all duration-200 group-hover:border-primary group-active:scale-95 relative"
          >
            <div
              class="w-full h-full rounded-full bg-white dark:bg-dark-secondary p-[2px] overflow-hidden"
            >
              <img
                :src="getAvatarUrl(userStore.currentUser.avatar)"
                class="w-full h-full rounded-full object-cover transition-opacity"
                alt="Create Story"
              />
            </div>
            <!-- Plus Badge (Moved outside overflow-hidden) -->
            <div class="absolute bottom-0 right-0 z-[20] w-5 h-5 bg-primary rounded-full border-2 border-white dark:border-dark-secondary flex items-center justify-center text-white shadow-sm translate-x-0 translate-y-0">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
              </svg>
            </div>
          </div>
        </div>
        <p
          class="text-[11px] text-center mt-1.5 text-gray-500 dark:text-gray-400 font-medium"
        >
          Create Story
        </p>
      </div>

      <!-- Your Story (Only if stories exist) -->
      <div
        v-if="hasYourStories"
        class="flex-shrink-0 cursor-pointer group"
        @click="openStory(userStore.currentUser.id)"
      >
        <div class="relative">
          <div
            :class="[
              'w-[68px] h-[68px] rounded-full p-[2.5px] transition-all duration-300 group-active:scale-95',
              allYourStoriesViewed ? 'border border-gray-200 dark:border-gray-700' : 'bg-gradient-to-tr from-[#f9ce34] via-[#ee2a7b] to-[#6228d7]'
            ]"
          >
            <div
              class="w-full h-full rounded-full bg-white dark:bg-dark-secondary p-[2.5px]"
            >
              <img
                :src="getAvatarUrl(userStore.currentUser.avatar)"
                class="w-full h-full rounded-full object-cover transition-transform duration-200 group-hover:scale-95"
                alt="Your Story"
              />
            </div>
          </div>
        </div>
        <p
          class="text-[11px] text-center mt-1.5 text-gray-900 dark:text-gray-100 font-bold truncate w-[68px]"
        >
          Your Story
        </p>
      </div>

      <!-- Other User Stories -->
      <div
        v-for="(userStories, userId) in otherStories"
        :key="userId"
        class="flex-shrink-0 cursor-pointer group"
        @click="openStory(userId)"
      >
        <div class="relative">
          <!-- Instagram Gradient Ring (Seen/Unseen) -->
          <div
            :class="[
              'w-[68px] h-[68px] rounded-full p-[2.5px] transition-all duration-300 group-active:scale-95',
              isAllViewed(userStories)
                ? 'border border-gray-200 dark:border-gray-700'
                : 'bg-gradient-to-tr from-[#f9ce34] via-[#ee2a7b] to-[#6228d7]'
            ]"
          >
            <div
              class="w-full h-full rounded-full bg-white dark:bg-dark-secondary p-[2.5px]"
            >
              <img
                :src="getAvatarUrl(userStories[0]?.user?.avatar)"
                :alt="userStories[0]?.user?.name"
                class="w-full h-full rounded-full object-cover transition-transform duration-200 group-hover:scale-95"
              />
            </div>
          </div>
        </div>
        <p
          class="text-[11px] text-center mt-1.5 text-gray-900 dark:text-gray-100 font-medium truncate w-[68px]"
        >
          {{ userStories[0]?.user?.name.split(" ")[0] }}
        </p>
      </div>

      <!-- Loading skeleton -->
      <template v-if="storyStore.loading">
        <div v-for="i in 5" :key="`skeleton-${i}`" class="flex-shrink-0">
          <div
            class="w-[68px] h-[68px] rounded-full bg-gray-100 dark:bg-gray-800 animate-pulse"
          ></div>
          <div
            class="h-2 w-10 bg-gray-100 dark:bg-gray-800 rounded mx-auto mt-2 animate-pulse"
          ></div>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup>
import { onMounted, computed } from "vue";
import { useStoryStore } from "../../stores/story";
import { useUserStore } from "../../stores/user";

const storyStore = useStoryStore();
const userStore = useUserStore();

const emit = defineEmits(["create-story"]);

onMounted(() => {
  storyStore.fetchStories();
  storyStore.listenForNewStories();
});

const hasYourStories = computed(() => {
  return !!storyStore.stories[userStore.currentUser.id];
});

const allYourStoriesViewed = computed(() => {
  const yourStories = storyStore.stories[userStore.currentUser.id];
  return yourStories ? yourStories.every((s) => s.is_viewed) : false;
});

const otherStories = computed(() => {
  const all = { ...storyStore.stories };
  delete all[userStore.currentUser.id];
  return all;
});

const isAllViewed = (userStories) => {
  return userStories.every((s) => s.is_viewed);
};

const handleYourStoryClick = () => {
  if (hasYourStories.value) {
    openStory(userStore.currentUser.id);
  } else {
    emit("create-story");
  }
};

const openStory = (userId) => {
  const userStories = storyStore.stories[userId];
  const firstUnviewedIndex = userStories ? userStories.findIndex(s => !s.is_viewed) : 0;
  storyStore.openStoryViewer(parseInt(userId), firstUnviewedIndex === -1 ? 0 : firstUnviewedIndex);
};

const getAvatarUrl = (path) => {
  if (!path) return "https://ui-avatars.com/api/?name=User&background=random";
  if (path.startsWith("http")) return path;
  return `${import.meta.env.VITE_BACKEND_URL}/storage/${path}`;
};
</script>

<style scoped>
.hide-scrollbar::-webkit-scrollbar {
  display: none;
}
.hide-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
</style>
