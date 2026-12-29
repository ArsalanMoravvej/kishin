<script setup lang="ts">
import { cartLineKey, type MenuProduct, type MenuResponse, useMenuCart } from '~/composables/useMenuCart'
import { useTheme } from '~/composables/useTheme'
import { useKishinAccount } from '~/composables/useKishinAccount'

const { theme, toggleTheme } = useTheme()
useHead({ htmlAttrs: { 'data-theme': () => theme.value ?? undefined } })

const { cart, change, count, restore } = useMenuCart()
const cartProducts = ref<MenuProduct[]>([])
const cartStatus = ref<'idle' | 'pending' | 'success' | 'error'>('idle')
const selected = computed(() => {
  const products = new Map(cartProducts.value.map(item => [item.slug, item]))
  return cart.value.map(line => {
    const product = products.get(line.slug)
    const variants = product?.ordering?.variants ?? []
    const variant = variants.find(option => option.id === line.variant_id)
    const extras = line.extra_ids.map(id => product?.ordering?.extras.find(option => option.id === id))
    const labels = [
      ...(line.variant_id !== null ? [variant?.name ?? 'نوع حذف‌شده'] : []),
      ...extras.map(extra => extra?.name ?? 'افزودنی حذف‌شده'),
    ]
    const unavailable = !product?.is_available
      || (line.variant_id === null ? variants.length > 0 : !variant?.is_available)
      || extras.some(extra => !extra?.is_available)
    return { line, labels, unavailable, name: product?.name ?? 'غذای حذف‌شده' }
  })
})
const fa = (n: number) => n.toLocaleString('fa-IR')

const modal = ref<HTMLDialogElement>()
const panel = ref('')
const { account, canManageMenu, refreshAccount } = useKishinAccount()
const route = useRoute()
const adminWorkspace = computed(() => route.path === '/admin' || route.path.startsWith('/admin/'))
const loginTitle = 'ورود یا ثبت‌نام'
const logoutTitle = 'خروج از حساب'

function open(name: string) {
  panel.value = name
  modal.value?.showModal()
  if (name === 'سبد خرید' && count.value) void loadCart()
}
provide('open-catering', () => open('پذیرایی'))
provide('open-account', () => open(loginTitle))
provide('confirm-logout', () => open(logoutTitle))

function closeAccount() {
  modal.value?.close()
  if (!account.value && (route.path === '/account' || route.path.startsWith('/account/'))) void navigateTo('/')
  void refreshAccount()
}

async function loadCart() {
  cartStatus.value = 'pending'
  try {
    const { data } = await $fetch<MenuResponse>('/api/v1/menu')
    cartProducts.value = data.flatMap(category => category.products)
    cartStatus.value = 'success'
  } catch {
    cartStatus.value = 'error'
  }
}

onMounted(async () => {
  restore()
  await refreshAccount()
})
</script>

