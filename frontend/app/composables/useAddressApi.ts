import type { CustomerAddress } from '~/types/location'

const endpoint = '/api/v1/customer/addresses'

export function useAddressApi(phone: string) {
  const { refreshAccount } = useKishinAccount()

  async function checkSession() {
    const { data } = await $fetch<{ data: { phone: string } }>('/api/v1/auth/me', { retry: 0 })
    if (data.phone === phone) return true
    await refreshAccount()
    return false
  }

  async function list() {
    if (!await checkSession()) return []
    const { data } = await $fetch<{ data: CustomerAddress[] }>(endpoint, { retry: 0 })
    return data
  }

  async function write(method: 'POST' | 'PUT' | 'PATCH' | 'DELETE', id?: number, body?: Omit<CustomerAddress, 'id'>) {
    if (!await checkSession()) return
    const csrf = document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='))?.slice(11)
    if (!csrf) throw createError({ statusCode: 419 })

    const path = id === undefined ? endpoint : endpoint + '/' + id
    return $fetch<{ message: string }>(method === 'PATCH' ? path + '/default' : path, {
      method, body, retry: 0,
      headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(csrf) },
    })
  }

  async function errorMessage(error: unknown) {
    const { status, statusCode, data } = error as {
      status?: number, statusCode?: number, data?: { errors?: Record<string, string[]> }
    }
    if (status === 401) await refreshAccount()
    if (status === 419 || statusCode === 419) return 'نشست شما تغییر کرده است. دوباره تلاش کنید.'
    if (status === 422 && data?.errors) return Object.values(data.errors).flat().join(' ')
    if (status === 404) return 'نشانی پیدا نشد. فهرست نشانی‌ها را دوباره بررسی کنید.'
    return 'ارتباط با کیشین برقرار نشد. دوباره تلاش کنید.'
  }

  return { list, write, errorMessage }
}
