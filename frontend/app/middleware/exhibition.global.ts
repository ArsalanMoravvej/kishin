const hiddenSections = new Set(['account', 'admin', 'cart', 'checkout', 'orders', 'payment', 'payments'])

export default defineNuxtRouteMiddleware((to) => {
  if (!useExhibitionMode()) return

  const section = to.path.split('/')[1]?.toLowerCase()
  if (section && hiddenSections.has(section)) {
    return navigateTo('/menu', { redirectCode: 302, replace: true })
  }
})
