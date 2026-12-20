<script setup lang="ts">
const openCatering = inject<() => void>('open-catering')
</script>

<template>
  <section class="hero">
    <div class="copy">
      <strong>آشپزخانه و کترینگ کیشین</strong>
      <h1>از آشپزخانه‌ی ما<br><span>تا میز شما</span></h1>
      <p>پیتزا، پاستا و ساندویچ برای یک نفر یا یک مهمانی</p>
      <div class="actions">
        <NuxtLink class="primary" to="/menu">دیدن منو
          <svg viewBox="0 0 24 24"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
        </NuxtLink>
        <button class="outline" @click="openCatering?.()">سفارش گروهی</button>
      </div>
    </div>
    <picture class="art">
      <source media="(prefers-color-scheme: dark)" srcset="/kishin/heroDark.png">
      <img src="/kishin/heroLight.png" width="636" height="636" alt="پاستای پیچیده دور چنگال" fetchpriority="high">
    </picture>
  </section>
</template>
