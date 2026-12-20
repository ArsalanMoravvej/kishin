interface CurrentAccount {
  phone: string | null
  can_manage_menu: boolean
}

export function useKishinAccount() {
  const account = useState('kishin-account-phone', () => '')
  const canManageMenu = useState('kishin-account-manage-menu', () => false)
  const accountStatus = useState<'pending' | 'guest' | 'authenticated' | 'error'>('kishin-account-status', () => 'pending')

  async function refreshAccount() {
    accountStatus.value = 'pending'
    try {
      const session = await $fetch<{ data: CurrentAccount }>('/api/v1/auth/me', { retry: 0 })
      account.value = session.data.phone ?? ''
      canManageMenu.value = session.data.can_manage_menu
      accountStatus.value = 'authenticated'
    } catch (error) {
      account.value = ''
      canManageMenu.value = false
      accountStatus.value = (error as { status?: number }).status === 401 ? 'guest' : 'error'
    }
  }

  return { account, canManageMenu, accountStatus, refreshAccount }
}
