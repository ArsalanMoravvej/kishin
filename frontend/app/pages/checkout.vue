<script setup lang="ts">
import { cartLineKey } from '~/composables/useMenuCart'
import { acceptedCartQuoteStorageKey, cartPromoStorageKey, type CartQuote } from '~/types/cartQuote'

useHead({ title: 'ثبت سفارش | کیشین' })

interface Profile {
  first_name: string | null
  last_name: string | null
  phone: string
  is_complete: boolean
}

interface PickupReview {
  customer: Profile
  fulfillment: 'pickup'
  cart: CartQuote
  accepted_total_toman: number | null
  price_increased: boolean
  can_continue: boolean
}

const { account, accountStatus, refreshAccount } = useKishinAccount()
const login = inject<() => void>('open-account')
const { cart, rememberPrices } = useMenuCart()
const items = computed(() => cart.value.map(({ slug, quantity, variant_id, extra_ids }) => ({ slug, quantity, variant_id, extra_ids })))
const promo = ref('')
const fingerprint = computed(() => JSON.stringify([promo.value, items.value]))
const mounted = ref(false)
const reviewing = shallowRef<PickupReview>()
const busy = ref(false)
const saving = ref(false)
const error = ref('')
const profileError = ref('')
const editing = ref(false)
const names = reactive({ first_name: '', last_name: '' })
const step = ref<'pickup' | 'summary'>('pickup')
const heading = ref<HTMLHeadingElement>()
const fa = (value: number) => value.toLocaleString('fa-IR')
const promoRejected = computed(() => {
  const result = reviewing.value?.cart.promo
  return !!result && result.status !== 'applied' && result.status !== 'preview'
})
let accepted: { key: string, total: number } | undefined
let request: AbortController | undefined

function readCookie() {
  const value = document.cookie.split('; ').find(cookie => cookie.startsWith('XSRF-TOKEN='))?.slice(11)
  return value ? { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(value) } : null
}

async function load() {
  request?.abort()
  error.value = ''
  reviewing.value = undefined
  busy.value = false
  if (!mounted.value || !account.value || accountStatus.value !== 'authenticated' || !items.value.length) return

  const owner = account.value
  const key = fingerprint.value
  const controller = new AbortController()
  request = controller
  busy.value = true
  try {
    const headers = readCookie()
    if (!headers) {
      error.value = 'برای بررسی سفارش، دوباره وارد حساب شوید.'
      return
    }

    const { data } = await $fetch<{ data: PickupReview }>('/api/v1/checkout/pickup/review', {
      method: 'POST', headers, retry: 0, timeout: 8000, signal: controller.signal,
      body: {
        items: items.value, promo_code: promo.value || null,
        accepted_total_toman: accepted?.key === key ? accepted.total : null,
      },
    })
    if (controller.signal.aborted || owner !== account.value || key !== fingerprint.value) return
    if (data.customer.phone !== owner) {
      await refreshAccount()
      return
    }

    reviewing.value = data
    if (data.cart.can_checkout && !data.price_increased) {
      accepted = { key, total: data.cart.total_toman }
    }
    names.first_name = data.customer.first_name ?? ''
    names.last_name = data.customer.last_name ?? ''
    if (!data.customer.is_complete) step.value = 'pickup'
  } catch (reason) {
    if (controller.signal.aborted) return
    const response = reason as { status?: number, data?: { message?: string } }
    if (response.status === 401) await refreshAccount()
    else error.value = response.status === 419
      ? 'نشست به‌روزرسانی شد. دوباره تلاش کنید.'
      : (response.status === 403 || response.status === 429) && response.data?.message
        ? response.data.message
        : 'بررسی سفارش ممکن نشد. دوباره تلاش کنید.'
  } finally {
    if (!controller.signal.aborted) busy.value = false
  }
}

function acceptPrice() {
  const data = reviewing.value
  if (!data?.price_increased) return
  accepted = { key: fingerprint.value, total: data.cart.total_toman }
  try {
    localStorage.setItem(acceptedCartQuoteStorageKey, JSON.stringify(accepted))
  } catch {}
  rememberPrices(new Map(data.cart.items.filter(item => item.status === 'available').map(item =>
    [cartLineKey(item), item.total_price_toman / item.quantity],
  )))
  void load()
}

function removePromo() {
  promo.value = ''
  try {
    localStorage.removeItem(cartPromoStorageKey)
  } catch {}
}

