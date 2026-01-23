<template>
  <div :data-post-id="post.id" class="bg-white dark:bg-dark-secondary px-4 py-3 border-b border-gray-100 dark:border-gray-800    transition-colors cursor-pointer">

    <div class="flex gap-3">
      <!-- Left Column: Avatar & Thread Line -->
      <div class="flex flex-col items-center">
        <div class="relative cursor-pointer" @click.stop="goToProfile">
          <img :src="getAvatarUrl(post.user.avatar)" :alt="post.user.name" class="w-9 h-9 rounded-full object-cover border border-gray-100 dark:border-gray-700 hover:opacity-80 transition-opacity" />
           <!-- Optional "+" icon for follow if not following, skipping for simplicity -->
        </div>
        <!-- Thread Line (Visual aid for style) -->
        <!-- <div class="w-[2px] h-full bg-gray-200 dark:bg-gray-700 my-2 rounded-full min-h-[20px]" v-if="hasReplies"></div> -->
      </div>

      <!-- Right Column: Content -->
      <div class="flex-1 min-w-0">
        <!-- Header -->
        <div class="flex items-center justify-between mb-1">
          <div class="flex items-center gap-2">
            <h4 class="font-bold text-[0.95rem] text-gray-900 dark:text-gray-100 leading-none">{{ post.user.name }}</h4>
            <img v-if="post.user.verified" src="https://upload.wikimedia.org/wikipedia/commons/e/e4/Twitter_Verified_Badge.svg" class="w-3.5 h-3.5" />
          </div>
          <div class="flex items-center gap-2 text-gray-400 text-xs">
             <span>{{ formatTimeAgo(post.created_at || post.time) }}</span>
             <span class="flex items-center" :title="post.privacy">
               <!-- Public -->
               <svg v-if="post.privacy === 'public'" xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                 <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM4.332 8.027a6.012 6.012 0 011.912-2.706C6.512 5.73 6.974 6 7.5 6A1.5 1.5 0 019 7.5V8a2 2 0 004 0 2 2 0 011.523-1.943A5.977 5.977 0 0116 10c0 .34-.028.675-.083 1H15a2 2 0 00-2 2v2.197A5.973 5.973 0 0110 18z" clip-rule="evenodd" />
               </svg>
               <!-- Friends -->
               <svg v-else-if="post.privacy === 'friends'" xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                 <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3.005 3.005 0 013.75-2.906z" />
               </svg>
               <!-- Private -->
               <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                 <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
               </svg>
             </span>
             <button class="hover:text-gray-900 dark:hover:text-gray-100 p-1" @click.stop="isMenuOpen = true">
               <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                 <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z" />
               </svg>
             </button>
          </div>
        </div>

        <!-- Post Text -->
        <div class="mb-2" v-if="displayPost.content">
          <p class="text-[0.95rem] text-gray-900 dark:text-gray-100 whitespace-pre-wrap leading-relaxed">{{ displayPost.content }}</p>
        </div>

        <!-- Images/Videos -->
        <div v-if="displayPost.images && displayPost.images.length > 0" class="mb-3">
          <!-- Single Media -->
           <div 
            v-if="displayPost.images.length === 1" 
            class="rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700 w-full max-w-md bg-black"
          >
             <video 
               v-if="isVideo(displayPost.images[0])" 
               :src="displayPost.images[0]" 
               :ref="handleVideoRef"
               muted
               loop
               playsinline
               controls 
               class="w-full max-h-[500px] object-contain"
               @click.stop
             ></video>
             <img 
               v-else 
               :src="displayPost.images[0]" 
               class="w-full max-h-[500px] object-cover hover:opacity-95 transition-opacity cursor-pointer" 
               @click.stop="openImage(0)" 
             />
          </div>
           <!-- Content Carousel for Multiple -->
          <div 
            v-else
            class="flex gap-2 overflow-x-auto overflow-y-hidden select-none cursor-grab active:cursor-grabbing hide-scrollbar"
            ref="slider"
            @mousedown="startDrag"
            @mousemove="onDrag"
            @mouseup="endDrag"
            @mouseleave="endDrag"
          >
             <div 
               v-for="(img, idx) in displayPost.images" 
               :key="idx" 
               class="flex-shrink-0 w-64 h-80 rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700 relative pointer-events-none bg-gray-100 dark:bg-dark-hover"
             >
                <video 
                   v-if="isVideo(img)" 
                   :src="img" 
                   :ref="handleVideoRef"
                   muted
                   loop
                   playsinline
                   class="w-full h-full object-cover pointer-events-auto" 
                   controls 
                   @click.stop
                   @dragstart.prevent
                ></video>
                <img 
                   v-else 
                   :src="img" 
                   class="w-full h-full object-cover pointer-events-auto cursor-pointer" 
                   @click.stop="handleClick(idx, $event)" 
                   @dragstart.prevent 
                />
             </div>
          </div>
        </div>
        <!-- Fallback Legacy -->
        <div v-else-if="displayPost.image" class="mb-3 rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700 w-full max-w-md bg-black">
           <video 
             v-if="isVideo(displayPost.image)" 
             :src="displayPost.image" 
             :ref="handleVideoRef"
             muted
             loop
             playsinline
             controls 
             class="w-full max-h-[500px] object-contain" 
             @click.stop
           ></video>
           <img 
             v-else 
             :src="displayPost.image" 
             class="w-full max-h-[500px] object-cover cursor-pointer" 
             @click.stop="openImage(0)"
           />
        </div>

        <!-- Action Icons -->
        <div class="flex items-center gap-1 -ml-2">
           <button 
             class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors group"
             @click.stop="handleLike"
           >
              <svg 
                xmlns="http://www.w3.org/2000/svg" 
                class="h-5 w-5 transition-colors"
                :class="displayPost.isLiked ? 'text-red-500 fill-current' : 'text-gray-400 group-hover:text-red-500'"
                fill="none" 
                viewBox="0 0 24 24" 
                stroke="currentColor" 
                stroke-width="2"
              >
                 <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
              </svg>
           </button>
           <span v-if="post.likes > 0" class="text-xs text-gray-500 min-w-[20px]">{{ post.likes }}</span>

           <button 
             data-comment-button
             class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors group"
             @click.stop="isCommentModalOpen = true"
           >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400 group-hover:text-primary transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                 <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
              </svg>
           </button>
           <span v-if="commentCount > 0" class="text-xs text-gray-500 min-w-[20px]">{{ commentCount }}</span>

           <button 
             class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors group"
             @click.stop="handleRepost"
           >
              <svg 
                xmlns="http://www.w3.org/2000/svg" 
                class="h-5 w-5 transition-colors"
                :class="(displayPost.isReposted || displayPost.is_reposted || isReposted) ? 'text-green-500' : 'text-gray-400 group-hover:text-green-500'" 
                fill="none" 
                viewBox="0 0 24 24" 
                stroke="currentColor" 
                stroke-width="2"
              >
                 <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
              </svg>
           </button>
            <span v-if="post.shares > 0" class="text-xs min-w-[20px] transition-colors"
                  :class="(post.isReposted || post.is_reposted || isReposted) ? 'text-green-500' : 'text-gray-500'">{{ post.shares }}</span>

           <button 
             class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-dark-hover transition-colors group"
             @click.stop="handleShare"
           >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400 group-hover:text-blue-400 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                 <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
              </svg>
           </button>
        </div>

      </div>
    </div>

    <Teleport to="body">
       <ImageViewer 
         v-if="viewingImages.length > 0" 
         :images="viewingImages" 
         :initial-index="initialIndex"
         @close="closeImageViewer" 
       />
       
       <ConfirmationModal 
          :isOpen="isDeleteModalOpen" 
          title="Delete Post" 
          message="Are you sure you want to delete this post? This action cannot be undone."
          confirmText="Delete"
          isDanger
          @cancel="isDeleteModalOpen = false" 
          @confirm="confirmDelete" 
       />

       <ConfirmationModal 
          :isOpen="isHideModalOpen" 
          title="Hide Post" 
          message="Are you sure you want to hide this post from your feed?"
          confirmText="Hide"
          @cancel="isHideModalOpen = false" 
          @confirm="confirmHide" 
       />

       <ReportModal 
          :isOpen="isReportModalOpen" 
          @close="isReportModalOpen = false" 
          @submit="submitReport" 
       />
       
       <CommentModal 
         :isOpen="isCommentModalOpen" 
         :post="post" 
         @close="isCommentModalOpen = false" 
       />



       <!-- Post Action Menu -->
       <div v-if="isShareMenuOpen" class="fixed inset-0 z-[70] bg-black/60 backdrop-blur-[2px] flex justify-center items-end md:items-center p-4 animate-fade-in" @click.self="isShareMenuOpen = false">
          <div class="w-full md:w-96 bg-white dark:bg-zinc-900 rounded-2xl overflow-hidden shadow-2xl animate-slide-up md:animate-scale-up">
              <!-- Header -->
              <div class="p-4 border-b border-gray-100 dark:border-gray-800 flex justify-between items-center bg-gray-50/50 dark:bg-zinc-900">
                  <h3 class="font-bold text-lg text-gray-900 dark:text-white">Share to...</h3>
                  <button @click="isShareMenuOpen = false" class="p-1 rounded-full hover:bg-gray-200 dark:hover:bg-zinc-800 transition-colors">
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                      </svg>
                  </button>
              </div>
              
              <!-- Grid of Options -->
              <div class="p-4 grid grid-cols-4 gap-4">
                  <!-- Copy Link -->
                  <button class="flex flex-col items-center gap-2 group" @click="handleAction('Copy Link'); isShareMenuOpen = false">
                      <div class="w-14 h-14 bg-gray-100 dark:bg-zinc-800 rounded-full flex items-center justify-center group-hover:scale-105 transition-transform border border-gray-200 dark:border-zinc-700">
                          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-700 dark:text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                          </svg>
                      </div>
                      <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Copy link</span>
                  </button>

                  <!-- Share via System -->
                  <button class="flex flex-col items-center gap-2 group" @click="nativeShare">
                      <div class="w-14 h-14 bg-gray-100 dark:bg-zinc-800 rounded-full flex items-center justify-center group-hover:scale-105 transition-transform border border-gray-200 dark:border-zinc-700">
                          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-700 dark:text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                          </svg>
                      </div>
                      <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Share via...</span>
                  </button>

                  <!-- X / Twitter -->
                  <button class="flex flex-col items-center gap-2 group" @click="shareTo('twitter')">
                      <div class="w-14 h-14 bg-black rounded-full flex items-center justify-center group-hover:scale-105 transition-transform border border-gray-800">
                          <svg class="h-6 w-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                              <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                          </svg>
                      </div>
                      <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Twitter</span>
                  </button>

                  <!-- WhatsApp -->
                  <button class="flex flex-col items-center gap-2 group" @click="shareTo('whatsapp')">
                      <div class="w-14 h-14 bg-[#25D366] rounded-full flex items-center justify-center group-hover:scale-105 transition-transform border border-[#20bd5a]">
                          <svg class="h-7 w-7 text-white" fill="currentColor" viewBox="0 0 24 24">
                              <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                          </svg>
                      </div>
                      <span class="text-xs font-medium text-gray-600 dark:text-gray-400">WhatsApp</span>
                  </button>

                  <!-- Facebook -->
                  <button class="flex flex-col items-center gap-2 group" @click="shareTo('facebook')">
                      <div class="w-14 h-14 bg-[#1877F2] rounded-full flex items-center justify-center group-hover:scale-105 transition-transform border border-[#166fe5]">
                          <svg class="h-8 w-8 text-white" fill="currentColor" viewBox="0 0 24 24">
                              <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.791-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                          </svg>
                      </div>
                      <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Facebook</span>
                  </button>

                   <!-- Telegram -->
                  <button class="flex flex-col items-center gap-2 group" @click="shareTo('telegram')">
                      <div class="w-14 h-14 bg-[#229ED9] rounded-full flex items-center justify-center group-hover:scale-105 transition-transform border border-[#1f91c6]">
                          <svg class="h-7 w-7 text-white" fill="currentColor" viewBox="0 0 24 24">
                              <path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/>
                          </svg>
                      </div>
                      <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Telegram</span>
                  </button>

                  <!-- LinkedIn (Optional) -->
                  <!-- <button ... >LinkedIn</button> -->
              </div>
          </div>
       </div>

       <!-- Post Action Menu (Original) -->
       <div v-if="isMenuOpen" class="fixed inset-0 z-[60] bg-black/60 backdrop-blur-[1px] flex justify-center items-end md:items-center p-4 md:p-0" @click.self="isMenuOpen = false">
          <div class="w-full md:w-80 flex flex-col gap-2 animate-slide-up md:animate-scale-up">
             <!-- Actions Group -->
             <div class="bg-white dark:bg-dark-secondary rounded-xl overflow-hidden shadow-2xl">
                <!-- Owner Actions -->
                <template v-if="isOwner">
                     <button class="w-full p-4 text-left font-bold text-[0.95rem] text-red-500 hover:bg-red-50 dark:hover:bg-red-900/10 transition-colors flex items-center gap-3" @click="handleAction('Delete')">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                           <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Delete Post
                     </button>
                    <!-- Edit Placeholder (Future) -->
                    <!-- <button ...>Edit Post</button> -->
                </template>

                <button class="w-full p-4 text-left font-bold text-[0.95rem] border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors flex items-center gap-3 text-gray-900 dark:text-gray-100" @click="handleAction(isSaved ? 'Unsave' : 'Save')">
                   <svg v-if="!isSaved" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-900 dark:text-gray-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
                   </svg>
                   <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-900 dark:text-gray-100 fill-current" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
                   </svg>
                   {{ isSaved ? 'Unsave' : 'Save' }}
                </button>
                <!-- <button class="w-full p-4 text-left font-bold text-[0.95rem] border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors flex items-center gap-3 text-gray-900 dark:text-gray-100" @click="handleAction('Hide')">
                   <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-900 dark:text-gray-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                   </svg>
                   Hide
                </button> -->
                <button v-if="!isOwner" class="w-full p-4 text-left font-bold text-[0.95rem] text-red-500 border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors flex items-center gap-3" @click="handleAction('Report')">
                   <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                   </svg>
                   Report
                </button>
                <button class="w-full p-4 text-left font-bold text-[0.95rem] hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors flex items-center gap-3 text-gray-900 dark:text-gray-100" @click="handleAction('Copy Link')">
                   <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-900 dark:text-gray-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                   </svg>
                   Copy Link
                </button>
             </div>

             <!-- Cancel Button (Mobile) -->
             <div class="bg-white dark:bg-dark-secondary rounded-xl md:hidden shadow-sm">
                <button class="w-full p-4 text-center font-bold text-[0.95rem] hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors" @click="isMenuOpen = false">Cancel</button>
             </div>
          </div>
       </div>

       <CommentModal 
         :isOpen="isCommentModalOpen" 
         :post="post" 
         @close="isCommentModalOpen = false" 
       />
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, nextTick, onMounted, onUnmounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import ImageViewer from '../common/ImageViewer.vue'
import CommentModal from './CommentModal.vue'
import { usePostStore } from '../../stores/post'
import { useUserStore } from '../../stores/user'
import { useNotificationStore } from '../../stores/notification'
import ConfirmationModal from '../common/ConfirmationModal.vue'
import ReportModal from '../common/ReportModal.vue'
import { useVideoAutoplay } from '../../composables/useVideoAutoplay'

