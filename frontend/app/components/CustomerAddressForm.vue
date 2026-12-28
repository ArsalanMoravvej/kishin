<script setup lang="ts">
import type { CustomerAddress, SelectedLocation } from '~/types/location'

const props = defineProps<{ phone: string, existing?: CustomerAddress }>()
const emit = defineEmits<{ close: [message?: string] }>()
const { write, errorMessage } = useAddressApi(props.phone)
const saved = props.existing
const location = ref<SelectedLocation | undefined>(saved && {
  latitude: saved.latitude, longitude: saved.longitude, address: null,
})
const picking = ref(!saved)
const title = ref(saved && !['خانه', 'محل کار'].includes(saved.title) ? 'سایر' : saved?.title ?? 'خانه')
const custom = ref(title.value === 'سایر' ? saved?.title ?? '' : '')
const address = ref(saved?.address ?? '')
const plaque = ref(saved?.plaque ?? '')
const unit = ref(saved?.unit ?? '')
const notes = ref(saved?.delivery_notes ?? '')
const otherRecipient = ref(!!saved?.recipient_phone)
const recipient = ref(saved?.recipient_name ?? '')
const phoneNumber = ref(saved?.recipient_phone ?? '')
const isDefault = ref(saved?.is_default ?? false)
const saving = ref(false)
const failure = ref('')
const heading = ref<HTMLHeadingElement>()

function focusStep() {
  nextTick(() => {
    heading.value?.focus({ preventScroll: true })
    window.scrollTo({ top: 0, behavior: 'instant' })
  })
}

onMounted(focusStep)

function changeLocation() {
  failure.value = ''
  picking.value = true
  focusStep()
}

function confirmLocation(point: SelectedLocation) {
  if (!address.value.trim() || address.value === location.value?.address) {
    address.value = point.address ?? ''
  }
  location.value = point
  picking.value = false
  focusStep()
}

