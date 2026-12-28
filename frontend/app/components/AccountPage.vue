<script setup lang="ts">
defineProps<{ hideHeading?: boolean }>()
const { account, accountStatus, refreshAccount } = useKishinAccount()
const login = inject<() => void>('open-account')
</script>

<template>
  <section class="account-page">
    <div v-if="!hideHeading" class="crumb"><NuxtLink to="/">خانه</NuxtLink> <span aria-hidden="true">‹</span> حساب کاربری</div>
    <h1 v-if="!hideHeading">حساب کاربری</h1>
    <p v-if="accountStatus === 'pending'" role="status">در حال بررسی حساب…</p>
    <div v-else-if="accountStatus === 'error'">
      <p role="alert">ارتباط با کیشین برقرار نشد.</p>
      <button class="outline" @click="refreshAccount">تلاش دوباره</button>
    </div>
    <slot v-else-if="account" :key="account" :phone="account" />
    <div v-else>
      <p>برای مشاهده اطلاعات شخصی وارد حساب خود شوید.</p>
      <button class="primary" @click="login?.()">ورود یا ثبت‌نام</button>
    </div>
  </section>
</template>

<style scoped>
.account-page { max-width:1060px; margin:clamp(26px,4vw,56px) auto 100px; min-height:50vh }
.crumb { display:flex; align-items:center; gap:12px; color:var(--muted); font-size:15px }
.crumb span { font-size:22px; line-height:1 }
h1 { font-size:clamp(42px,5vw,68px); margin:10px 0 34px }
p { margin-bottom:18px }
@media(max-width:980px) {
  .account-page { max-width:660px; margin-bottom:56px }
  h1 { margin-bottom:20px }
}
</style>
