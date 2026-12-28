type Theme = 'light' | 'dark'

export function useTheme() {
  const cookie = useCookie<Theme | null>('theme', { maxAge: 31536000, sameSite: 'lax' })
  const theme = useState<Theme | null>('theme', () =>
    cookie.value === 'light' || cookie.value === 'dark' ? cookie.value : null,
  )

  function toggleTheme() {
    const isDark = theme.value === null
      ? window.matchMedia('(prefers-color-scheme: dark)').matches
      : theme.value === 'dark'
    theme.value = isDark ? 'light' : 'dark'
    cookie.value = theme.value
  }

  return { theme, toggleTheme }
}
