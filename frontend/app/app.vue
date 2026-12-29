<script setup lang="ts">
import { useMenuCart } from '~/composables/useMenuCart'
import { useTheme } from '~/composables/useTheme'
import { useKishinAccount } from '~/composables/useKishinAccount'

const exhibition = useExhibitionMode()
const https = import.meta.server
  ? useRequestHeaders(['x-forwarded-proto'])['x-forwarded-proto'] === 'https'
  : window.location.protocol === 'https:'
const phoneAuth = !exhibition || (https && String(useRuntimeConfig().public.phoneAuthEnabled) === 'true')
const { theme, toggleTheme } = useTheme()
useHead({ htmlAttrs: { 'data-theme': () => theme.value ?? undefined } })

const { count, restore } = useMenuCart()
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
}
provide('open-catering', () => open('پذیرایی'))
provide('open-account', () => open(loginTitle))
provide('confirm-logout', () => open(logoutTitle))

function closeAccount() {
  modal.value?.close()
  if (!account.value && (route.path === '/account' || route.path.startsWith('/account/'))) void navigateTo('/')
  void refreshAccount()
}

onMounted(async () => {
  if (!exhibition) restore()
  if (phoneAuth) await refreshAccount()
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
      <nav v-else-if="exhibition" class="exhibit-nav" aria-label="ناوبری اصلی">
        <NuxtLink to="/menu">منو</NuxtLink>
        <a href="#contact">تماس</a>
      </nav>
      <nav v-else>
        <NuxtLink to="/menu">منوی غذا</NuxtLink>
        <NuxtLink v-if="canManageMenu" to="/admin/menu">مدیریت منو</NuxtLink>
        <button @click="open('پذیرایی')">پذیرایی</button>
        <button @click="open('پیگیری سفارش')">پیگیری سفارش</button>
      </nav>
      <AccountDropdown v-if="phoneAuth && account" :phone="account" :staff="canManageMenu" :show-links="!exhibition" @logout="open(logoutTitle)" />
      <button v-else-if="phoneAuth" class="login" :aria-label="loginTitle" @click="open(loginTitle)">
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
      <NuxtLink v-if="!exhibition && !adminWorkspace" to="/cart" class="bag" :aria-label="`سبد خرید، ${fa(count)} کالا`">
        <svg viewBox="0 0 24 24"><path d="M5 8h14l-1 12H6L5 8zM9 8a3 3 0 0 1 6 0"/></svg>
        <span class="bag-label">سبد خرید</span> <b aria-live="polite">{{ fa(count) }}</b>
      </NuxtLink>
    </header>
    <main>
      <NuxtPage />
    </main>
    <footer v-if="!adminWorkspace" id="contact">
      <div class="brand">
        <img width="104" height="104" src="/kishin/brand-badge.svg" alt="نشان کیشین">
        <img width="153" height="47" src="/kishin/wordmark.svg" alt="کیشین">
      </div>
      <div v-if="!exhibition" class="mobile">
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
        <span v-if="exhibition" dir="rtl">آشپزخانهٔ کیشین · رشت</span>
        <span v-else>Pizza | Pasta | Sandwich</span>
      </div>
    </footer>
    <dialog v-if="phoneAuth" ref="modal" aria-labelledby="dialog-title" @click.self="modal?.close()" @close="panel = ''">
      <div class="inside">
        <div class="row"><h3 id="dialog-title">{{ panel }}</h3><button class="dialog-close" type="button" aria-label="بستن" @click="modal?.close()">×</button></div>
        <template v-if="panel === loginTitle || panel === logoutTitle">
          <AccountForm v-model="account" @done="closeAccount" />
          <button v-if="account" class="outline" type="button" @click="modal?.close()">انصراف</button>
        </template>
        <template v-else>
          <p v-if="panel === 'پذیرایی'">برای هماهنگی منوی مهمانی، تعداد مهمان‌ها و زمان تحویل با ما تماس بگیرید.</p>
          <p v-else>برای پیگیری تلفنی سفارش، شماره موبایلی را که با آن سفارش داده‌اید اعلام کنید.</p>
          <a class="primary" href="tel:01332772501">تماس با کیشین <bdi dir="ltr">۰۱۳ ۳۲۷۷ ۲۵۰۱</bdi></a>
        </template>
      </div>
    </dialog>
  </div>
</template>


<style scoped>
.exhibit-nav { display:flex; margin-inline-start:auto; gap:clamp(10px,2.4vw,27px); font-weight:700 }
.exhibit-nav a { white-space:nowrap; padding-block:8px }
.exhibit-nav [aria-current=page] { color:var(--accent) }
#contact { scroll-margin-top:20px }
@media(max-width:420px) {
  .exhibit-nav { font-size:14px }
  header:has(.exhibit-nav) { gap:8px }
  header:has(.exhibit-nav) .logo { width:clamp(82px,26vw,118px) }
  header:has(.exhibit-nav) .theme-toggle { flex-basis:38px; height:38px }
}
</style>
