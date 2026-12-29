<script setup lang="ts">
import { baseSelection, type MenuProduct, type MenuResponse } from '~/composables/useMenuCart'

useHead({ title: 'منوی غذا | کیشین' })

const config = useRuntimeConfig()
const exhibition = useExhibitionMode()
const sortOptions = [
  { value: 'sort_order', label: 'ترتیب منو' },
  { value: 'price_toman', label: 'کمترین قیمت' },
  { value: '-price_toman', label: 'بیشترین قیمت' },
]
const productSort = ref('sort_order')
const categorySlug = ref('')
const { quantityFor, change } = useMenuCart()
const picker = ref<{ product: MenuProduct, category: string }>()
const notice = ref('')
let noticeTimer: ReturnType<typeof setTimeout>

watch(notice, text => {
  clearTimeout(noticeTimer)
  if (text) noticeTimer = setTimeout(() => { notice.value = '' }, 3000)
})
onUnmounted(() => clearTimeout(noticeTimer))

function orderable(item: MenuProduct) {
  const variants = item.ordering?.variants ?? []
  return item.is_available && (!variants.length || variants.some(variant => variant.is_available))
}

function hasOptions(item: MenuProduct) {
  return !!(item.ordering?.variants.length || item.ordering?.extras.some(extra => extra.is_available))
}

function variantPrice(variant: NonNullable<MenuProduct['ordering']>['variants'][number]) {
  return variant.sale_price_toman ?? variant.price_toman
}

function displayPrice(item: MenuProduct) {
  const variants = item.ordering?.variants ?? []
  const available = variants.filter(variant => variant.is_available)
  if (variants.length) return Math.min(...(available.length ? available : variants).map(variantPrice))
  return item.ordering?.base_sale_price_toman ?? item.price_toman
}

function add(item: MenuProduct, category: string) {
  if (hasOptions(item)) {
    picker.value = { product: item, category }
    return
  }
  if (change(baseSelection(item.slug), 1, displayPrice(item))) announce(item)
  else notice.value = 'ظرفیت این ردیف یا سبد خرید تکمیل شده است.'
}

function announce(item: MenuProduct) {
  notice.value = ''
  nextTick(() => { notice.value = item.name + ' به سبد خرید اضافه شد.' })
}
const { data, status, error, refresh } = await useFetch<MenuResponse>('/api/v1/menu', {
  key: 'public-menu',
  baseURL: import.meta.server ? config.menuApiBase : undefined,
  query: { product_sort: productSort },
})
const categories = computed(() => data.value?.data ?? [])
const visible = computed(() => categories.value.filter(category =>
  category.products.length && (!categorySlug.value || categorySlug.value === category.slug),
).map(category => {
  if (productSort.value === 'sort_order') return category
  const direction = productSort.value === 'price_toman' ? 1 : -1
  return { ...category, products: [...category.products].sort((a, b) => direction * (displayPrice(a) - displayPrice(b))) }
}))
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
            <MenuProductGallery :item="item" :category="category.slug" />
            <h3>{{ item.name }}</h3>
            <p>{{ item.description }}</p>
            <div class="row menu-price">
              <span>
                <template v-if="item.ordering?.variants.length">از </template>
                <del v-else-if="displayPrice(item) !== item.price_toman">{{ fa(item.price_toman) }}</del>
                {{ fa(displayPrice(item)) }} تومان
              </span>
              <span v-if="!orderable(item)" class="sold-out">ناموجود</span>
              <template v-else-if="!exhibition">
                <button v-if="hasOptions(item)" type="button" class="choose-dish"
                  :aria-label="'انتخاب گزینه‌ها برای ' + item.name" @click="add(item, category.slug)">انتخاب گزینه‌ها</button>
                <div v-else class="step">
                  <button type="button" :aria-label="'افزودن ' + item.name" @click="add(item, category.slug)">+</button>
                  <template v-if="quantityFor(baseSelection(item.slug))">
                    {{ fa(quantityFor(baseSelection(item.slug))) }}
                    <button type="button" :aria-label="'کاهش ' + item.name" @click="change(baseSelection(item.slug), -1)">−</button>
                  </template>
                </div>
              </template>
            </div>
            <details v-if="exhibition && item.ordering && (item.ordering.variants.length || item.ordering.extras.length)" class="catalog-options">
              <summary>اندازه‌ها و افزودنی‌ها</summary>
              <ul>
                <li v-for="variant in item.ordering.variants" :key="'variant-' + variant.id">
                  <span>{{ variant.name }}</span>
                  <span>{{ variant.is_available ? fa(variantPrice(variant)) + ' تومان' : 'ناموجود' }}</span>
                </li>
                <li v-for="extra in item.ordering.extras" :key="'extra-' + extra.id">
                  <span>{{ extra.name }}</span>
                  <span>{{ extra.is_available ? '+ ' + fa(extra.price_toman) + ' تومان' : 'ناموجود' }}</span>
                </li>
              </ul>
            </details>
          </article>
        </div>
      </section>
    </div>
    <p v-if="notice" class="cart-notice" role="status">{{ notice }}</p>
    <LazyMenuDishPicker v-if="!exhibition && picker" :product="picker.product" :category="picker.category"
      @close="picker = undefined" @added="announce" />
  </div>
</template>

<style scoped>
.choose-dish { border:1px solid var(--line); border-radius:30px; padding:6px 12px; color:var(--accent); font-weight:700; font-size:14px }
.menu-price { gap:8px; flex-wrap:wrap }
.menu-price del { color:var(--muted); font-size:.85em; margin-inline-end:4px }
.catalog-options { border-top:1px solid var(--line); padding-block-start:5px; font-size:14px }
.catalog-options summary { cursor:pointer; padding-block:5px; font-weight:700 }
.catalog-options ul { padding:0; margin:4px 0 0; list-style:none; color:var(--muted) }
.catalog-options li { display:flex; flex-wrap:wrap; justify-content:space-between; gap:0 6px; padding-block:3px }
.cart-notice { position:fixed; z-index:4; inset:auto 50% 20px auto; transform:translateX(50%); width:max-content; max-width:90vw; border:1px solid var(--line); background:var(--bg); color:var(--ink); padding:9px 16px; border-radius:30px; box-shadow:0 6px 22px #0002 }
</style>
