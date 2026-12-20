<script setup lang="ts">
const filters = ['همه', 'پیتزا', 'پاستا', 'ساندویچ']
const items = [
  { id: 'pizza', category: 'پیتزا', name: 'پیتزا مارگاریتا', text: 'خمیر دست‌ساز، سس گوجه و پنیر موزارلا' },
  { id: 'alfredo', category: 'پاستا', name: 'پاستا آلفردو', text: 'فتوچینی با سس خامه‌ای و مرغ' },
  { id: 'sandwich', category: 'ساندویچ', name: 'ساندویچ مرغ گریل', text: 'نان تازه، مرغ گریل، کاهو و سس مخصوص' },
  { id: 'pesto', category: 'پاستا', name: 'پاستا پستو', text: 'پنه با سس ریحان، مغز کاج و پارمزان' },
]
const filter = ref('همه')
const visible = computed(() => items.filter(i => filter.value === 'همه' || i.category === filter.value))
const cart = ref<Record<string, number>>({})
const selected = computed(() => items.filter(i => cart.value[i.id]))
const count = computed(() => selected.value.reduce((sum, i) => sum + (cart.value[i.id] || 0), 0))
const fa = (n: number) => n.toLocaleString('fa-IR')
const modal = ref<HTMLDialogElement>()
const panel = ref('')
const account = ref('')
const title = computed(() => account.value ? 'حساب من' : 'ورود یا ثبت‌نام')
function open(name: string) {
  panel.value = name
  modal.value?.showModal()
}
function change(id: string, delta: number) {
  cart.value[id] = Math.max(0, (cart.value[id] || 0) + delta)
  try { localStorage.setItem('kishin-cart', JSON.stringify(cart.value)) } catch {}
}
onMounted(async () => {
  try {
    const saved = JSON.parse(localStorage.getItem('kishin-cart') || '{}')
    for (const { id } of items) {
      if (Number.isSafeInteger(saved[id]) && saved[id] > 0) cart.value[id] = saved[id]
    }
  } catch {}
  const me = await $fetch<{ data: { phone: string } }>('/api/v1/auth/me').catch(() => null)
  account.value = me?.data?.phone || ''
})
</script>

<template>
  <div class="page">
    <header>
      <a href="#" aria-label="خانه کیشین"><picture>
        <source media="(prefers-color-scheme: dark)" srcset="/kishin/wordLight.png">
        <img class="logo" src="/kishin/wordDark.png" alt="کیشین">
      </picture></a>
      <nav>
        <a href="#menu">منوی غذا</a>
        <button @click="open('پذیرایی')">پذیرایی</button>
        <button @click="open('پیگیری سفارش')">پیگیری سفارش</button>
      </nav>
      <button class="login" :aria-label="title" @click="open(title)">
        <span>{{ title }}</span>
        <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
      </button>
      <button class="bag" @click="open('سبد خرید')">
        <svg viewBox="0 0 24 24"><path d="M5 8h14l-1 12H6L5 8zM9 8a3 3 0 0 1 6 0"/></svg>
        سبد خرید <b aria-live="polite">{{ fa(count) }}</b>
      </button>
    </header>
    <main>
      <section class="hero">
        <div class="copy">
          <strong>آشپزخانه و کترینگ کیشین</strong>
          <h1>از آشپزخانه‌ی ما<br><span>تا میز شما</span></h1>
          <p>پیتزا، پاستا و ساندویچ برای یک نفر یا یک مهمانی</p>
          <div class="actions">
            <a class="primary" href="#menu">دیدن منو
              <svg viewBox="0 0 24 24"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
            </a>
            <button class="outline" @click="open('پذیرایی')">سفارش گروهی</button>
          </div>
        </div>
        <picture class="art">
          <source media="(prefers-color-scheme: dark)" srcset="/kishin/heroDark.png">
          <img src="/kishin/heroLight.png" width="636" height="636" alt="پاستای پیچیده دور چنگال" fetchpriority="high">
        </picture>
      </section>
      <section id="menu">
        <div class="heading">
          <h2>امروز چی می‌چسبه؟</h2>
          <div class="filters" role="group" aria-label="دسته‌بندی غذا">
            <button v-for="name in filters" :key="name" :aria-pressed="filter === name" @click="filter = name">{{ name }}</button>
          </div>
        </div>
        <div class="grid">
          <article v-for="item in visible" :key="item.id">
            <DishArt :dish="item.id" />
            <h3>{{ item.name }}</h3>
            <p>{{ item.text }}</p>
            <div class="row">
              <a href="tel:01332772501">استعلام قیمت</a>
              <div class="step">
                <button :aria-label="'افزودن ' + item.name" @click="change(item.id, 1)">+</button>
                <template v-if="cart[item.id]">
                  {{ fa(cart[item.id]!) }}
                  <button :aria-label="'کاهش ' + item.name" @click="change(item.id, -1)">−</button>
                </template>
              </div>
            </div>
          </article>
        </div>
      </section>
    </main>
    <footer>
      <div class="brand">
        <picture><source media="(prefers-color-scheme: dark)" srcset="/kishin/badgeLight.png"><img width="104" src="/kishin/badgeDark.png" alt="Kishin"></picture>
        <picture><source media="(prefers-color-scheme: dark)" srcset="/kishin/wordLight.png"><img width="153" src="/kishin/wordDark.png" alt="کیشین"></picture>
      </div>
      <div class="mobile">
        <button @click="open(title)">{{ title }}</button>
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
        <div class="row"><h3 id="dialog-title">{{ panel }}</h3><button aria-label="بستن" @click="modal?.close()">×</button></div>
        <AccountForm v-if="panel === 'ورود یا ثبت‌نام' || panel === 'حساب من'" v-model="account" @done="modal?.close()" />
        <template v-else-if="panel === 'سبد خرید' && !count">
          <p>سبد خرید شما خالی است.</p>
          <a class="primary" href="#menu" @click="modal?.close()">دیدن منو</a>
        </template>
        <template v-else>
          <template v-if="panel === 'سبد خرید'">
            <div v-for="item in selected" :key="item.id" class="row">
              {{ item.name }}
              <div class="step">
                <button :aria-label="'افزودن ' + item.name" @click="change(item.id, 1)">+</button>
                {{ fa(cart[item.id]!) }}
                <button :aria-label="'کاهش ' + item.name" @click="change(item.id, -1)">−</button>
              </div>
            </div>
            <p>برای دریافت قیمت و ثبت نهایی سفارش با آشپزخانه تماس بگیرید.</p>
          </template>
          <p v-else-if="panel === 'پذیرایی'">برای هماهنگی منوی مهمانی، تعداد مهمان‌ها و زمان تحویل با ما تماس بگیرید.</p>
          <p v-else>برای پیگیری تلفنی سفارش، شماره موبایلی را که با آن سفارش داده‌اید اعلام کنید.</p>
          <a class="primary" href="tel:01332772501">تماس با کیشین <bdi dir="ltr">۰۱۳ ۳۲۷۷ ۲۵۰۱</bdi></a>
        </template>
      </div>
    </dialog>
  </div>
</template>
