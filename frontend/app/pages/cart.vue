<script setup lang="ts">
import { cartLineKey, type CartLine, type MenuProduct, type MenuResponse } from '~/composables/useMenuCart'

useHead({ title: 'سبد خرید | کیشین' })

interface CartIssue { code: string, message: string, extra_id?: number }
interface QuotedLine extends CartLine {
  name: string | null
  variant_name: string | null
  status: 'available' | 'unavailable' | 'removed'
  total_price_toman: number
  issues: CartIssue[]
}
interface CartQuote {
  items: QuotedLine[]
  subtotal_before_discounts_toman: number
  sale_discount_toman: number
  promo: { code: string, status: string, discount_toman: number, message: string } | null
  total_toman: number
  maximum_quantity: number
  minimum_order_toman: number
  issues: CartIssue[]
  can_checkout: boolean
}

const { cart, count, change, rememberPrices } = useMenuCart()
const { account, accountStatus, refreshAccount } = useKishinAccount()
const login = inject<() => void>('open-account')
const catalog = shallowRef<Map<string, { product: MenuProduct, category: string }>>(new Map())
const catalogError = ref(false)
const mounted = ref(false)
const quote = shallowRef<CartQuote>()
const busy = ref(false)
const error = ref('')
const draftCode = ref('')
const promoCode = ref('')
const promoError = ref('')
const previousTotal = ref<number>()
const selection = ref<{ line: CartLine, product: MenuProduct, category: string }>()
let lastAccepted: { key: string, total: number } | undefined
const promoKey = 'kishin-cart-promo'
const quoteKey = 'kishin-cart-quote'

const items = computed(() => cart.value.map(({ slug, quantity, variant_id, extra_ids }) => ({ slug, quantity, variant_id, extra_ids })))
const fingerprint = computed(() => JSON.stringify([promoCode.value, items.value]))
const quoteItems = computed(() => new Map(quote.value?.items.map(item => [cartLineKey(item), item])))
const ready = computed(() => !busy.value && !!quote.value?.can_checkout && previousTotal.value === undefined)
const fa = (value: number) => value.toLocaleString('fa-IR')

async function loadCatalog() {
  catalogError.value = false
  try {
    const { data } = await $fetch<MenuResponse>('/api/v1/menu', { retry: 0 })
    catalog.value = new Map(data.flatMap(category =>
      category.products.map(product => [product.slug, { product, category: category.slug }] as const),
    ))
  } catch {
    catalogError.value = true
  }
}

function persist(key: string, value: string) {
  try {
    if (value) localStorage.setItem(key, value)
    else localStorage.removeItem(key)
  } catch {}
}

function acceptQuote(data: CartQuote) {
  lastAccepted = { key: fingerprint.value, total: data.total_toman }
  persist(quoteKey, JSON.stringify(lastAccepted))
  const prices = new Map(data.items.filter(item => item.status === 'available').map(item =>
    [cartLineKey(item), item.total_price_toman / item.quantity],
  ))
  rememberPrices(prices)
  previousTotal.value = undefined
}

function priceBefore(data: CartQuote, key: string) {
  if (lastAccepted?.key === key) return lastAccepted.total
  const before = cart.value.reduce((sum, line, index) => {
    const quoted = data.items[index]?.total_price_toman ?? 0
    return sum + (line.seen_unit_toman === undefined ? quoted : line.seen_unit_toman * line.quantity)
  }, 0) - (data.promo?.discount_toman ?? 0)
  return Math.max(0, before)
}

