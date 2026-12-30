const hiddenSections = new Set(['account', 'admin', 'cart', 'checkout', 'orders', 'payment', 'payments'])

export default defineNuxtRouteMiddleware((to) => {
  if (!useExhibitionMode()) return

  const https = import.meta.server
    ? useRequestHeaders(['x-forwarded-proto'])['x-forwarded-proto'] === 'https'
    : window.location.protocol === 'https:'

  if (to.path.replace(/\/$/, '') === '/admin/menu' && (https || import.meta.dev)) return

  const section = to.path.split('/')[1]?.toLowerCase()
  if (section && hiddenSections.has(section)) {
    return navigateTo('/menu', { redirectCode: 302, replace: true })
  }
})
