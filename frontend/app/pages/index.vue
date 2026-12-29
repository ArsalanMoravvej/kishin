<script setup lang="ts">
import type { MenuProduct } from '~/composables/useMenuCart'
import { useTheme } from '~/composables/useTheme'

const config = useRuntimeConfig()
const exhibition = useExhibitionMode()
const { data, error } = await useFetch<{ data: MenuProduct[] }>('/api/v1/menu/featured', {
  key: 'featured-menu',
  baseURL: import.meta.server ? config.menuApiBase : undefined,
  timeout: 2500,
  retry: 0,
})
const featured = computed(() => error.value ? [] : data.value?.data ?? [])
const fa = (n: number) => n.toLocaleString('fa-IR')
const { theme } = useTheme()
const darkHeroMedia = computed(() => {
  if (!theme.value) return '(prefers-color-scheme: dark)'
  return theme.value === 'dark' ? 'all' : 'not all'
})

const openCatering = inject<() => void>('open-catering')
</script>

<template>
  <section class="hero">
    <div class="copy">
      <strong>{{ exhibition ? 'آشپزخانهٔ کیشین' : 'آشپزخانه و کترینگ کیشین' }}</strong>
      <h1>از آشپزخانه‌ی ما<br><span>تا میز شما</span></h1>
      <p>{{ exhibition ? 'پیتزا، پاستا و ساندویچ از آشپزخانهٔ کیشین در رشت' : 'پیتزا، پاستا و ساندویچ برای یک نفر یا یک مهمانی' }}</p>
      <div class="actions">
        <NuxtLink class="primary" to="/menu">دیدن منو
          <svg viewBox="0 0 24 24"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
        </NuxtLink>
        <a v-if="exhibition" class="outline" href="#contact">تماس با کیشین</a>
        <button v-else class="outline" @click="openCatering?.()">سفارش گروهی</button>
      </div>
    </div>
    <picture class="art">
      <source :media="darkHeroMedia" srcset="/kishin/heroDark.png">
      <img src="/kishin/heroLight.png" width="636" height="636" alt="پاستای پیچیده دور چنگال" fetchpriority="high">
    </picture>
  </section>

  <section v-if="featured.length" class="featured-menu" aria-labelledby="featured-title">
    <div class="featured-heading">
      <h2 id="featured-title">پیشنهادهای کیشین</h2>
      <NuxtLink class="featured-menu-link" to="/menu">دیدن همهٔ غذاها <span aria-hidden="true">←</span></NuxtLink>
    </div>

    <div class="grid">
      <article v-for="item in featured" :key="item.slug">
        <NuxtLink class="featured-card" :to="{ path: '/menu', hash: '#dish-' + item.slug }">
          <MenuProductArt :item="item" />
          <h3>{{ item.name }}</h3>
          <p>{{ item.description }}</p>
          <span v-if="!exhibition" class="featured-price">{{ fa(item.price_toman) }} تومان</span>
        </NuxtLink>
      </article>
    </div>
  </section>
</template>
