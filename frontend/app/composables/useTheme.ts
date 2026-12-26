export function useTheme() {
  const cookie = useCookie<'light' | 'dark' | null>('theme', { maxAge: 31536000, sameSite: 'lax' })
  const theme = useState('theme', () => cookie.value ?? null)

  function toggleTheme() {
    const isDark = theme.value
        ? theme.value === 'dark'
        : matchMedia('(prefers-color-scheme: dark)').matches
    theme.value = cookie.value = isDark ? 'light' : 'dark'
  }

  return { theme, toggleTheme }
}