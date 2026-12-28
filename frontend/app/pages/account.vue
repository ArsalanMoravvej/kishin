<script setup lang="ts">
import type { SelectedLocation } from '~/types/location'

useHead({ title: 'حساب کاربری | کیشین' })

const { account, accountStatus, refreshAccount } = useKishinAccount()
const login = inject<() => void>('open-account')
const showMap = ref(false)
const selected = ref<SelectedLocation>()

watch(account, () => {
  showMap.value = false
  selected.value = undefined
})

function confirmLocation(location: SelectedLocation) {
  selected.value = location
  showMap.value = false
}
</script>

<template>
  <section class="account-page">
    <div class="crumb"><NuxtLink to="/">خانه</NuxtLink> <span aria-hidden="true">‹</span> حساب کاربری</div>
    <h1>حساب کاربری</h1>
    <p v-if="accountStatus === 'pending'" role="status">در حال بررسی حساب…</p>
    <div v-else-if="accountStatus === 'error'">
      <p role="alert">ارتباط با کیشین برقرار نشد.</p>
      <button class="outline" @click="refreshAccount">تلاش دوباره</button>
    </div>
    <template v-else-if="account">
      <CustomerProfile :key="account" :phone="account" />
      <button class="outline map-toggle" type="button" :aria-expanded="showMap" @click="showMap = !showMap">
        {{ showMap ? 'بستن نقشه' : selected ? 'تغییر موقعیت' : 'انتخاب موقعیت روی نقشه' }}
      </button>
      <LazyLocationPicker v-if="showMap" :initial="selected" @confirm="confirmLocation" />
      <div v-else-if="selected" role="status">
        <strong>{{ selected.address || 'موقعیت انتخاب‌شده' }}</strong>
        <bdi dir="ltr">{{ selected.latitude.toFixed(6) }}, {{ selected.longitude.toFixed(6) }}</bdi>
        <p>این موقعیت هنوز ذخیره نشده است.</p>
      </div>
    </template>
    <div v-else>
      <p>برای مشاهده اطلاعات شخصی وارد حساب خود شوید.</p>
      <button class="primary" @click="login?.()">ورود یا ثبت‌نام</button>
    </div>
  </section>
</template>

<style scoped>
bdi { display:block; color:var(--muted) }
.map-toggle { margin:24px 0 16px }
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