let activeRequest: AbortController | undefined
async function review() {
  activeRequest?.abort()
  error.value = ''
  quote.value = undefined
  previousTotal.value = undefined
  busy.value = false
  if (!mounted.value || !items.value.length || accountStatus.value === 'pending') return

  const controller = new AbortController()
  activeRequest = controller
  const key = fingerprint.value
  busy.value = true
  try {
    const { data } = await $fetch<{ data: CartQuote }>('/api/v1/cart/validate', {
      method: 'POST',
      body: { items: items.value, promo_code: promoCode.value || null },
      signal: controller.signal,
      retry: 0,
      timeout: 8000,
    })
    if (controller.signal.aborted || key !== fingerprint.value) return
    quote.value = data
    if (data.can_checkout) {
      const earlier = priceBefore(data, key)
      if (data.total_toman > earlier) previousTotal.value = earlier
      else acceptQuote(data)
    }
  } catch (reason) {
    if (controller.signal.aborted) return
    const response = reason as { status?: number, data?: { message?: string } }
    error.value = response.status === 422
      ? 'تعداد یا گزینه‌های سبد خرید معتبر نیست. ردیف‌های سبد را بررسی کنید.'
      : (response.status === 429 && response.data?.message) || 'بررسی سبد خرید ممکن نشد. دوباره تلاش کنید.'
  } finally {
    if (!controller.signal.aborted) busy.value = false
  }
}

watch([fingerprint, account, accountStatus], review)

function applyCode() {
  const code = draftCode.value.trim().toUpperCase()
  if (!/^[A-Z0-9][A-Z0-9_-]{0,39}$/.test(code)) {
    promoError.value = 'کد تخفیف را با حروف یا اعداد انگلیسی وارد کنید.'
    return
  }
  promoError.value = ''
  draftCode.value = code
  if (promoCode.value === code) void review()
  else {
    promoCode.value = code
    persist(promoKey, code)
  }
}

function removeCode() {
  promoCode.value = ''
  draftCode.value = ''
  promoError.value = ''
  persist(promoKey, '')
}

function extrasLabel(line: CartLine) {
  const product = catalog.value.get(line.slug)?.product
  return line.extra_ids.map(id => product?.ordering?.extras.find(extra => extra.id === id)?.name ?? 'افزودنی').join(' · ')
}

function edit(line: CartLine) {
  const item = catalog.value.get(line.slug)
  if (item) selection.value = { ...item, line }
}

onMounted(() => {
  try {
    const savedCode = localStorage.getItem(promoKey) ?? ''
    if (/^[A-Z0-9][A-Z0-9_-]{0,39}$/.test(savedCode)) {
      promoCode.value = savedCode
      draftCode.value = savedCode
    }
    const saved = JSON.parse(localStorage.getItem(quoteKey) ?? 'null')
    if (saved && typeof saved.key === 'string' && Number.isSafeInteger(saved.total) && saved.total >= 0) lastAccepted = saved
  } catch {}
  mounted.value = true
  void loadCatalog()
  void review()
})
onUnmounted(() => activeRequest?.abort())
</script>

