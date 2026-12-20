<script setup lang="ts">
import type { MenuResponse } from '~/composables/useMenuCart'

useHead({ title: 'منوی غذا | کیشین' })

const config = useRuntimeConfig()
const sortOptions = [
  { value: 'sort_order', label: 'ترتیب منو' },
  { value: 'price_toman', label: 'کمترین قیمت' },
  { value: '-price_toman', label: 'بیشترین قیمت' },
]
const productSort = ref('sort_order')
const categorySlug = ref('')
const { cart, change } = useMenuCart()
const { data, status, error, refresh } = await useFetch<MenuResponse>('/api/v1/menu', {
  key: 'public-menu',
  baseURL: import.meta.server ? config.menuApiBase : undefined,
  query: { product_sort: productSort },
})
const categories = computed(() => data.value?.data ?? [])
const visible = computed(() => categories.value.filter(category =>
  category.products.length && (!categorySlug.value || categorySlug.value === category.slug),
))
const fa = (n: number) => n.toLocaleString('fa-IR')
</script>

<template>
  <div class="menu-page">
    <div class="menu-intro">
      <h1>منوی غذا</h1>
      <p>پیتزا، پاستا و ساندویچ‌های کیشین</p>
    </div>

    <div v-if="categories.some(category => category.products.length)" class="menu-toolbar">
      <div class="filters" role="group" aria-label="دسته‌بندی غذا">
        <button type="button" :aria-pressed="!categorySlug" @click="categorySlug = ''">همه</button>
        <template v-for="category in categories" :key="category.slug">
          <button v-if="category.products.length" type="button" :aria-pressed="categorySlug === category.slug" @click="categorySlug = category.slug">
            {{ category.name }}
          </button>
        </template>
      </div>
      <fieldset class="menu-sort">
        <legend>مرتب‌سازی</legend>
        <div class="sort-options">
          <label v-for="option in sortOptions" :key="option.value">
            <input v-model="productSort" type="radio" name="product-sort" :value="option.value">
            <span>{{ option.label }}</span>
          </label>
        </div>
      </fieldset>
    </div>

    <div v-if="error" class="menu-message">
      <p role="alert">بارگیری منو ممکن نشد.</p>
      <button class="outline" type="button" @click="refresh()">تلاش دوباره</button>
    </div>
    <p v-else-if="status === 'pending'" class="menu-message" role="status">در حال بارگیری منو…</p>
    <p v-else-if="!visible.length" class="menu-message">در این بخش غذایی برای نمایش وجود ندارد.</p>

    <div v-else class="menu-sections">
      <section v-for="category in visible" :key="category.slug" :aria-labelledby="'category-' + category.slug">
        <h2 :id="'category-' + category.slug">{{ category.name }}</h2>
        <div class="grid">
          <article v-for="item in category.products" :id="'dish-' + item.slug" :key="item.slug">
            <img v-if="item.image_url" class="tile menu-image" :src="item.image_url" alt="" loading="lazy">
            <DishArt v-else :dish="['pizza', 'alfredo', 'sandwich', 'pesto'].includes(item.slug) ? item.slug : category.slug" />
            <h3>{{ item.name }}</h3>
            <p>{{ item.description }}</p>
            <div class="row menu-price">
              <span>{{ fa(item.price_toman) }} تومان</span>
              <span v-if="!item.is_available" class="sold-out">ناموجود</span>
              <div v-else class="step">
                <button type="button" :aria-label="'افزودن ' + item.name" @click="change(item.slug, 1)">+</button>
                <template v-if="cart[item.slug]">
                  {{ fa(cart[item.slug]!) }}
                  <button type="button" :aria-label="'کاهش ' + item.name" @click="change(item.slug, -1)">−</button>
                </template>
              </div>
            </div>
          </article>
        </div>
      </section>
    </div>
  </div>
</template>