const props = defineProps({
  post: {
    type: Object,
    required: true
  }
})

const postStore = usePostStore()
const userStore = useUserStore()
const notificationStore = useNotificationStore()
const { registerVideo, unregisterVideo } = useVideoAutoplay()

const registeredVideos = new Set()
const handleVideoRef = (el) => {
  if (el) {
    registerVideo(el)
    registeredVideos.add(el)
  }
}

const viewingImages = ref([])
const initialIndex = ref(0)
const isMenuOpen = ref(false)
const isShareMenuOpen = ref(false)
const displayPost = ref(props.post)
const hasReplies = computed(() => displayPost.value.comments.length > 0)

watch(() => props.post, (newVal) => {
    displayPost.value = newVal
}, { deep: true })

// Real-time updates
onMounted(() => {
    // Delegate real-time listening to the store to ensure global state sync
    // This updates the store, which updates props.post, which updates displayPost via watcher
    postStore.listenForPostEvents(props.post.id)
})

onUnmounted(() => {
    registeredVideos.forEach(v => unregisterVideo(v))
    registeredVideos.clear()
    postStore.stopListening(props.post.id)
})

// Use backend-provided total comment count (includes all nested replies)
const commentCount = computed(() => {
    return props.post.total_comments_count || 0
})

// Interaction States
const isCommentModalOpen = ref(false)
const isReposted = ref(false)
const isSaved = computed(() => displayPost.value.isSaved || displayPost.value.is_saved)