<template>
  <div class="cart-page">
    <div class="cart-heading">
      <h1>سبد خرید <span v-if="mounted && count">{{ fa(count) }} غذا</span></h1>
      <NuxtLink to="/menu" class="outline">بازگشت به منو ←</NuxtLink>
    </div>
    <p v-if="!mounted" role="status">در حال بارگیری سبد خرید…</p>
    <div v-else-if="!cart.length" class="panel empty">
      <h2>سبد خرید شما خالی است.</h2>
      <NuxtLink class="primary" to="/menu">دیدن منو</NuxtLink>
    </div>
    <div v-else class="cart-grid">
      <section class="panel items" aria-label="غذاهای سبد خرید">
        <div v-if="previousTotal !== undefined && quote" class="notice" role="status">
          <strong>مبلغ سفارش تغییر کرده است.</strong>
          <p><del>{{ fa(previousTotal) }} تومان</del> ← {{ fa(quote.total_toman) }} تومان</p>
          <button type="button" class="text" @click="acceptQuote(quote)">پذیرفتن مبلغ جدید</button>
        </div>
        <div v-if="catalogError" class="notice">
          <p>منو برای ویرایش یا نمایش جزئیات در دسترس نیست.</p>
          <button type="button" class="text" @click="loadCatalog">بارگیری دوبارهٔ منو</button>
        </div>

        <article v-for="line in cart" :key="cartLineKey(line)" class="cart-line">
          <img v-if="catalog.get(line.slug)?.product.image_url" :src="catalog.get(line.slug)?.product.image_url ?? undefined"
            class="item-photo" alt="">
          <div v-else class="item-photo item-placeholder" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M5 8h14l1 12H4L5 8ZM9 8V6a3 3 0 0 1 6 0v2"/></svg>
          </div>
          <div class="line-detail">
            <h2>{{ quoteItems.get(cartLineKey(line))?.name || catalog.get(line.slug)?.product.name || (quote ? 'غذای حذف‌شده' : 'غذا') }}</h2>
            <p v-if="quoteItems.get(cartLineKey(line))?.variant_name || line.extra_ids.length">
              {{ [quoteItems.get(cartLineKey(line))?.variant_name, extrasLabel(line)].filter(Boolean).join(' · ') }}
            </p>
          </div>
          <b v-if="quoteItems.get(cartLineKey(line))?.status === 'available'" class="line-total">
            {{ fa(quoteItems.get(cartLineKey(line))?.total_price_toman ?? 0) }} <small>تومان</small>
          </b>
          <div v-if="quoteItems.get(cartLineKey(line))?.issues.length" class="line-issues notice">
            <p v-for="(issue, index) in quoteItems.get(cartLineKey(line))?.issues" :key="index">{{ issue.message }}</p>
          </div>
          <div class="line-actions">
            <div class="stepper">
              <button type="button" aria-label="افزایش تعداد" :disabled="busy || line.quantity >= 100 || quoteItems.get(cartLineKey(line))?.status !== 'available'" @click="change(line, 1)">+</button>
              <span>{{ fa(line.quantity) }}</span>
              <button type="button" aria-label="کاهش تعداد" @click="change(line, -1)">−</button>
            </div>
            <div class="line-buttons">
              <button v-if="catalog.get(line.slug)?.product.is_available && (line.variant_id !== null || line.extra_ids.length || catalog.get(line.slug)?.product.ordering?.variants.length || catalog.get(line.slug)?.product.ordering?.extras.length)"
                type="button" class="text" @click="edit(line)">ویرایش</button>
              <button type="button" class="text" @click="change(line, -line.quantity)">حذف</button>
            </div>
          </div>
        </article>
      </section>

      <section class="panel summary" aria-labelledby="cart-summary">
        <h2 id="cart-summary">خلاصهٔ سفارش</h2>
        <p v-if="busy || accountStatus === 'pending'" role="status">در حال بررسی سبد خرید…</p>
        <div v-else-if="error" role="alert">
          <p>{{ error }}</p>
          <button type="button" class="text" @click="review">تلاش دوباره</button>
        </div>
        <template v-if="quote">
          <div class="sum-row"><span>غذاها و افزودنی‌ها</span><strong>{{ fa(quote.subtotal_before_discounts_toman) }} <small>تومان</small></strong></div>
          <div v-if="quote.sale_discount_toman" class="sum-row saving"><span>تخفیف منو</span><strong>−{{ fa(quote.sale_discount_toman) }} <small>تومان</small></strong></div>
          <div v-if="quote.promo?.discount_toman" class="sum-row saving"><span>کد تخفیف</span><strong>−{{ fa(quote.promo.discount_toman) }} <small>تومان</small></strong></div>
          <ul v-if="quote.issues.length" class="notice" role="status">
            <li v-for="issue in quote.issues" :key="issue.code">
              {{ issue.message }}
              {{ issue.code === 'minimum_order' ? fa(quote.minimum_order_toman) + ' تومان' : issue.code === 'maximum_quantity' ? fa(quote.maximum_quantity) + ' غذا' : '' }}
            </li>
          </ul>
        </template>

        <form class="promo" novalidate @submit.prevent="applyCode">
          <label for="promo-code">کد تخفیف</label>
          <div class="promo-fields">
            <input id="promo-code" v-model="draftCode" dir="ltr" maxlength="40" autocapitalize="characters"
              :aria-invalid="!!promoError" aria-describedby="promo-status" @input="promoError = ''">
            <button type="submit" class="outline" :disabled="busy">اعمال</button>
            <button v-if="promoCode" type="button" class="outline" aria-label="حذف کد تخفیف" @click="removeCode">حذف</button>
          </div>
          <p id="promo-status" role="status">{{ promoError || quote?.promo?.message }}</p>
        </form>

        <div class="sum-row total"><span>جمع سفارش</span><strong>{{ quote ? fa(quote.total_toman) : '—' }} <small v-if="quote">تومان</small></strong></div>
        <button v-if="accountStatus === 'guest'" type="button" class="primary continue" :disabled="!ready" @click="login?.()">ورود برای ادامه</button>
        <button v-else-if="accountStatus === 'error'" type="button" class="outline continue" @click="refreshAccount">بررسی دوبارهٔ حساب</button>
        <a v-else-if="account && ready" class="primary continue" href="tel:01332772501">ادامهٔ سفارش تلفنی</a>
        <p v-if="account" class="hint">ثبت آنلاین سفارش هنوز فعال نیست.</p>
      </section>
    </div>

    <LazyMenuDishPicker v-if="selection" :product="selection.product" :category="selection.category" :initial="selection.line" @close="selection = undefined" />
  </div>
