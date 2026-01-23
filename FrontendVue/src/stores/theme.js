import { defineStore } from 'pinia'
import { ref, watch, onMounted } from 'vue'

export const useThemeStore = defineStore('theme', () => {
  // state: 'light' | 'dark' | 'system'
  const theme = ref(localStorage.getItem('theme-preference') || 'system')
  
  // Track system preference
  const systemDark = ref(window.matchMedia('(prefers-color-scheme: dark)').matches)

  // Update system preference listener
  const updateSystemPreference = (e) => {
    systemDark.value = e.matches
  }

  // Apply the theme class to HTML
  const applyTheme = () => {
    const isDark = theme.value === 'dark' || (theme.value === 'system' && systemDark.value)
    
    if (isDark) {
      document.documentElement.classList.add('dark')
    } else {
      document.documentElement.classList.remove('dark')
    }
  }

  const setTheme = (newTheme) => {
    theme.value = newTheme
    localStorage.setItem('theme-preference', newTheme)
    applyTheme()
  }

  const initTheme = () => {
    // Initial apply
    applyTheme()
    
    // Listen for system changes
    const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)')
    mediaQuery.addEventListener('change', updateSystemPreference)
    
    // Watch for state changes (if changed from other tabs or reactive changes)
    watch([theme, systemDark], () => {
      applyTheme()
    })
  }

  return {
    theme,
    setTheme,
    initTheme
  }
})