// Modal States
const isDeleteModalOpen = ref(false)
const isHideModalOpen = ref(false)
const isReportModalOpen = ref(false)

const isOwner = computed(() => {
    return userStore.currentUser?.id == props.post.user?.id || userStore.currentUser?.id == props.post.user_id
})

const handleDeletePost = () => {
    // Using simple confirm for now, but feedback via toast
    if (confirm('Are you sure you want to delete this post?')) {
        postStore.deletePost(props.post.id)
        isMenuOpen.value = false
        notificationStore.notify('Post deleted! ✓', 'success')
    }
}

const slider = ref(null)
let isDown = false
let startX = 0
let scrollLeft = 0
let isDragging = false

const startDrag = (e) => {
  if (!slider.value) return 
  isDown = true
  isDragging = false
  startX = e.pageX - slider.value.offsetLeft
  scrollLeft = slider.value.scrollLeft
}

const onDrag = (e) => {
  if (!isDown) return
  e.preventDefault()
  const x = e.pageX - slider.value.offsetLeft
  const walk = (x - startX) * 2
  slider.value.scrollLeft = scrollLeft - walk
  if (Math.abs(walk) > 5) isDragging = true
}

const endDrag = () => {
  isDown = false
  setTimeout(() => { isDragging = false }, 0)
}