async function saveProfile() {
  if (saving.value || !reviewing.value) return
  profileError.value = ''
  if (!names.first_name.trim() || !names.last_name.trim()) {
    profileError.value = 'نام و نام خانوادگی را وارد کنید.'
    return
  }

  saving.value = true
  try {
    const headers = readCookie()
    if (!headers) {
      profileError.value = 'برای ذخیرهٔ اطلاعات، دوباره وارد حساب شوید.'
      return
    }

    const owner = account.value
    const session = await $fetch<{ data: { phone: string } }>('/api/v1/auth/me', { retry: 0, timeout: 8000 })
    if (owner !== account.value || session.data.phone !== owner) {
      await refreshAccount()
      return
    }

    await $fetch('/api/v1/customer/profile', {
      method: 'PUT', headers, retry: 0, timeout: 8000,
      body: { first_name: names.first_name.trim(), last_name: names.last_name.trim() },
    })
    editing.value = false
    await load()
  } catch (reason) {
    const response = reason as { status?: number, data?: { errors?: Record<string, string[]> } }
    if ([401, 419].includes(response.status ?? 0)) await refreshAccount()
    profileError.value = response.status === 422 && response.data?.errors
      ? Object.values(response.data.errors).flat().join(' ')
      : 'ذخیرهٔ اطلاعات ممکن نشد. دوباره تلاش کنید.'
  } finally {
    saving.value = false
  }
}

async function showSummary() {
  if (!reviewing.value?.can_continue || busy.value) return
  await load()
  if (!reviewing.value?.can_continue) return
  step.value = 'summary'
  await nextTick()
  heading.value?.focus({ preventScroll: true })
  window.scrollTo({ top: 0, behavior: 'instant' })
}

watch([mounted, fingerprint, account, accountStatus], load)
watch(account, () => {
  editing.value = false
  profileError.value = ''
  step.value = 'pickup'
})
onMounted(() => {
  try {
    const savedPromo = localStorage.getItem(cartPromoStorageKey) ?? ''
    if (/^[A-Z0-9][A-Z0-9_-]{0,39}$/.test(savedPromo)) promo.value = savedPromo
    const saved = JSON.parse(localStorage.getItem(acceptedCartQuoteStorageKey) ?? 'null')
    if (saved && typeof saved.key === 'string' && Number.isSafeInteger(saved.total) && saved.total >= 0) accepted = saved
  } catch {}
  mounted.value = true
})
onUnmounted(() => request?.abort())
</script>