<template>
  <div class="page" :class="{ 'staff-workspace': adminWorkspace }">
    <header :class="{ 'staff-header': adminWorkspace }">
      <NuxtLink to="/" aria-label="خانه کیشین">
        <img class="logo" src="/kishin/wordmark.svg" width="167" height="51" alt="کیشین">
      </NuxtLink>
      <div v-if="adminWorkspace" class="staff-heading">
        <span class="staff-tag">پنل مدیریت</span>
        <NuxtLink to="/menu">بازگشت به منوی مشتریان <span aria-hidden="true">←</span></NuxtLink>
      </div>
      <nav v-else>
        <NuxtLink to="/menu">منوی غذا</NuxtLink>
        <NuxtLink v-if="canManageMenu" to="/admin/menu">مدیریت منو</NuxtLink>
        <button @click="open('پذیرایی')">پذیرایی</button>
        <button @click="open('پیگیری سفارش')">پیگیری سفارش</button>
      </nav>
      <AccountDropdown v-if="account" :phone="account" :staff="canManageMenu" @logout="open(logoutTitle)" />
      <button v-else class="login" :aria-label="loginTitle" @click="open(loginTitle)">
        <span>{{ loginTitle }}</span>
        <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
      </button>
      <button type="button" class="theme-toggle" aria-label="تغییر بین حالت روشن و تاریک" @click="toggleTheme">
        <svg aria-hidden="true" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2">
          <path class="moon" d="M21 13A9 9 0 0 1 11 3a9 9 0 1 0 10 10Z" stroke-linejoin="round"/>
          <g class="sun" stroke-linecap="round">
            <circle cx="12" cy="12" r="4"/>
            <path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/>
          </g>
        </svg>
      </button>
      <button v-if="!adminWorkspace" class="bag" :aria-label="`سبد خرید، ${fa(count)} کالا`" @click="open('سبد خرید')">
        <svg viewBox="0 0 24 24"><path d="M5 8h14l-1 12H6L5 8zM9 8a3 3 0 0 1 6 0"/></svg>
        <span class="bag-label">سبد خرید</span> <b aria-live="polite">{{ fa(count) }}</b>
      </button>
    </header>
    <main>
      <NuxtPage />
    </main>
    <footer v-if="!adminWorkspace">
      <div class="brand">
        <img width="104" height="104" src="/kishin/brand-badge.svg" alt="نشان کیشین">
        <img width="153" height="47" src="/kishin/wordmark.svg" alt="کیشین">
      </div>
      <div class="mobile">
        <NuxtLink to="/menu">منو</NuxtLink>
        <NuxtLink v-if="canManageMenu" to="/admin/menu">مدیریت منو</NuxtLink>
        <NuxtLink v-if="account" to="/account">حساب من</NuxtLink>
        <button v-else @click="open(loginTitle)">{{ loginTitle }}</button>
        <button @click="open('پیگیری سفارش')">پیگیری سفارش</button>
      </div>
      <div dir="ltr" class="contacts">
        <a href="https://www.instagram.com/kishin_kitchen/">@kishin_kitchen</a>
        <a href="tel:01332772501">013 3277 2501</a>
        <a href="tel:09351754189">0935 175 4189</a>
        Pizza | Pasta | Sandwich
      </div>
    </footer>
    <dialog ref="modal" aria-labelledby="dialog-title" @click.self="modal?.close()" @close="panel = ''">
      <div class="inside">
        <div class="row"><h3 id="dialog-title">{{ panel }}</h3><button class="dialog-close" type="button" aria-label="بستن" @click="modal?.close()">×</button></div>
        <template v-if="panel === loginTitle || panel === logoutTitle">
          <AccountForm v-model="account" @done="closeAccount" />
          <button v-if="account" class="outline" type="button" @click="modal?.close()">انصراف</button>
        </template>
        <template v-else-if="panel === 'سبد خرید' && !count">
          <p>سبد خرید شما خالی است.</p>
          <NuxtLink class="primary" to="/menu" @click="modal?.close()">دیدن منو</NuxtLink>
        </template>
        <template v-else>
          <template v-if="panel === 'سبد خرید'">
            <p v-if="cartStatus === 'pending'" role="status">در حال بررسی سبد خرید…</p>
            <template v-else-if="cartStatus === 'error'">
              <p role="alert">بارگیری سبد خرید ممکن نشد.</p>
              <button class="outline" type="button" @click="loadCart">تلاش دوباره</button>
            </template>
            <template v-else>
              <div v-for="item in selected" :key="cartLineKey(item.line)" class="row cart-row">
                <div>
                  <strong>{{ item.name }}</strong>
                  <small v-if="item.labels.length" class="cart-options">{{ item.labels.join(' · ') }}</small>
                  <small v-if="item.unavailable" class="cart-options auth-field-error">این انتخاب در دسترس نیست.</small>
                </div>
                <div class="step">
                  <button :disabled="item.unavailable || item.line.quantity >= 100" :aria-label="'افزودن ' + item.name" @click="change(item.line, 1)">+</button>
                  {{ fa(item.line.quantity) }}
                  <button :aria-label="'کاهش ' + item.name" @click="change(item.line, -1)">−</button>
                </div>
              </div>
              <p>برای ثبت نهایی سفارش با آشپزخانه تماس بگیرید.</p>
            </template>
          </template>
          <p v-else-if="panel === 'پذیرایی'">برای هماهنگی منوی مهمانی، تعداد مهمان‌ها و زمان تحویل با ما تماس بگیرید.</p>
          <p v-else>برای پیگیری تلفنی سفارش، شماره موبایلی را که با آن سفارش داده‌اید اعلام کنید.</p>
          <a class="primary" href="tel:01332772501">تماس با کیشین <bdi dir="ltr">۰۱۳ ۳۲۷۷ ۲۵۰۱</bdi></a>
        </template>
      </div>
    </dialog>
  </div>
</template>

<style scoped>
.cart-row { gap:10px }
.cart-options { display:block }
</style>