const handleClick = (index, event) => {
   if (isDragging) {
      event.preventDefault()
      event.stopPropagation()
      return
   }
   openImage(index)
}

const openImage = (index) => {
   // Normalize images to array
   const images = displayPost.value.images && displayPost.value.images.length > 0 
      ? displayPost.value.images 
      : (displayPost.value.image ? [displayPost.value.image] : [])
      
   viewingImages.value = images
   initialIndex.value = index
}

const closeImageViewer = () => {
   viewingImages.value = []
   initialIndex.value = 0
}

const handleAction = async (action) => {
   if (action === 'Copy Link') {
      try {
         await navigator.clipboard.writeText(`https://yourapp.com/post/${displayPost.value.id}`)
         notificationStore.notify('Link copied!', 'info')
      } catch (err) {
         console.error('Failed to copy', err)
      }
   } else if (action === 'Save' || action === 'Unsave') {
      await postStore.savePost(displayPost.value.id)
      notificationStore.notify(action === 'Save' ? 'Post saved' : 'Post unsaved', 'success')
   } else if (action === 'Hide') {
      isHideModalOpen.value = true
   } else if (action === 'Report') {
      isReportModalOpen.value = true
   } else if (action === 'Delete') {
       isDeleteModalOpen.value = true
   } else {
      notificationStore.notify(`${action} action triggered!`, 'info')
   }
   isMenuOpen.value = false
}