</template>

<style scoped>
.cart-page { max-width:1120px; margin:clamp(22px,5vw,58px) auto }
.cart-heading,.sum-row,.line-actions { display:flex; justify-content:space-between; align-items:center; gap:12px }
.cart-heading { margin-bottom:22px; flex-wrap:wrap }
.cart-heading h1 { font-size:clamp(36px,6vw,65px); line-height:1.2 }
.cart-heading h1 span { color:var(--muted); font-size:15px; font-weight:400; white-space:nowrap }
.cart-heading .outline,.promo .outline { min-height:40px; padding:6px 12px; font-size:14px; white-space:nowrap }
.cart-grid { display:grid; grid-template-columns:minmax(0,1.55fr) minmax(0,1fr); align-items:start; gap:22px }
.panel { background:light-dark(#fcfaf0,#262a22); border:1px solid var(--line); border-radius:23px; padding:clamp(14px,3vw,23px); min-width:0 }
.empty .primary { margin-top:14px }
.cart-line { display:grid; grid-template-columns:66px minmax(0,1fr) auto; gap:12px; padding:14px 0; animation:none }
.cart-line + .cart-line { border-top:1px solid var(--line) }
.item-photo { width:66px; height:66px; object-fit:cover; border-radius:13px }
.item-placeholder { display:grid; place-items:center; background:var(--chip); color:var(--accent) }
.item-placeholder svg { width:28px; height:28px; fill:none; stroke:currentColor; stroke-width:1.6 }
.line-detail h2 { font-size:clamp(16px,2.1vw,21px); line-height:1.35 }
.line-detail p,.hint,.promo p { color:var(--muted); font-size:14px }
.line-total { white-space:nowrap; font-size:15px }
.line-total small,.sum-row small { font-size:12px; font-weight:400 }
.line-actions,.line-issues { grid-column:2/-1 }
.line-buttons,.stepper,.promo-fields { display:flex; align-items:center; gap:8px }
.stepper { border:1px solid var(--line); border-radius:30px }
.stepper button { width:32px; min-height:34px; font-size:20px }
.stepper span { min-width:12px; text-align:center }
.notice { list-style:none; margin:5px 0 10px; padding:9px 12px; border-radius:12px; background:var(--peach); font-size:14px }
.text,.saving { color:var(--accent); font-weight:700 }
.text { padding:5px 0; font-size:14px; min-height:34px }
.sum-row { margin:8px 0; min-height:30px }
.sum-row:not(.saving) strong { color:var(--ink) }
.summary h2 { margin:0 0 10px; font-size:23px }
.promo { display:block; padding:10px 0; border-top:1px solid var(--line); margin-top:12px }
.promo label { font-weight:700 }
.promo input { min-width:0; margin:4px 0; font-family:system-ui,sans-serif; padding:7px 9px; border-color:var(--line); color:var(--ink) }
.promo input[aria-invalid=true] { border-color:var(--accent) }
.promo p { margin:4px 0 0 }
.total { border-top:1px solid var(--line); padding-top:10px }
.total strong { font-size:24px }
.continue { margin-top:10px; width:100%; min-height:44px }
.hint { text-align:center; margin:7px 0 0 }
@media(max-width:820px) { .cart-grid { grid-template-columns:1fr; gap:14px } }
@media(max-width:490px) {
  .cart-line { grid-template-columns:46px minmax(0,1fr) auto; gap:8px }
  .item-photo { width:46px; height:46px }
  .line-total { font-size:13px }
}
</style>
