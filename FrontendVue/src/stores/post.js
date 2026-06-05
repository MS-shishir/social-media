import { defineStore } from "pinia";
import { ref, computed } from "vue";
import api from "../services/api";
import { useAuthStore } from "./auth";


export const usePostStore = defineStore("post", () => {
  const posts = ref([]);
  const uploadingPosts = ref([]); // Background uploads
  const loading = ref(false);

  // Mock Data Generator
  const generatePosts = (count = 5) => {
    return Array.from({ length: count }, (_, i) => {
      const hasImages = Math.random() > 0.3;
      const imageCount = hasImages ? Math.floor(Math.random() * 4) + 1 : 0;
      const images = Array.from(
        { length: imageCount },
        () => `https://picsum.photos/600/400?random=${Math.random()}`
      );

      // Generate mock comments
      const commentCount = Math.floor(Math.random() * 5);
      const comments = Array.from({ length: commentCount }, (_, j) => ({
        id: Date.now() + i + j,
        user: {
          name: ["Alice", "Bob", "Charlie", "David"][
            Math.floor(Math.random() * 4)
          ],
          avatar: `https://i.pravatar.cc/150?img=${Math.floor(
            Math.random() * 50
          )}`,
        },
        text: [
          "Great post!",
          "Amazing!",
          "Love this.",
          "Interesting view within Vue.",
        ][Math.floor(Math.random() * 4)],
        time: `${Math.floor(Math.random() * 10)}m`,
        replies: [],
        likes: Math.floor(Math.random() * 10),
        isLiked: false,
      }));

      return {
        id: Date.now() + i,
        user: {
          name: [
            "Elon Musk",
            "Mark Zuckerberg",
            "Jane Doe",
            "John Smith",
            "Alice Johnson",
          ][Math.floor(Math.random() * 5)],
          avatar: `https://i.pravatar.cc/150?img=${Math.floor(
            Math.random() * 50
          )}`,
        },
        time: `${Math.floor(Math.random() * 24)}h`,
        content: [
          "Just launched a new rocket! 🚀",
          "Metaverse is getting better every day.",
          "Loving the new Vue 3 features.",
          "Who wants to go for a hike?",
          "Coffee time! ☕",
        ][Math.floor(Math.random() * 5)],
        images: images,
        image: images.length > 0 ? images[0] : null,
        likes: Math.floor(Math.random() * 1000),
        comments: comments, // Array of objects
        shares: Math.floor(Math.random() * 50),
        isLiked: false,
      };
    });
  };

  const pagination = ref({
    currentPage: 1,
    lastPage: 1,
    total: 0,
  });

  const fetchPosts = async (page = 1) => {
    // Only show full skeleton on first load, not on infinite scroll
    if (page === 1) {
      loading.value = true;
    } else {
      loading.value = true; // subtle spinner at bottom
    }

    try {
      const response = await api.get(`/feed?page=${page}`);

      const feedData = response.data.data;
      const meta = response.data;

      pagination.value = {
        currentPage: meta.current_page,
        lastPage: meta.last_page,
        total: meta.total,
      };

      // Helper for recursive mapping
      const mapComment = (comment) => ({
          ...comment,
          text: comment.content || comment.text,
          is_hidden: comment.is_hidden || false,
          isLiked: comment.is_liked || false,
          likes: comment.likes_count || comment.likes || 0,
          replies: Array.isArray(comment.replies) ? comment.replies.map(mapComment) : []
      });

      // Helper for recursively mapping posts (including original_post)
      const mapPost = (post) => {
          const mapped = {
              ...post,
              isLiked: post.is_liked || false,
              isReposted: post.is_reposted || false,
              likes: post.likes_count || post.likes?.length || 0,
              shares: post.repost_count || post.reposts_count || post.shares || 0,
              comments: Array.isArray(post.comments) ? post.comments.map(mapComment) : []
          };
          
          if (post.original_post) {
              mapped.original_post = mapPost(post.original_post);
          }
          
          return mapped; 
      };

      // Map backend data to frontend format
      const mappedPosts = feedData.map(mapPost);

      if (page === 1) {
        posts.value = mappedPosts;
      } else {
        posts.value = [...posts.value, ...mappedPosts];
      }

      // Automatically subscribe to new posts for real-time events
      mappedPosts.forEach(post => listenForPostEvents(post.id));
    } catch (error) {
      console.warn("API Error (Feed):", error);
      // No artificial delay — fail fast
      if (posts.value.length === 0) {
        posts.value = generatePosts(10);
      }

    } finally {
      loading.value = false;
    }
  };

  const fetchUserPosts = async (userId) => {
    loading.value = true;
    try {
      const response = await api.get(`/users/${userId}/posts`);
      const rawData = response.data.data ? response.data.data : response.data;
      
      // Use same mapping logic
      const mapComment = (comment) => ({
          ...comment,
          text: comment.content || comment.text,
          is_hidden: comment.is_hidden || false,
          isLiked: comment.is_liked || false,
          likes: comment.likes_count || comment.likes || 0,
          replies: Array.isArray(comment.replies) ? comment.replies.map(mapComment) : []
      });
      
      const mapPost = (post) => {
          const mapped = {
              ...post,
              isLiked: post.is_liked || false,
              isReposted: post.is_reposted || false,
              likes: post.likes_count || post.likes?.length || 0,
              shares: post.repost_count || post.reposts_count || post.shares || 0,
              comments: Array.isArray(post.comments) ? post.comments.map(mapComment) : []
          };
          
          if (post.original_post) {
               mapped.original_post = mapPost(post.original_post);
          }
          return mapped;
      };

      const mappedPosts = rawData.map(mapPost);

      // subscribe to real-time events for these posts
      mappedPosts.forEach(post => listenForPostEvents(post.id));

      // CRITICAL: Update global store state so ProfileView displays these posts 
      // and actions (like, comment) work on them.
      posts.value = mappedPosts;
      
      return mappedPosts;
    } catch (error) {
      console.warn("API Error (User Posts):", error);
      posts.value = []; // Clear posts if error/empty to avoid showing Feed
      return [];
    } finally {
      loading.value = false;
    }
  };

  const createPost = async (content, images = [], privacy = 'public') => {
    const tempId = Date.now();
    const newUpload = {
      id: tempId,
      content,
      images, // Raw previews for display
      progress: 0,
      status: 'uploading'
    };
    
    uploadingPosts.value.unshift(newUpload);

    const newPostData = {
      content,
      images,
      privacy,
    };

    try {
      const response = await api.post("/posts", newPostData, {
        onUploadProgress: (progressEvent) => {
           if (progressEvent.total) {
              const percentCompleted = Math.round((progressEvent.loaded * 100) / progressEvent.total);
              const up = uploadingPosts.value.find(p => p.id === tempId);
              if (up) up.progress = percentCompleted;
           }
        }
      });
      
      const mapComment = (comment) => ({
          ...comment,
          text: comment.content || comment.text,
          is_hidden: comment.is_hidden || false,
          isLiked: comment.is_liked || false,
          likes: comment.likes_count || comment.likes || 0,
          replies: Array.isArray(comment.replies) ? comment.replies.map(mapComment) : []
      });
      
      const mapPost = (post) => {
          const mapped = {
              ...post,
              isLiked: post.is_liked || false,
              isReposted: post.is_reposted || false,
              likes: post.likes_count || post.likes?.length || 0,
              shares: post.repost_count || post.reposts_count || post.shares || 0,
              comments: Array.isArray(post.comments) ? post.comments.map(mapComment) : []
          };
          
          if (post.original_post) {
               mapped.original_post = mapPost(post.original_post);
          }
          return mapped;
      };

      const newPost = mapPost(response.data.new_post);
      
      // Remove from uploading list and add to real posts
      uploadingPosts.value = uploadingPosts.value.filter(p => p.id !== tempId);
      posts.value.unshift(newPost);
      return newPost;
    } catch (error) {
      console.warn("API Error (Create Post):", error);
      const up = uploadingPosts.value.find(p => p.id === tempId);
      if (up) {
        up.status = 'error';
      }
      throw error;
    }
  };

  const removeUploadingPost = (id) => {
    uploadingPosts.value = uploadingPosts.value.filter(p => p.id !== id);
  };

  const likePost = async (postId) => {
    const post = posts.value.find((p) => p.id === postId);
    if (post) {
      // Optimistic UI update
      const previousState = { isLiked: post.isLiked, likes: post.likes };
      post.isLiked = !post.isLiked;
      post.likes += post.isLiked ? 1 : -1;

      try {
        await api.post(`/posts/${postId}/like`);
      } catch (error) {
        // Revert on failure
        console.error("Failed to like post:", error);
        post.isLiked = previousState.isLiked;
        post.likes = previousState.likes;
      }
    }
  };

  const addComment = async (postId, text, currentUser = null) => {
    const post = posts.value.find((p) => p.id === postId);
    if (!post) return;

    // Optimistic UI Update (Temporary ID)
    const tempId = Date.now();
    const newComment = {
      id: tempId,
      user: {
        name: currentUser?.name || "You",
        avatar: currentUser?.avatar || "https://ui-avatars.com/api/?name=You",
      },
      text: text, // Assuming frontend uses 'text', backend uses 'content' -> we need to map
      content: text, // Backend field
      time: "Just now",
      replies: [],
      likes: 0,
      isLiked: false,
    };
    
    post.comments.push(newComment);

    try {
      const response = await api.post(`/posts/${postId}/comment`, { content: text });
      
      // Update with real data from server
      const index = post.comments.findIndex(c => c.id === tempId);
      if (index !== -1) {
         post.comments[index] = {
            ...response.data,
            text: response.data.content, // Map backend 'content' to frontend 'text'
            replies: [] 
         };
      }
    } catch (error) {
       console.error("Failed to add comment:", error);
       // Revert
       const index = post.comments.findIndex(c => c.id === tempId);
       if (index !== -1) post.comments.splice(index, 1);
    }
  };

  const replyToComment = async (postId, commentId, text, currentUser = null) => {
    const post = posts.value.find((p) => p.id === postId);
    if (post) {
      // Recursive search for the comment
      const findComment = (comments) => {
        for (const c of comments) {
          if (c.id === commentId) return c;
          if (c.replies && c.replies.length > 0) {
            const found = findComment(c.replies);
            if (found) return found;
          }
        }
        return null;
      };
      
      const comment = findComment(post.comments);
      
      if (comment) {
        // Ensure replies array exists
        if (!comment.replies) comment.replies = [];
        
        // Optimistic UI Update
        const tempId = Date.now();
        const newReply = {
          id: tempId,
          user: {
            name: currentUser?.name || "You",
            avatar: currentUser?.avatar || "https://ui-avatars.com/api/?name=You",
          },
          text: text,
          content: text,
          time: "Just now",
          likes: 0,
          isLiked: false,
          replies: []
        };
        comment.replies = [...comment.replies, newReply];
        
        try {
           const response = await api.post(`/posts/${postId}/comment`, {
               content: text,
               parent_id: commentId
           });
           
           // Update with real data
           const index = comment.replies.findIndex(r => r.id === tempId);
           if (index !== -1) {
              comment.replies[index] = {
                  ...response.data,
                  text: response.data.content,
                  content: response.data.content,
                  isLiked: response.data.is_liked || false,
                  likes: response.data.likes_count || 0,
                  replies: response.data.replies || []
              };
           }
        } catch (error) {
           console.error("Failed to reply:", error);
           // Revert
           const index = comment.replies.findIndex(r => r.id === tempId);
           if (index !== -1) {
             comment.replies = comment.replies.filter(r => r.id !== tempId);
           }
        }
      }
    }
  };

  const likeComment = async (postId, commentId) => {
    const post = posts.value.find((p) => p.id === postId);
    if (post) {
      // Recursive search function
      const findCommentRecursive = (comments) => {
        for (const c of comments) {
            if (c.id === commentId) return c;
            if (c.replies && c.replies.length > 0) {
                const found = findCommentRecursive(c.replies);
                if (found) return found;
            }
        }
        return null;
      };

      const targetComment = findCommentRecursive(post.comments);

      if (targetComment) {
        // Optimistic
        const previousState = { isLiked: targetComment.isLiked, likes: targetComment.likes };
        targetComment.isLiked = !targetComment.isLiked;
        targetComment.likes += targetComment.isLiked ? 1 : -1; // Handle string/number issue if present
        
        try {
            await api.post(`/comments/${commentId}/like`);
        } catch (error) {
            console.error("Failed to like comment:", error);
            targetComment.isLiked = previousState.isLiked;
            targetComment.likes = previousState.likes;
        }
      }
    }
  };

  const repostPost = async (originalPost) => {
    // Optimistic Update
    const post = posts.value.find((p) => p.id === originalPost.id);
    if (!post) return;

    const previousState = {
        isReposted: post.is_reposted,
        shares: post.shares
    };

    // If already reposted, do nothing locally (or maybe show error?)
    if (post.isReposted || post.is_reposted) {
         // User requested to disable untoggling
         return; 
    }

    // Optimistic Update: Add repost
    post.isReposted = true;
    post.is_reposted = true;
    post.shares++;

    try {
        const response = await api.post(`/posts/${originalPost.id}/repost`);
        
        // Align with server response
        post.isReposted = response.data.is_reposted;
        post.is_reposted = response.data.is_reposted;
        post.shares = response.data.repost_count;
        
        // Add the new repost to the feed immediately if returned
        if (response.data.new_post) {
             // Helper for recursively mapping posts (including original_post)
            const mapComment = (comment) => ({
                ...comment,
                text: comment.content || comment.text,
                is_hidden: comment.is_hidden || false,
                isLiked: comment.is_liked || false,
                likes: comment.likes_count || comment.likes || 0,
                replies: Array.isArray(comment.replies) ? comment.replies.map(mapComment) : []
            });
            
            const mapPost = (post) => {
                const mapped = {
                    ...post,
                    isLiked: post.is_liked || false,
                    isReposted: post.is_reposted || false,
                    likes: post.likes_count || post.likes?.length || 0,
                    shares: post.repost_count || post.reposts_count || post.shares || 0,
                    comments: Array.isArray(post.comments) ? post.comments.map(mapComment) : []
                };
                
                if (post.original_post) {
                    mapped.original_post = mapPost(post.original_post);
                }
                
                return mapped; 
            };

            const newMappedPost = mapPost(response.data.new_post);
            posts.value.unshift(newMappedPost);
        }

    } catch (error) {
        console.error("Failed to repost:", error);
        // Revert
        post.isReposted = previousState.isReposted;
        post.is_reposted = previousState.isReposted;
        post.shares = previousState.shares;
    }
  };

  const savePost = async (postId) => {
    const post = posts.value.find(p => p.id === postId);
    if (!post) return;

    // Optimistic toggle
    const wasSaved = post.isSaved || post.is_saved;
    post.isSaved = !wasSaved;
    post.is_saved = !wasSaved;

    try {
        const response = await api.post(`/posts/${postId}/save`);
        
        post.isSaved = response.data.is_saved;
        post.is_saved = response.data.is_saved;
        
        // If we are currently viewing the "Saved" tab (though state management for that is in component), 
        // we might want to refresh, but for now just updating the post object is enough.
    } catch (error) {
        console.error("Failed to save post:", error);
        // Revert
        post.isSaved = wasSaved;
        post.is_saved = wasSaved;
    }
  };

  const fetchUserReposts = async (userId) => {
     loading.value = true;
     try {
         const response = await api.get(`/users/${userId}/reposts`);
         const rawData = response.data.data ? response.data.data : response.data;
         // reused mapping logic
         const mapComment = (comment) => ({ ...comment, text: comment.content||comment.text, is_hidden: comment.is_hidden||false, isLiked: comment.is_liked||false, likes: comment.likes_count||comment.likes||0, replies: Array.isArray(comment.replies)?comment.replies.map(mapComment):[] });
         const mapPost = (post) => {
             const mapped = { ...post, isLiked: post.is_liked||false, isReposted: post.is_reposted||false, isSaved: post.is_saved||false, likes: post.likes_count||post.likes?.length||0, shares: post.repost_count||post.reposts_count||post.shares||0, comments: Array.isArray(post.comments)?post.comments.map(mapComment):[] };
             if(post.original_post) mapped.original_post = mapPost(post.original_post);
             return mapped;
         };
         posts.value = rawData.map(mapPost);
         return posts.value;
     } catch(e) { console.error(e); return []; } finally { loading.value = false; }
  };

  const fetchUserSavedPosts = async (userId) => {
     loading.value = true;
     try {
         const response = await api.get(`/users/${userId}/saved`);
         const rawData = response.data.data ? response.data.data : response.data;
         const mapComment = (comment) => ({ ...comment, text: comment.content||comment.text, is_hidden: comment.is_hidden||false, isLiked: comment.is_liked||false, likes: comment.likes_count||comment.likes||0, replies: Array.isArray(comment.replies)?comment.replies.map(mapComment):[] });
         const mapPost = (post) => {
             const mapped = { ...post, isLiked: post.is_liked||false, isReposted: post.is_reposted||false, isSaved: post.is_saved||false, likes: post.likes_count||post.likes?.length||0, shares: post.repost_count||post.reposts_count||post.shares||0, comments: Array.isArray(post.comments)?post.comments.map(mapComment):[] };
             if(post.original_post) mapped.original_post = mapPost(post.original_post);
             return mapped;
         };
         posts.value = rawData.map(mapPost);
         return posts.value;
     } catch(e) { console.error(e); return []; } finally { loading.value = false; }
  };

  const fetchUserPrivatePosts = async (userId) => {
     loading.value = true;
     try {
         const response = await api.get(`/users/${userId}/private`);
         const rawData = response.data.data ? response.data.data : response.data;
         const mapComment = (comment) => ({ ...comment, text: comment.content||comment.text, is_hidden: comment.is_hidden||false, isLiked: comment.is_liked||false, likes: comment.likes_count||comment.likes||0, replies: Array.isArray(comment.replies)?comment.replies.map(mapComment):[] });
         const mapPost = (post) => {
             const mapped = { ...post, isLiked: post.is_liked||false, isReposted: post.is_reposted||false, isSaved: post.is_saved||false, likes: post.likes_count||post.likes?.length||0, shares: post.repost_count||post.reposts_count||post.shares||0, comments: Array.isArray(post.comments)?post.comments.map(mapComment):[] };
             if(post.original_post) mapped.original_post = mapPost(post.original_post);
             return mapped;
         };
         posts.value = rawData.map(mapPost);
         return posts.value;
     } catch(e) { console.error(e); return []; } finally { loading.value = false; }
  };

  const editComment = async (postId, commentId, newText) => {
    const post = posts.value.find((p) => p.id === postId);
    if (!post) return;

    // Find comment in top-level or nested replies
    let targetComment = post.comments.find((c) => c.id === commentId);
    if (!targetComment) {
      for (const c of post.comments) {
        if (c.replies) {
          const reply = c.replies.find((r) => r.id === commentId);
          if (reply) {
            targetComment = reply;
            break;
          }
        }
      }
    }

    if (targetComment) {
      const previousText = targetComment.text || targetComment.content;
      
      // Optimistic update
      targetComment.text = newText;
      targetComment.content = newText;

      try {
        await api.put(`/comments/${commentId}`, { content: newText });
      } catch (error) {
        console.error("Failed to edit comment:", error);
        // Revert on failure
        targetComment.text = previousText;
        targetComment.content = previousText;
      }
    }
  };

  const deleteComment = async (postId, commentId) => {
    const post = posts.value.find((p) => p.id == postId);
    if (!post) return;

    // Find and remove comment - use filter for reactivity
    // Use loose equality for ID matching
    const commentIndex = post.comments.findIndex((c) => c.id == commentId);
    if (commentIndex !== -1) {
      // Store for potential revert
      const deletedComment = post.comments[commentIndex];
      
      // Create new array without the deleted comment (triggers reactivity)
      post.comments = post.comments.filter((c) => c.id != commentId);
      
      try {
        await api.delete(`/comments/${commentId}`);
      } catch (error) {
        console.error("Failed to delete comment:", error);
        // Revert by creating new array with comment added back
        post.comments = [...post.comments, deletedComment];
      }
    } else {
      // Search in nested replies
      for (const c of post.comments) {
        if (c.replies) {
          const replyIndex = c.replies.findIndex((r) => r.id == commentId);
          if (replyIndex !== -1) {
            const deletedReply = c.replies[replyIndex];
            
            // Create new array without the deleted reply (triggers reactivity)
            c.replies = c.replies.filter((r) => r.id != commentId);
            
            try {
              await api.delete(`/comments/${commentId}`);
            } catch (error) {
              console.error("Failed to delete reply:", error);
              // Revert
              c.replies = [...c.replies, deletedReply];
            }
            break;
          }
        }
      }
    }
  };

  const hideComment = async (postId, commentId) => {
    const post = posts.value.find((p) => p.id == postId);
    if (!post) return;

    const toggleHidden = (commentsList) => {
      const comment = commentsList.find(c => c.id == commentId);
      if (comment) {
        // Create new object ref to trigger reactivity if simple mutation fails
        comment.is_hidden = !comment.is_hidden;
        return true;
      }
      return false;
    };

    // Try finding in top-level
    let found = toggleHidden(post.comments);
    
    if (!found) {
      // Search in nested replies
      for (const c of post.comments) {
        if (c.replies && toggleHidden(c.replies)) {
          found = true;
          break;
        }
      }
    }

    if (found) {
       try {
         // Toggle on backend (assuming backend handles toggle or we send status)
         await api.post(`/comments/${commentId}/hide`);
       } catch (error) {
         console.error("Failed to hide/unhide comment:", error);
         // Revert if needed (calling toggleHidden again)
         toggleHidden(post.comments) || post.comments.some(c => c.replies && toggleHidden(c.replies));
       }
    }
  };

  const deletePost = async (postId) => {
    // Optimistic Delete
    const index = posts.value.findIndex(p => p.id == postId);
    if (index !== -1) {
       const deletedPost = posts.value[index];
       posts.value.splice(index, 1);
       
       try {
          await api.delete(`/posts/${postId}`);
       } catch (error) {
          console.error("Failed to delete post:", error);
          // Revert
          posts.value.splice(index, 0, deletedPost);
       }
    }
  };

  // --- Real-time Newsfeed Logic ---
  const hasNewPosts = ref(false);
  const newPostsBuffer = ref([]);

  const listenForNewPosts = () => {
    if (typeof window === 'undefined' || !window.Echo) return;

    try {
      window.Echo.channel('posts')
        .listen('.post.created', (e) => {
          const authStore = useAuthStore();
          // Don't show "New Posts" for our own posts
          if (e.post.user_id === authStore.user?.id) return;
          
          // Check if post already exists
          if (!posts.value.some(p => p.id === e.post.id)) {
            hasNewPosts.value = true;
            if (!newPostsBuffer.value.some(p => p.id === e.post.id)) {
              newPostsBuffer.value.unshift(e.post);
            }
          }
        });
    } catch (e) {
      console.warn('Echo listener failed for newsfeed:', e);
    }
  };

  const stopListeningForNewPosts = () => {
    if (typeof window !== 'undefined' && window.Echo) {
      window.Echo.leave('posts');
    }
  };
  const showNewPosts = () => {
    if (newPostsBuffer.value.length > 0) {
      posts.value = [...newPostsBuffer.value, ...posts.value];
      newPostsBuffer.value = [];
      hasNewPosts.value = false;
      
      // Scroll to top
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  };

  const listenForPostEvents = (postId) => {
    if (typeof window === 'undefined' || !window.Echo) return;

    try {
      const channel = window.Echo.channel(`post.${postId}`);
    
    channel
      .listen('.comment.posted', (e) => {
         const post = posts.value.find(p => p.id == postId);
         if (post) {
             // Check if comment already exists (optimistic update conflict)
             const exists = post.comments.find(c => c.id == e.comment.id);
             if (!exists) {
                 // Recursive mapper for comment structure
                 const mapComment = (comment) => ({
                     ...comment,
                     text: comment.content || comment.text,
                     is_hidden: comment.is_hidden || false,
                     isLiked: comment.is_liked || false,
                     likes: comment.likes_count || comment.likes || 0,
                     replies: Array.isArray(comment.replies) ? comment.replies.map(mapComment) : []
                 });

                 const newComment = mapComment(e.comment);
                
                if (newComment.parent_id) {
                    console.log('This is a REPLY with parent_id:', newComment.parent_id);
                    // Find parent comment recursively
                    const findComment = (list, id) => {
                        for (const c of list) {
                            if (c.id == id) return c;
                            if (c.replies && c.replies.length > 0) {
                                const found = findComment(c.replies, id);
                                if (found) return found;
                            }
                        }
                        return null;
                    };
                    const parent = findComment(post.comments, newComment.parent_id);
                    
                    if (parent) {
                        console.log('Found parent comment, adding reply');
                        if (!parent.replies) parent.replies = [];
                        // Check duplicate in replies
                        if (!parent.replies.find(r => r.id == newComment.id)) {
                             // Trigger reactivity by creating new array
                             parent.replies = [...parent.replies, newComment];
                             console.log('Reply added! Parent now has', parent.replies.length, 'replies');
                             
                             // CRITICAL: Force Vue to detect nested change by reassigning post.comments
                             post.comments = [...post.comments];
                             
                             // Update backend count manually
                             if (post.total_comments_count !== undefined) {
                                 post.total_comments_count += 1;
                             }
                        }
                    } else {
                        console.warn('Parent comment not found for parent_id:', newComment.parent_id);
                    }
                } else {
                    console.log('This is a TOP-LEVEL comment');
                    // Top-level comment - trigger reactivity
                    post.comments = [...post.comments, newComment];
                    
                    // Update backend count manually
                    if (post.total_comments_count !== undefined) {
                        post.total_comments_count += 1;
                    }
                }
             }
         }
      })
      .listen('.comment.liked', (e) => {
          const post = posts.value.find(p => p.id == postId);
          if (post) {
               const updateLikeInList = (list) => {
                   const comment = list.find(c => c.id == e.commentId);
                   if (comment) {
                       comment.likes = e.likesCount;
                       // Optional: isLiked logic if we trust userId
                       // if (e.userId == currentUser.id) ...
                       return true;
                   }
                   return false;
               };

               if (!updateLikeInList(post.comments)) {
                   const recursiveLike = (comments) => {
                        for (const c of comments) {
                            if (c.replies) {
                                if (updateLikeInList(c.replies)) return true;
                                if (recursiveLike(c.replies)) return true;
                            }
                        }
                        return false;
                   };
                   recursiveLike(post.comments);
               }
          }
      })
      .listen('.comment.updated', (e) => {
         const post = posts.value.find(p => p.id == postId);
         if (post) {
             const updateCommentInList = (list) => {
                 const comment = list.find(c => c.id == e.comment.id);
                 if (comment) {
                     comment.content = e.comment.content;
                     comment.text = e.comment.content;
                     return true;
                 }
                 return false;
             };

             if (!updateCommentInList(post.comments)) {
                 // Check replies recursively
                  const recursiveUpdate = (comments) => {
                      for (const c of comments) {
                          if (c.replies) {
                              if (updateCommentInList(c.replies)) return true;
                              if (recursiveUpdate(c.replies)) return true;
                          }
                      }
                      return false;
                  };
                  recursiveUpdate(post.comments);
             }
         }
      })
      .listen('.comment.deleted', (e) => {
         const post = posts.value.find(p => p.id == postId);
         if (post) {
             const removeCommentFromList = (list) => {
                 const initialLen = list.length;
                 const filtered = list.filter(c => c.id != e.commentId);
                 if (filtered.length !== initialLen) {
                     return filtered;
                 }
                 return null;
             };

             // Try top level
             const newList = removeCommentFromList(post.comments);
             if (newList) {
                 post.comments = newList;
             } else {
                 // Recursive check
                 const recursiveDelete = (comments) => {
                     for (const c of comments) {
                         if (c.replies) {
                              const newReplies = removeCommentFromList(c.replies);
                              if (newReplies) {
                                  c.replies = newReplies;
                                  return true;
                              }
                              if (recursiveDelete(c.replies)) return true;
                         }
                     }
                     return false;
                 };
                 recursiveDelete(post.comments);
             }
         }
      })
      .listen('.comment.hidden', (e) => {
          const post = posts.value.find(p => p.id == postId);
          if (post) {
             const updateRecursive = (list) => {
                  for (const c of list) {
                      if (c.id == e.comment.id) {
                          c.is_hidden = e.comment.is_hidden;
                          return true;
                      }
                      if (c.replies && c.replies.length > 0) {
                          if (updateRecursive(c.replies)) return true;
                      }
                  }
                  return false;
             };
             
             updateRecursive(post.comments);
          }
      })
      .listen('.post.liked', (e) => {
          const post = posts.value.find(p => p.id == postId);
          if (post) {
             post.likes = e.likesCount;
          }
      })
      .listen('.post.reposted', (e) => {
           const post = posts.value.find(p => p.id == postId);
           if (post) {
               post.shares = e.repostCount;
           }
      })
      .listen('.post.deleted', (e) => {
          if (postId == e.postId) {
             const index = posts.value.findIndex(p => p.id == e.postId);
             if (index !== -1) {
                 posts.value.splice(index, 1);
             }
          }
      });
    } catch (e) {
      console.warn('Echo listener failed for post:', postId, e);
    }
  };

  const listenForProfilePosts = (userId) => {
      if (typeof window === 'undefined' || !window.Echo) return;

      try {
        window.Echo.channel(`profile.${userId}`)
          .listen('.post.created', (e) => {
              if (!posts.value.find(p => p.id === e.post.id)) {
                  const newPost = {
                      ...e.post,
                      isLiked: false, 
                      likes: 0,
                      comments: [],
                      shares: 0
                  };
                  posts.value.unshift(newPost);
              }
          });
    } catch (e) {
      console.warn('Echo listener failed for profile:', userId, e);
    }
  };


  const stopListeningForProfile = (userId) => {
      if (typeof window !== 'undefined' && window.Echo) {
          window.Echo.leave(`profile.${userId}`);
      }
  };

  const stopListening = (postId) => {
      if (typeof window !== 'undefined' && window.Echo) {
          window.Echo.leave(`post.${postId}`);
      }
  };


  const hidePost = async (postId) => {
    try {
        const response = await api.post(`/posts/${postId}/hide`);
        // If hidden, remove from local list for immediate feedback
        if (response.data.is_hidden) {
            const index = posts.value.findIndex(p => p.id === postId);
            if(index !== -1) posts.value.splice(index, 1);
        }
    } catch (e) { console.error(e); }
  };

  const reportPost = async (postId, reason = 'inappropriate') => {
      try {
          await api.post(`/posts/${postId}/report`, { reason });
      } catch (e) { console.error(e); }
  };

  const init = () => {
    try {
      const authStore = useAuthStore();
      if (authStore.isAuthenticated) {
        listenForNewPosts();
      }
    } catch (e) {
      console.error("PostStore init failed:", e);
    }
  };

  return {
    posts,
    uploadingPosts,
    loading,
    pagination,
    fetchPosts,
    fetchUserPosts,
    createPost,
    removeUploadingPost,
    likePost,
    addComment,
    replyToComment,
    likeComment,
    repostPost,
    editComment,
    deleteComment,
    deletePost,
    hideComment,
    // Real-time exports
    hasNewPosts,
    newPostsBuffer,
    showNewPosts,
    init,
    listenForPostEvents,
    stopListening,
    listenForProfilePosts,
    stopListeningForProfile,
    listenForNewPosts,
    stopListeningForNewPosts,
    // New tab actions
    savePost,
    fetchUserReposts,
    fetchUserSavedPosts,
    fetchUserPrivatePosts,
    // Actions
    hidePost,
    reportPost
  };
});
