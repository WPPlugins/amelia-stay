export type ThemeMode = 'light' | 'dark'

const THEME_STORAGE_KEY = 'ameliastay_theme'

export const useThemeStore = defineStore('theme', () => {
  const theme = ref<ThemeMode>('light')

  const applyTheme = (value: ThemeMode) => {
    if (value === 'dark') {
      document.body.classList.add('am-theme-dark')
      document.documentElement.style.backgroundColor = '#10161e'
      return
    }

    document.body.classList.remove('am-theme-dark')
    document.documentElement.style.backgroundColor = '#f7f9fc'
  }

  const initTheme = () => {
    const savedTheme = window.localStorage.getItem(THEME_STORAGE_KEY)
    theme.value = savedTheme === 'dark' ? 'dark' : 'light'
    applyTheme(theme.value)
  }

  const isDarkMode = computed(() => theme.value === 'dark')

  watch(theme, (value) => {
    window.localStorage.setItem(THEME_STORAGE_KEY, value)
    applyTheme(value)
  })

  return {
    initTheme,
    isDarkMode,
    theme,
  }
})
