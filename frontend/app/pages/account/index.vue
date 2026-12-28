<script setup lang="ts">
useHead({ title: 'حساب کاربری | کیشین' })
</script>

<template>
  <AccountPage v-slot="{ phone }">
    <CustomerProfile :key="phone" :phone="phone" />
  </AccountPage>
</template>
