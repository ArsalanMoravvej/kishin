<script setup lang="ts">
import type { Coordinates, SelectedLocation } from '~/types/location'

const props = defineProps<{ initial?: SelectedLocation }>()
const emit = defineEmits<{ confirm: [SelectedLocation] }>()
const { refreshAccount } = useKishinAccount()
const ready = ref(false)
const query = ref('')
const target = ref<Coordinates>()
const point = ref<Coordinates | undefined>(props.initial)
const address = ref(props.initial?.address ?? null)
const message = ref('')
const busy = ref('')
let timer: ReturnType<typeof setTimeout>
let request: AbortController | undefined
let revision = 0

function cancel() {
  revision++
  clearTimeout(timer)
  request?.abort()
  busy.value = ''
  message.value = ''
}

async function lookup<T>(path: string, body: Coordinates | { address: string }) {
  const csrf = document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='))?.slice(11)
  const controller = new AbortController()
  request = controller
  try {
    const { data } = await $fetch<{ data: T | null }>('/api/v1/location/' + path, {
      method: 'POST', body, retry: 0, timeout: 9000, signal: controller.signal,
      headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(csrf ?? '') },
    })
    if (!controller.signal.aborted) return data
  } catch (error) {
    if (controller.signal.aborted) return
    const { status, data } = error as { status?: number, data?: { message?: string } }
    if (status === 401) await refreshAccount()
    else message.value = (status === 429 || status === 422) && data?.message
      ? data.message : 'دریافت نشانی ممکن نشد. موقعیت را روی نقشه انتخاب کنید.'
  } finally {
    if (!controller.signal.aborted) busy.value = ''
  }
}

async function search() {
  if (!query.value.trim() || !ready.value) return
  cancel()
  busy.value = 'در حال جست‌وجو…'
  const result = await lookup<Coordinates>('geocode', { address: query.value.trim() })
  if (result) target.value = result
  else if (result === null) message.value = 'نشانی پیدا نشد. نقشه را جابه‌جا کنید.'
}

function locate() {
  cancel()
  const current = revision
  busy.value = 'در حال یافتن موقعیت…'
  function failed() {
    if (current !== revision) return
    busy.value = ''
    message.value = 'موقعیت شما پیدا نشد. دسترسی به مکان را بررسی کنید.'
  }
  if (!navigator.geolocation) return failed()
  navigator.geolocation.getCurrentPosition(({ coords }) => {
    if (current !== revision) return
    busy.value = ''
    target.value = { latitude: coords.latitude, longitude: coords.longitude }
  }, failed, { enableHighAccuracy: true, timeout: 10000 })
}

function moving() {
  cancel()
  point.value = undefined
  address.value = null
}

function settled(center: Coordinates) {
  cancel()
  point.value = center
  busy.value = 'در حال دریافت نشانی…'
  timer = setTimeout(async () => {
    const result = await lookup<{ address: string }>('reverse-geocode', center)
    if (result) address.value = result.address
    else if (result === null) message.value = 'برای این نقطه نشانی پیدا نشد. می‌توانید موقعیت را تأیید کنید.'
  }, 600)
}

function confirm() {
  if (ready.value && point.value && !busy.value) emit('confirm', { ...point.value, address: address.value })
}

onBeforeUnmount(cancel)
</script>

<template>
  <section class="picker" aria-label="انتخاب موقعیت">
    <form @submit.prevent="search">
      <input v-model="query" type="search" maxlength="1000" placeholder="جست‌وجوی نشانی در رشت" aria-label="جست‌وجوی نشانی در رشت">
      <button class="outline" :disabled="!ready || !query.trim() || !!busy">جست‌وجو</button>
      <button type="button" class="locate" :disabled="!ready || !!busy" @click="locate">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/><path d="M12 1v3m0 16v3M1 12h3m16 0h3"/></svg>
        موقعیت من
      </button>
    </form>
    <NeshanMap :initial="point" :target="target" @ready="ready = $event" @moving="moving" @settled="settled" />
    <div class="summary">
      <div role="status">
        <p v-if="busy || message">{{ busy || message }}</p>
        <strong v-if="address">{{ address }}</strong>
        <p v-else-if="!busy && !message">نقشه را جابه‌جا کنید تا نشانگر روی محل دقیق قرار بگیرد.</p>
      </div>
      <button class="primary" :disabled="!ready || !point || !!busy" @click="confirm">تأیید موقعیت</button>
    </div>
  </section>
</template>

<style scoped>
.picker { border:1px solid var(--line); border-radius:28px; padding:clamp(12px,2vw,24px) }
form,.summary,.locate { display:flex; align-items:center; gap:12px }
form { margin-bottom:16px }
input { min-width:0; color:var(--ink); margin:0 }
button { white-space:nowrap; font-weight:bold }
.locate { color:var(--accent); gap:6px; min-height:44px }
svg { width:21px; stroke:currentColor; fill:none; stroke-width:1.8 }
.summary { margin-top:18px; justify-content:space-between }
p { margin:0; color:var(--muted) }
@media(max-width:640px) {
  form { display:grid; grid-template-columns:1fr auto; gap:6px }
  .outline { padding:0 16px; min-height:46px }
  .locate { grid-column:1/-1; justify-self:start }
  .summary { flex-direction:column; align-items:stretch }
}
</style>