async function save() {
  if (!location.value || saving.value) return
  const name = title.value === 'سایر' ? custom.value.trim() : title.value
  if (!name) {
    failure.value = 'عنوان نشانی را وارد کنید.'
    return
  }
  if (!address.value.trim()) {
    failure.value = 'نشانی کامل را وارد کنید.'
    return
  }
  if (otherRecipient.value && (!recipient.value.trim() || !phoneNumber.value.trim())) {
    failure.value = 'نام و شماره موبایل گیرنده را وارد کنید.'
    return
  }

  saving.value = true
  failure.value = ''
  try {
    const result = await write(saved ? 'PUT' : 'POST', saved?.id, {
      title: name,
      address: address.value.trim(),
      latitude: location.value.latitude,
      longitude: location.value.longitude,
      plaque: plaque.value.trim() || null,
      unit: unit.value.trim() || null,
      delivery_notes: notes.value.trim() || null,
      recipient_name: otherRecipient.value ? recipient.value.trim() : null,
      recipient_phone: otherRecipient.value ? phoneNumber.value.trim() : null,
      is_default: isDefault.value,
    })
    if (result) emit('close', result.message)
  } catch (error) {
    failure.value = await errorMessage(error)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="address-flow">
    <div class="top">
      <div>
        <button class="back" :disabled="saving" @click="emit('close')">→ &nbsp; نشانی‌های من</button>
        <h1 ref="heading" tabindex="-1">{{ saved ? 'ویرایش نشانی' : 'نشانی جدید' }}</h1>
      </div>
      <div class="steps">
        <div :class="{ active: picking }"><span>{{ picking ? '۱' : '✓' }}</span>انتخاب موقعیت</div>
        <i />
        <div :class="{ active: !picking }"><span>۲</span>جزئیات نشانی</div>
      </div>
    </div>
    <LocationPicker v-if="picking" :initial="location" @confirm="confirmLocation" />
    <form v-else-if="location" novalidate @submit.prevent="save">
      <fieldset :disabled="saving">
        <div class="grid">
          <section>
            <div>
              <div class="label">عنوان نشانی</div>
              <div class="chips">
                <button v-for="name in ['خانه', 'محل کار', 'سایر']" :key="name" type="button" :aria-pressed="title === name" @click="title = name">
                  <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path v-if="name === 'خانه'" d="m3 10 9-7 9 7v10H15v-7H9v7H3Z"/>
                    <g v-else-if="name === 'محل کار'"><rect x="3" y="7" width="18" height="14" rx="3"/><path d="M8 7V4h8v3M3 12q9 5 18 0M12 13v3"/></g>
                    <path v-else d="M12 5v14M5 12h14"/>
                  </svg>{{ name }}
                </button>
              </div>
              <input v-if="title === 'سایر'" v-model="custom" aria-label="عنوان دلخواه" maxlength="100" placeholder="مثلاً خانه پدری">
            </div>
            <div>
              <label for="addr">نشانی کامل</label>
              <textarea id="addr" v-model="address" maxlength="1000" required />
            </div>
            <div class="pair">
              <div><label for="num">پلاک</label><input id="num" v-model="plaque" maxlength="50"></div>
              <div><label for="unit">واحد</label><input id="unit" v-model="unit" maxlength="50"></div>
            </div>
            <div>
              <label for="notes">توضیحات برای پیک <small> (اختیاری)</small></label>
              <input id="notes" v-model="notes" maxlength="1000" placeholder="مثلاً زنگ سمت راست را بزنید">
            </div>
          </section>
          <aside>
            <div class="preview">
              <NeshanMap preview :initial="location" />
              <button type="button" class="edit" @click="changeLocation">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 16 13-13 4 4-13 13-5 1Z M14 6l4 4"/></svg>
                تغییر موقعیت
              </button>
            </div>
            <button type="button" class="line" :aria-pressed="otherRecipient" @click="otherRecipient = !otherRecipient">
              <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M4 21a8 7 0 0 1 16 0"/></svg>
              <span>تحویل به شخص دیگر<small>نام و شماره تماس گیرنده را وارد کنید.</small></span><i class="toggle" />
            </button>
            <div v-if="otherRecipient" class="recipient">
              <label for="recipient">نام و نام خانوادگی گیرنده</label>
              <input id="recipient" v-model="recipient" maxlength="200" required>
              <label for="phoneNumber">شماره موبایل گیرنده</label>
              <input id="phoneNumber" v-model="phoneNumber" type="tel" dir="ltr" required>
            </div>
            <button type="button" class="line" :disabled="saved?.is_default" :aria-pressed="isDefault" @click="isDefault = !isDefault">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 3 6 6 1-4.5 4.5 1 6.5-5.5-3-5.5 3 1-6.5L3 10l6-1Z"/></svg>
              <span>نشانی پیش‌فرض<small>{{ saved?.is_default ? 'برای تغییر، نشانی دیگری را پیش‌فرض کنید.' : saved ? 'برای سفارش‌های بعدی انتخاب شود.' : 'اولین نشانی به‌صورت خودکار پیش‌فرض می‌شود.' }}</small></span><i class="toggle" />
            </button>
          </aside>
        </div>
        <div class="bottom">
          <p v-if="failure" role="alert">{{ failure }}</p>
          <div class="buttons">
            <button type="button" @click="changeLocation">بازگشت به نقشه</button>
            <button class="save">{{ saving ? 'در حال ثبت…' : saved ? 'ذخیره تغییرات' : 'ذخیره نشانی' }}</button>
          </div>
        </div>
      </fieldset>
    </form>
  </div>
</template>

<style scoped>
.address-flow { max-width:980px; margin:auto; font-size:17px }
form { display:block }
fieldset { min-width:0; border:0; padding:0; margin:0 }
button { font-weight:bold }
svg { width:21px; height:21px; fill:none; stroke:currentColor; stroke-width:1.75; stroke-linecap:round; stroke-linejoin:round }
.top,.pair,.chips,.buttons,.line,.steps { display:flex; align-items:center; justify-content:space-between; gap:12px }
.top { margin-bottom:26px }
h1 { font-size:42px; line-height:1.3; margin:10px 0 0; outline:none }
.back,small,.steps { font-size:15px; color:var(--muted) }
.steps .active { color:var(--accent); font-weight:bold }
.steps i { width:36px; height:1px; background:var(--line) }
.steps span { border-radius:50%; display:inline-grid; place-items:center; width:25px; height:25px; margin-left:5px; background:var(--chip); font-size:14px }
.active span,.save { background:var(--accent); color:var(--on) }
.grid { display:grid; grid-template-columns:minmax(0,1.25fr) minmax(0,1fr); gap:48px; padding:30px 0; border-block:1px solid var(--line) }
label,.label { font-weight:bold; display:block; margin-bottom:8px }
input,textarea { font:inherit; color:inherit; background:transparent; border:1px solid var(--line); border-radius:14px; width:100%; padding:11px 15px; display:block; margin:0 }
textarea { resize:vertical; min-height:84px; line-height:1.65 }
section>div+div { margin-top:19px }
.chips { justify-content:start; gap:8px }
.chips button,.edit { display:flex; align-items:center; justify-content:center; gap:8px; padding:9px 22px; border-radius:32px; border:1px solid var(--line); font-size:16px }
.chips [aria-pressed=true] { color:var(--accent); border-color:var(--accent); background:color-mix(in srgb,var(--accent) 8%,transparent) }
.chips button:hover,.edit:hover { border-color:var(--accent) }
.pair>div { flex:1; min-width:0 }
.preview { position:relative }
.preview .map { height:226px }
.edit { position:absolute; bottom:32px; right:12px; background:var(--bg); padding:7px 14px; font-size:15px }
.line { padding:19px 0; width:100%; text-align:right; border-bottom:1px solid var(--line) }
.line span { flex:1 }
small { font-weight:400 }
.line small { display:block; margin-top:3px }
.toggle { width:44px; height:25px; border-radius:20px; background:var(--line); padding:4px }
.toggle:before { content:''; display:block; background:var(--bg); width:17px; height:17px; border-radius:50%; transition:transform .2s }
.line[aria-pressed=true] .toggle { background:var(--accent) }
.line[aria-pressed=true] .toggle:before { transform:translateX(-19px); background:var(--on) }
.recipient,.chips+input,.recipient input+label { margin-top:12px }
.buttons { justify-content:end; gap:26px; padding:18px 0 }
.save { border-radius:50px; padding:14px 52px; font-size:18px }
[role=alert] { color:var(--accent); margin:0; padding-top:12px }
@media(max-width:980px) {
  .grid,aside { display:contents }
  fieldset { display:flex; flex-direction:column }
  .preview { order:-1; margin-bottom:18px }
  .preview .map { height:170px }
  .top { margin-bottom:18px }
  h1 { font-size:31px }
  .line { padding:15px 0 }
  section>div+div { margin-top:14px }
  .bottom { position:sticky; bottom:0; background:var(--bg); z-index:1; padding-bottom:env(safe-area-inset-bottom) }
  .buttons { padding:14px 0; justify-content:space-between; gap:14px }
  .save { flex:1; padding:14px 6px }
}
@media(max-width:540px) {
  .steps { font-size:0; gap:2px }
  .steps i { width:18px }
  .chips button { padding:8px 4px; flex:1; white-space:nowrap; gap:4px }
}
</style>