const confirmDelete = async () => {
   isDeleteModalOpen.value = false
   notificationStore.notify('Post deleted', 'success')
   // Small delay to show alert before post disappears
   setTimeout(async () => {
      await postStore.deletePost(displayPost.value.id)
   }, 300)
}

const confirmHide = async () => {
    await postStore.hidePost(displayPost.value.id)
    notificationStore.notify('Post hidden', 'info')
    isHideModalOpen.value = false
}

const submitReport = async (reason) => {
    await postStore.reportPost(displayPost.value.id, reason)
    notificationStore.notify('Report submitted', 'success')
}

// Post Actions
const handleLike = () => {
   postStore.likePost(displayPost.value.id)
}

const handleRepost = async () => {
   if (displayPost.value.isReposted || displayPost.value.is_reposted) {
       notificationStore.notify('Already reposted.', 'error')
       return
   }
   await postStore.repostPost(displayPost.value)
   if (displayPost.value.isReposted) {
       notificationStore.notify('Reposted to your profile! ✓', 'success')
   }
}

const handleShare = () => {
   isShareMenuOpen.value = true
}

const nativeShare = async () => {
   isShareMenuOpen.value = false
   if (navigator.share) {
      try {
         await navigator.share({
            title: `Post by ${displayPost.value.user.name}`,
            text: displayPost.value.content,
            url: window.location.href
         })
      } catch (err) {
         console.log('Share canceled')
      }
   }
}

