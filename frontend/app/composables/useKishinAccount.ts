interface CurrentAccount {
  phone: string | null
  verified: boolean
  can_manage_menu: boolean
}

export function useKishinAccount() {
  const account = useState('kishin-account-phone', () => '')
  const verified = useState('kishin-account-verified', () => false)
  const canManageMenu = useState('kishin-account-manage-menu', () => false)
  const accountStatus = useState<'pending' | 'guest' | 'authenticated' | 'error'>('kishin-account-status', () => 'pending')

  async function refreshAccount() {
    accountStatus.value = 'pending'
    try {
      const session = await $fetch<{ data: CurrentAccount }>('/api/v1/auth/me', { retry: 0 })
      account.value = session.data.phone ?? ''
      verified.value = session.data.verified
      canManageMenu.value = session.data.can_manage_menu
      accountStatus.value = 'authenticated'
    } catch (error) {
      account.value = ''
      verified.value = false
      canManageMenu.value = false
      accountStatus.value = (error as { status?: number }).status === 401 ? 'guest' : 'error'
    }
  }

  return { account, verified, canManageMenu, accountStatus, refreshAccount }
}
