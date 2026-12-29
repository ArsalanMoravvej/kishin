export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  runtimeConfig: {
    menuApiBase: 'http://localhost:8080',
    public: {
      siteMode: 'exhibition',
      phoneAuthEnabled: false,
      neshanWebApiKey: '',
      mapCenter: { latitude: 37.2808, longitude: 49.5832 },
    },
  },
  css: ['~/landing.css'],
  devtools: { enabled: false },
  app: {
    head: {
      htmlAttrs: { lang: 'fa', dir: 'rtl' },
      title: 'کیشین | آشپزخانه',
      meta: [{ name: 'description', content: 'منوی پیتزا، پاستا، ساندویچ و پیش‌غذاهای آشپزخانهٔ کیشین در رشت.' }],
      link: [
        { rel: 'icon', href: '/favicon.ico', sizes: '16x16 32x32 48x48' },
        { rel: 'icon', href: '/kishin/favicon.svg', type: 'image/svg+xml', sizes: 'any' },
      ],
    },
  },
})
