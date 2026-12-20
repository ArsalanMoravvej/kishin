<script setup lang="ts">
const account = defineModel<string>({ required: true })
const emit = defineEmits(['done'])
const phone = ref('')
const code = ref('')
const sent = ref(false)
const message = ref('')
const pending = ref(false)

async function submit() {
  if (pending.value) return
  pending.value = true
  const logout = Boolean(account.value)
  try {
    await $fetch('/api/v1/auth/me', { ignoreResponseError: true })
    const csrf = document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='))?.slice(11)
    if (!csrf) throw new Error()
    const result = await $fetch<{ message: string, data: { phone: string, authenticated: boolean } }>(
      logout ? '/api/v1/auth/logout' : '/api/v1/auth/login', {
        method: 'POST',
        headers: { 'X-XSRF-TOKEN': decodeURIComponent(csrf), Accept: 'application/json' },
        body: logout ? {} : { phone: phone.value, code: sent.value ? code.value : undefined },
      })
    if (logout || result.data.authenticated) {
      account.value = logout ? '' : result.data.phone
      emit('done')
    } else {
      sent.value = true
      message.value = result.message
    }
  } catch (error) {
    const data = (error as {data?: {message?: string}}).data
    message.value = data?.message && /[آ-ی]/.test(data.message) ? data.message : 'ارتباط با کیشین برقرار نشد. دوباره تلاش کنید.'
  } finally {
    pending.value = false
  }
}
</script>

<template>
  <form @submit.prevent="submit">
    <p v-if="account">{{ account }}</p>
    <template v-else>
      <label v-if="!sent">شماره موبایل
        <input v-model.trim="phone" type="tel" autocomplete="tel" required maxlength="11" placeholder="۰۹۱۲۱۲۳۴۵۶۷">
      </label>
      <template v-else>
        <label>کد ورود
          <input v-model.trim="code" inputmode="numeric" autocomplete="one-time-code" required maxlength="6" dir="ltr">
        </label>
        <button type="button" :disabled="pending" @click="sent = false; code = ''; message = ''">ویرایش شماره یا ارسال دوباره</button>
      </template>
    </template>
    <p role="status">{{ message }}</p>
    <button class="primary" :disabled="pending">{{ pending ? 'لطفاً صبر کنید…' : account ? 'خروج' : sent ? 'ورود' : 'دریافت کد ورود' }}</button>
  </form>
</template>