<template>
  <div class="checkout">
    <div class="heading-row">
      <h1 ref="heading" tabindex="-1">ثبت سفارش</h1>
      <NuxtLink to="/cart" class="outline">بازگشت به سبد ←</NuxtLink>
    </div>

    <p v-if="!mounted || accountStatus === 'pending'" role="status">در حال بررسی حساب…</p>
    <div v-else-if="!items.length" class="card">
      <h2>سبد خرید شما خالی است.</h2>
      <NuxtLink to="/menu" class="primary">دیدن منو</NuxtLink>
    </div>
    <div v-else-if="accountStatus === 'guest'" class="card">
      <h2>ورود برای ثبت سفارش</h2>
      <p>با شمارهٔ موبایل وارد شوید. سبد خرید شما محفوظ می‌ماند.</p>
      <button type="button" class="primary" @click="login?.()">ورود یا ثبت‌نام</button>
    </div>
    <div v-else-if="accountStatus === 'error'" class="card" role="alert">
      <p>ارتباط با کیشین برقرار نشد.</p>
      <button type="button" class="outline" @click="refreshAccount">تلاش دوباره</button>
    </div>
    <p v-else-if="busy" role="status">در حال بررسی سفارش…</p>
    <div v-else-if="error" class="card" role="alert">
      <p>{{ error }}</p>
      <button type="button" class="outline" @click="load">تلاش دوباره</button>
    </div>
    <template v-else-if="reviewing">
      <ol class="progress" aria-label="مراحل ثبت سفارش">
        <li :aria-current="!reviewing.customer.is_complete || editing ? 'step' : undefined"><b>{{ reviewing.customer.is_complete ? '✓' : '۱' }}</b> اطلاعات شما</li>
        <li :aria-current="reviewing.customer.is_complete && !editing && step === 'pickup' ? 'step' : undefined"><b>{{ step === 'summary' ? '✓' : '۲' }}</b> روش دریافت</li>
        <li :aria-current="reviewing.customer.is_complete && !editing && step === 'summary' ? 'step' : undefined"><b>۳</b> بازبینی سفارش</li>
      </ol>
      <div class="checkout-grid">
        <section class="card details">
          <form v-if="!reviewing.customer.is_complete || editing" novalidate @submit.prevent="saveProfile">
            <h2>اطلاعات تماس</h2>
            <div class="names">
              <label>نام <input v-model.trim="names.first_name" autocomplete="given-name" maxlength="100" :disabled="saving"></label>
              <label>نام خانوادگی <input v-model.trim="names.last_name" autocomplete="family-name" maxlength="100" :disabled="saving"></label>
            </div>
            <p v-if="profileError" class="auth-field-error" role="alert">{{ profileError }}</p>
            <div class="buttons">
              <button type="submit" class="primary" :disabled="saving">{{ saving ? 'در حال ذخیره…' : 'ذخیره و ادامه' }}</button>
              <button v-if="editing" type="button" class="outline" :disabled="saving" @click="editing = false; profileError = ''">انصراف</button>
            </div>
          </form>
          <template v-else>
            <h2 v-if="step === 'summary'">بازبینی نهایی</h2>
            <div class="detail-row">
              <div>
                <strong>{{ reviewing.customer.first_name }} {{ reviewing.customer.last_name }}</strong>
                <p>شمارهٔ تماس <bdi dir="ltr">{{ reviewing.customer.phone }}</bdi></p>
              </div>
              <button type="button" class="text-button" @click="editing = true">ویرایش اطلاعات</button>
            </div>
            <template v-if="step === 'pickup'">
              <h2 class="method-title">روش دریافت سفارش</h2>
              <div class="methods">
                <div class="method selected">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10 5 4h14l2 6M4 10v10h16V10M9 20v-6h6v6M3 10h18"/></svg>
                  <span><strong>تحویل حضوری</strong><small>از آشپزخانهٔ کیشین</small></span>
                </div>
                <div class="method deferred">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h11v12H3zm11 4h4l3 4v4h-7"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg>
                  <span><strong>ارسال با پیک</strong><small>به‌زودی</small></span>
                </div>
              </div>
            </template>
            <div v-else class="detail-row pickup-note">
              <div><strong>تحویل حضوری</strong><p>دریافت از آشپزخانهٔ کیشین</p></div>
              <button type="button" class="text-button" @click="step = 'pickup'">بازگشت</button>
            </div>
          </template>

          <div v-if="reviewing.price_increased" class="notice" role="status">
            <strong>مبلغ سفارش تغییر کرده است.</strong>
            <p><del>{{ fa(reviewing.accepted_total_toman ?? 0) }} تومان</del> ← {{ fa(reviewing.cart.total_toman) }} تومان</p>
            <button type="button" class="text-button" @click="acceptPrice">پذیرفتن مبلغ جدید</button>
          </div>
          <div v-if="promoRejected" class="notice" role="status">
            <p>{{ reviewing.cart.promo?.message }}</p>
            <p>مبلغ بدون کد {{ fa(reviewing.cart.total_toman) }} تومان</p>
            <button type="button" class="text-button" @click="removePromo">ادامه بدون کد تخفیف</button>
          </div>
          <div v-if="reviewing.cart.issues.length || reviewing.cart.items.some(item => item.status !== 'available')" class="notice" role="status">
            <p v-for="issue in reviewing.cart.issues" :key="issue.code">{{ issue.message }}</p>
            <p v-for="item in reviewing.cart.items.filter(line => line.status !== 'available')" :key="JSON.stringify(item)">
              {{ item.name || 'غذای حذف‌شده' }} · {{ item.issues.map(issue => issue.message).join(' ') }}
            </p>
            <NuxtLink to="/cart" class="text-button">ویرایش سبد خرید</NuxtLink>
          </div>
        </section>

        <aside class="card summary" aria-label="خلاصهٔ سفارش">
          <h2>خلاصهٔ سفارش</h2>
          <ul class="items">
            <li v-for="(item, index) in reviewing.cart.items" :key="index">
              <div><strong>{{ item.name || 'غذای حذف‌شده' }}</strong><small>{{ [item.variant_name, fa(item.quantity) + ' عدد'].filter(Boolean).join(' · ') }}</small></div>
              <span>{{ item.status === 'available' ? fa(item.total_price_toman) + ' تومان' : 'ناموجود' }}</span>
            </li>
          </ul>
          <div class="sum-row"><span>غذاها و افزودنی‌ها</span><strong>{{ fa(reviewing.cart.subtotal_before_discounts_toman) }} <small>تومان</small></strong></div>
          <div v-if="reviewing.cart.sale_discount_toman" class="sum-row saving"><span>تخفیف منو</span><strong>−{{ fa(reviewing.cart.sale_discount_toman) }} <small>تومان</small></strong></div>
          <div v-if="reviewing.cart.promo?.discount_toman" class="sum-row saving"><span>کد تخفیف</span><strong>−{{ fa(reviewing.cart.promo.discount_toman) }} <small>تومان</small></strong></div>
          <div class="sum-row"><span>تحویل حضوری</span><strong>رایگان</strong></div>
          <div class="sum-row total"><span>جمع سفارش</span><strong>{{ fa(reviewing.cart.total_toman) }} <small>تومان</small></strong></div>
          <button v-if="step === 'pickup'" type="button" class="primary summary-action" :disabled="!reviewing.can_continue || editing" @click="showSummary">بازبینی سفارش</button>
          <template v-else-if="reviewing.can_continue && !editing">
            <a class="primary" href="tel:01332772501">ادامهٔ سفارش تلفنی</a>
            <p class="hint">پرداخت آنلاین هنوز فعال نیست.</p>
          </template>
        </aside>
      </div>
    </template>
  </div>
