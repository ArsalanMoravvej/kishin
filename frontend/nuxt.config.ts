export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  css: ['~/landing.css'],
  devtools: { enabled: false },
  app: {
    head: {
      htmlAttrs: { lang: 'fa', dir: 'rtl' },
      title: 'کیشین | آشپزخانه و کترینگ',
      meta: [{ name: 'description', content: 'منوی پیتزا، پاستا و ساندویچ کیشین برای سفارش تکی و پذیرایی از مهمان‌ها.' }],
      link: [{ rel: 'icon', href: '/kishin/badgeDark.png' }],
    },
  },
})
