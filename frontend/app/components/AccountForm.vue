<script setup lang="ts">
const account = defineModel<string>({ required: true })
const emit = defineEmits(['done'])
const phone = ref('')
const code = ref('')
const sent = ref(false)
const message = ref('')
const pending = ref(false)
const remaining = ref(0)
const codeInput = ref<HTMLInputElement>()
const phoneInput = ref<HTMLInputElement>()
const fieldError = ref('')

function normalizeDigits(value: string) {
  return value.replace(/[۰-۹٠-٩]/g, digit => String('۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩'.indexOf(digit) % 10))
}

async function editPhone() {
  sent.value = false
  code.value = ''
  message.value = ''
  fieldError.value = ''
  await nextTick()
  phoneInput.value?.select()
}
let timer: ReturnType<typeof setInterval> | undefined

function startCooldown(seconds: number) {
  clearInterval(timer)
  const until = Date.now() + seconds * 1000
  remaining.value = seconds
  timer = setInterval(() => {
    remaining.value = Math.max(0, Math.ceil((until - Date.now()) / 1000))
    if (!remaining.value) clearInterval(timer)
  }, 1000)
}
onUnmounted(() => clearInterval(timer))

async function submit(resend = false) {
  if (pending.value) return
  const step = account.value ? 'logout' : sent.value && !resend ? 'verify' : 'otp'
  message.value = ''
  fieldError.value = ''
  if (step === 'otp' && !/^09[0-9]{9}$/.test(normalizeDigits(phone.value))) {
    fieldError.value = 'شماره موبایل ۱۱ رقمی را با ۰۹ وارد کنید.'
    phoneInput.value?.focus()
    return
  }
  if (step === 'verify' && !/^[0-9]{6}$/.test(normalizeDigits(code.value))) {
    fieldError.value = 'کد تأیید را به‌صورت شش رقم وارد کنید.'
    codeInput.value?.focus()
    return
  }

  pending.value = true
  try {
    const me = await $fetch<{ data?: { phone: string } }>('/api/v1/auth/me', { ignoreResponseError: true })
    if ((me.data?.phone || '') !== account.value) {
      account.value = me.data?.phone || ''
      emit('done')
      return
    }
    const csrf = document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='))?.slice(11)
    if (!csrf) throw new Error()

    const result = await $fetch<{ message: string, data: { phone: string, resend_after: number } }>(
      '/api/v1/auth/' + step, {
        method: 'POST',
        headers: { 'X-XSRF-TOKEN': decodeURIComponent(csrf), Accept: 'application/json' },
        body: step === 'logout' ? {} : { phone: phone.value, code: step === 'verify' ? code.value : undefined },
      })
    if (step === 'otp') {
      sent.value = true
      code.value = ''
      message.value = result.message
      startCooldown(result.data.resend_after)
    } else {
      account.value = step === 'logout' ? '' : result.data.phone
      emit('done')
    }
  } catch (error) {
    const data = (error as {data?: {message?: string}}).data
    message.value = data?.message && /[آ-ی]/.test(data.message) ? data.message : 'ارتباط با کیشین برقرار نشد. دوباره تلاش کنید.'
  } finally {
    pending.value = false
    await nextTick()
    codeInput.value?.select()
  }
}
</script>

<template>
  <form novalidate @submit.prevent="submit()">
    <p v-if="account">می‌خواهید از حساب <bdi dir="ltr">{{ account }}</bdi> خارج شوید؟</p>
    <template v-else>
      <label v-if="!sent">شماره موبایل
        <input ref="phoneInput" v-model.trim="phone" type="tel" dir="ltr" autocomplete="tel" required maxlength="11" :disabled="pending"
          :aria-invalid="!!fieldError" :aria-describedby="fieldError ? 'auth-field-error' : undefined"
          placeholder="۰۹۱۲۱۲۳۴۵۶۷" @input="fieldError = ''">
      </label>
      <template v-else>
        <div class="auth-phone">
          <bdi dir="ltr">{{ phone }}</bdi>
          <button class="edit-phone" type="button" :disabled="pending" @click="editPhone">ویرایش شماره</button>
        </div>
        <label>کد تأیید شش‌رقمی
          <input ref="codeInput" v-model.trim="code" inputmode="numeric" autocomplete="one-time-code" required minlength="6" maxlength="6" dir="ltr" :disabled="pending"
            :aria-invalid="!!fieldError" :aria-describedby="fieldError ? 'auth-field-error' : undefined" @input="fieldError = ''">
        </label>
        <p v-if="fieldError" id="auth-field-error" class="auth-field-error" role="alert">{{ fieldError }}</p>
        <button type="button" :disabled="pending || remaining > 0" @click="submit(true)">
          {{ remaining ? 'ارسال دوباره تا ' + remaining.toLocaleString('fa-IR') + ' ثانیه دیگر' : 'ارسال دوباره کد' }}
        </button>
      </template>
    </template>
    <p v-if="!sent && fieldError" id="auth-field-error" class="auth-field-error" role="alert">{{ fieldError }}</p>
    <p role="status">{{ message }}</p>
    <button class="primary" :disabled="pending">{{ pending ? 'لطفاً صبر کنید…' : account ? 'خروج از حساب' : sent ? 'تأیید و ورود' : 'دریافت کد تأیید' }}</button>
  </form>
</template>