</template>

<style scoped>
.checkout { max-width:1100px; margin:clamp(24px,5vw,58px) auto }
.heading-row,.detail-row,.sum-row,.buttons { display:flex; align-items:center; justify-content:space-between; gap:10px }
.heading-row { margin-bottom:18px; flex-wrap:wrap }
.heading-row h1 { font-size:clamp(36px,6vw,65px); line-height:1.2 }
.heading-row .outline,.buttons .outline { min-height:40px; padding:6px 12px; font-size:14px; white-space:nowrap }
.progress { display:flex; align-items:center; flex-wrap:wrap; gap:8px 18px; list-style:none; margin:0 0 18px; padding:0; color:var(--muted); font-size:14px }
.progress li { display:flex; align-items:center; gap:5px }
.progress b { display:grid; place-items:center; width:24px; height:24px; background:var(--chip); border-radius:50%; font-size:13px }
.progress [aria-current=step] { color:var(--accent); font-weight:700 }
.progress [aria-current=step] b { color:var(--on); background:var(--accent) }
.checkout-grid { display:grid; grid-template-columns:minmax(0,1.55fr) minmax(0,1fr); align-items:start; gap:22px }
.card { background:light-dark(#fcfaf0,#262a22); border:1px solid var(--line); border-radius:23px; padding:clamp(14px,3vw,23px); min-width:0 }
.card h2 { font-size:clamp(21px,4vw,25px); margin:0 0 8px }
.card > .primary { margin-top:12px }
.detail-row { padding-block:8px 15px; border-bottom:1px solid var(--line) }
.detail-row strong,.sum-row:not(.saving) strong { color:var(--ink) }
.detail-row p,small,.hint { font-size:14px; color:var(--muted) }
.text-button,.saving { color:var(--accent); font-weight:700 }
.text-button { min-height:35px; font-size:14px }
.method-title { margin-top:16px!important }
.methods,.names { display:grid; gap:9px; grid-template-columns:repeat(2,minmax(0,1fr)) }
.method { display:flex; align-items:center; gap:9px; border:1px solid var(--line); border-radius:15px; padding:11px 9px }
.method.selected { border-color:var(--accent); background:color-mix(in srgb,var(--accent) 8%,transparent) }
.method.deferred { color:var(--muted) }
.method.deferred strong { color:inherit }
.method svg { width:20px; height:20px; flex:none; fill:none; stroke:currentColor; stroke-width:1.7; stroke-linejoin:round }
.method small,.items small { display:block }
.pickup-note { border-bottom:0; margin-top:10px }
.items { padding:0 0 10px; margin:0 0 12px; list-style:none; border-bottom:1px solid var(--line) }
.items li { display:flex; justify-content:space-between; align-items:center; gap:8px; padding-block:5px }
.items li strong { color:var(--ink) }
.items li>span { white-space:nowrap; font-size:14px }
.sum-row { margin:6px 0 }
.sum-row strong { white-space:nowrap }
.total { border-top:1px solid var(--line); padding-top:12px }
.total strong { font-size:24px }
.summary .primary { width:100%; min-height:44px }
.notice { background:var(--peach); border-radius:12px; padding:9px 12px; margin-top:12px; font-size:14px }
.hint { text-align:center; margin:6px 0 0 }
.names input { color:var(--ink); margin:4px 0; border-color:var(--line) }
.buttons { justify-content:flex-start }
@media(max-width:820px) { .checkout-grid { grid-template-columns:1fr; gap:14px } }
@media(max-width:490px) {
  .progress { gap:8px; font-size:13px }
  .method { gap:5px; padding:8px }
  .method strong,.method small { font-size:13px }
}
</style>
