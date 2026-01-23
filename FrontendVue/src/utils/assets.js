const BACKEND_URL = import.meta.env.VITE_BACKEND_URL || 'http://localhost:8000'

/**
 * Constructs a full URL for an image/asset from the backend storage.
 * @param {string} path - The relative storage path
 * @param {string} defaultImage - Fallback image if path is missing
 * @returns {string} - Full URL
 */
export const getImageUrl = (path, defaultImage = '') => {
  if (!path) return defaultImage
  
  // If already a full URL or data URI, return as is
  if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('data:')) {
    return path
  }
  
  // Construct full URL with backend URL and storage prefix
  // Remove leading slash if present in path
  const cleanPath = path.startsWith('/') ? path.substring(1) : path
  return `${BACKEND_URL}/storage/${cleanPath}`
}

/**
 * Formats a user object to ensure avatar and cover URLs are correct.
 * @param {object} user - User object from backend
 * @returns {object} - Processed user object
 */
export const formatUserAssets = (user) => {
  if (!user) return user
  
  const defaultAvatar = `https://ui-avatars.com/api/?name=${encodeURIComponent(user.name || 'User')}&background=1877F2&color=fff&size=150`
  
  return {
    ...user,
    avatar: getImageUrl(user.avatar, defaultAvatar),
    cover: getImageUrl(user.cover || user.cover_photo, 'https://images.unsplash.com/photo-1557683316-973673baf926?w=1000&h=400&fit=crop'),
    profileViews: user.profile_views_count || user.profile_views || 0,
    friendsCount: user.friends_count || 0
  }
}