const shareTo = (platform) => {
    isShareMenuOpen.value = false
    const text = encodeURIComponent(`Post by ${displayPost.value.user.name}: ${displayPost.value.content.substring(0, 100)}...`)
    const url = encodeURIComponent(window.location.origin + '/post/' + displayPost.value.id)
    
    let link = ''
    switch (platform) {
        case 'twitter':
            link = `https://twitter.com/intent/tweet?text=${text}&url=${url}`
            break
        case 'facebook':
            link = `https://www.facebook.com/sharer/sharer.php?u=${url}`
            break
        case 'whatsapp':
            link = `https://wa.me/?text=${text}%20${url}`
            break
        case 'telegram':
            link = `https://t.me/share/url?url=${url}&text=${text}`
            break
    }
    
    if (link) window.open(link, '_blank', 'width=600,height=400')
}

const isVideo = (src) => {
   return typeof src === 'string' && (src.startsWith('data:video') || src.match(/\.(mp4|webm|ogg)$/i))
}

const getAvatarUrl = (path) => {
  if (!path) return 'https://ui-avatars.com/api/?name=User&background=random'
  if (path.startsWith('http')) return path
  return `${import.meta.env.VITE_BACKEND_URL}/storage/${path}`
}

const router = useRouter()

const goToProfile = () => {
   if (props.post.user.username) {
       router.push(`/profile/${props.post.user.username}`)
   } else {
       router.push(`/profile/${props.post.user.id}`)
   }
}

const formatTimeAgo = (date) => {
  if (!date || date === 'Just now') return 'Just now'
  
  const now = new Date()
  const postDate = new Date(date)
  const diffInSeconds = Math.floor((now - postDate) / 1000)
  
  if (diffInSeconds < 60) return 'Just now'
  
  const diffInMinutes = Math.floor(diffInSeconds / 60)
  if (diffInMinutes < 60) return `${diffInMinutes}m`
  
  const diffInHours = Math.floor(diffInMinutes / 60)
  if (diffInHours < 24) return `${diffInHours}h`
  
  const diffInDays = Math.floor(diffInHours / 24)
  if (diffInDays < 7) return `${diffInDays}d`
  
  return postDate.toLocaleDateString()
}
</script>

<style scoped>
.hide-scrollbar::-webkit-scrollbar {
    display: none;
}
.hide-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}

/* Menu Animations */
@keyframes slideUp {
   from { transform: translateY(100%); }
   to { transform: translateY(0); }
}
.animate-slide-up {
   animation: slideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes scaleUp {
   from { transform: scale(0.95); opacity: 0; }
   to { transform: scale(1); opacity: 1; }
}
.md\:animate-scale-up {
   animation: scaleUp 0.2s ease-out;
}

@keyframes fadeInDown {
   from { opacity: 0; transform: translateY(-10px); }
   to { opacity: 1; transform: translateY(0); }
}
.animate-fade-in-down {
   animation: fadeInDown 0.2s ease-out;
}

.toast-leave-to {
   opacity: 0;
   transform: translate(-50%, 20px);
}
</style>


