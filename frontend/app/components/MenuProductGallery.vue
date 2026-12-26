<script setup lang="ts">
import type { MenuProduct } from '~/composables/useMenuCart'

const props = defineProps<{ item: MenuProduct, category: string }>()
const index = ref(0)
const photos = computed(() => props.item.image_urls ?? [])
watch(photos, () => { index.value = 0 })

function move(step: number) {
  index.value = (index.value + step + photos.value.length) % photos.value.length
}
</script>

<template>
  <div v-if="photos.length > 1" class="tile gallery">
    <img :src="photos[index]" :alt="item.name" loading="lazy">
    <div class="gallery-controls">
      <button type="button" aria-label="عکس قبلی" @click="move(-1)">‹</button>
      <span aria-live="polite">{{ (index + 1).toLocaleString('fa-IR') }} / {{ photos.length.toLocaleString('fa-IR') }}</span>
      <button type="button" aria-label="عکس بعدی" @click="move(1)">›</button>
    </div>
  </div>
  <MenuProductArt v-else :item="item" :category="category" />
</template>

<style scoped>
.gallery { position: relative; }
.gallery img { width: 100%; height: 100%; object-fit: cover; }
.gallery-controls { position: absolute; inset: auto 8px 8px; display: flex; align-items: center; justify-content: space-between; gap: 4px; }
.gallery-controls :is(button, span) { border-radius: 999px; background: var(--bg); color: var(--ink); }
.gallery-controls button { inline-size: 36px; block-size: 36px; font-size: 21px; line-height: 1; }
.gallery-controls span { padding-inline: 8px; font-size: 13px; }
</style>
