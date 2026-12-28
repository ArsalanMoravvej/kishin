<script setup lang="ts">
import type { CustomerAddress } from '~/types/location'

useHead({ title: 'نشانی‌های من | کیشین' })

const { account } = useKishinAccount()
const editing = ref<CustomerAddress | null>()
const notice = ref('')

watch(account, () => {
  editing.value = undefined
  notice.value = ''
})

function finish(message = '') {
  editing.value = undefined
  notice.value = message
  window.scrollTo({ top: 0, behavior: 'instant' })
}
</script>

<template>
  <AccountPage v-slot="{ phone }" :hide-heading="editing !== undefined">
    <LazyCustomerAddressForm v-if="editing !== undefined" :existing="editing ?? undefined" :phone="phone" @close="finish" />
    <CustomerProfile v-else :key="phone" :phone="phone">
      <template #default="{ complete }">
        <p v-if="notice" role="status">{{ notice }}</p>
        <CustomerAddresses v-if="complete" :phone="phone" @edit="editing = $event" />
        <template v-else>
          <h2>نشانی‌های من</h2>
          <p>برای ثبت نشانی ابتدا نام و نام خانوادگی خود را وارد کنید.</p>
          <NuxtLink class="outline" to="/account?edit=1">تکمیل اطلاعات شخصی</NuxtLink>
        </template>
      </template>
    </CustomerProfile>
  </AccountPage>
</template>

<style scoped>
p { margin:12px 0 }
[role=status] { color:var(--accent) }
</style>
