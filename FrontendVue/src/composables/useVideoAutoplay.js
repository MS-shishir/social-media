import { ref, onMounted, onUnmounted } from 'vue'

const activeVideo = ref(null)
let playTimeout = null

const observerOptions = {
  root: null,
  rootMargin: '0px',
  threshold: 0.65 // Video must be at least 65% visible
}

const handleIntersection = (entries) => {
  entries.forEach((entry) => {
    const video = entry.target
    
    if (entry.isIntersecting) {
      // Clear any pending play assignments as we only want the most stable one
      if (playTimeout) clearTimeout(playTimeout)
      
      playTimeout = setTimeout(() => {
        // If this video is already playing, or we're still intersecting
        if (activeVideo.value === video) return
        
        // Pause current active video if it exists
        if (activeVideo.value && activeVideo.value !== video) {
          activeVideo.value.pause()
        }
        
        // Play the new video
        activeVideo.value = video
        video.muted = true // Requirements: "Videos should be muted by default"
        video.playsInline = true
        
        video.play().catch((err) => {
          // Browsers might block autoplay if no user interaction has occurred yet
          console.debug('Autoplay interaction pending:', err)
        })
      }, 150) // Debounce to handle "scrolling slows or stops"
    } else {
      // If the video that was playing leaves the viewport, pause it
      if (activeVideo.value === video) {
        video.pause()
        activeVideo.value = null
      }
    }
  })
}

let observer = null

// Singleton observer and visibility handling
if (typeof window !== 'undefined' && 'IntersectionObserver' in window) {
  observer = new IntersectionObserver(handleIntersection, observerOptions)
  
  document.addEventListener('visibilitychange', () => {
    if (document.hidden && activeVideo.value) {
      activeVideo.value.pause()
    } else if (!document.hidden && activeVideo.value) {
      // Resume only if it's still visible (observer will re-trigger if not)
      activeVideo.value.play().catch(() => {})
    }
  })
}

/**
 * Composable to manage video autoplay based on scroll and visibility.
 * Implements a single-active-player policy.
 */
export function useVideoAutoplay() {
  const registerVideo = (el) => {
    if (el && observer) {
      observer.observe(el)
    }
  }

  const unregisterVideo = (el) => {
    if (el && observer) {
      observer.unobserve(el)
      if (activeVideo.value === el) {
        activeVideo.value = null
      }
    }
  }

  return {
    registerVideo,
    unregisterVideo,
    activeVideo
  }
}
