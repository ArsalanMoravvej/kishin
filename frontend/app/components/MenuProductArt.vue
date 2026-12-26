<script setup lang="ts">
import type { MenuProduct } from '~/composables/useMenuCart'

const props = defineProps<{ item: MenuProduct, category?: string }>()
const knownDishes = ['pizza', 'alfredo', 'sandwich', 'pesto']
const categoryArt: Record<string, string> = { pizza: 'pizza', pasta: 'alfredo', sandwich: 'sandwich' }
const dish = computed(() => knownDishes.includes(props.item.slug)
  ? props.item.slug
  : categoryArt[props.category ?? ''])
</script>

<template>
  <img v-if="item.image_url" class="tile menu-image" :src="item.image_url" alt="" loading="lazy">
  <DishArt v-else-if="dish" :dish="dish" />
  <div v-else class="tile menu-art-placeholder">
    <img src="/kishin/brand-badge.svg" alt="" loading="lazy">
  </div>
</template>
