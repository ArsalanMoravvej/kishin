<script setup lang="ts">
interface Profile {
  first_name: string | null
  last_name: string | null
  phone: string
  is_complete: boolean
}

const props = defineProps<{ phone: string }>()
const logout = inject<() => void>('confirm-logout')
const { refreshAccount, verified } = useKishinAccount()
const route = useRoute()
const router = useRouter()
const endpoint = '/api/v1/customer/profile'
const fields = [
  { key: 'first_name', label: 'نام', autocomplete: 'given-name' },
  { key: 'last_name', label: 'نام خانوادگی', autocomplete: 'family-name' },
] as const
const profile = ref<Profile>()
const draft = reactive({ first_name: '', last_name: '' })
const errors = ref<Record<string, string[]>>({})
const failure = ref('')
const notice = ref('')
const saving = ref(false)
const editing = computed(() => route.query.edit === '1' || !profile.value?.is_complete)
const { theme } = useTheme()

function resetForm() {
  draft.first_name = profile.value?.first_name ?? ''
  draft.last_name = profile.value?.last_name ?? ''
  errors.value = {}
  failure.value = ''
  notice.value = ''
}

watch(() => route.query.edit, () => {
  if (!saving.value) resetForm()
})

async function handleError(error: unknown) {
  const { status, data } = error as { status?: number, data?: { errors?: Record<string, string[]> } }
  if (status === 401) {
    await refreshAccount()
  } else if (status === 419) {
    failure.value = 'نشست شما تغییر کرده است. دوباره تلاش کنید.'
  } else if (status === 422 && data?.errors) {
    errors.value = data.errors
  } else {
    failure.value = 'ارتباط با کیشین برقرار نشد. دوباره تلاش کنید.'
  }
}

async function loadProfile() {
  failure.value = ''
  try {
    const { data } = await $fetch<{ data: Profile }>(endpoint, { retry: 0 })
    if (data.phone !== props.phone) return refreshAccount()
    profile.value = data
    resetForm()
  } catch (error) {
    await handleError(error)
  }
}

async function save() {
  if (saving.value || !editing.value) return
  errors.value = {}
  failure.value = ''
  for (const { key, label } of fields) {
    if (!draft[key].trim()) errors.value[key] = ['لطفاً ' + label + ' را وارد کنید.']
  }
  if (Object.keys(errors.value).length) return

  saving.value = true
  try {
    const { data: session } = await $fetch<{ data: { phone: string } }>('/api/v1/auth/me', { retry: 0 })
    const csrf = document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='))?.slice(11)
    if (session.phone !== props.phone) return await refreshAccount()
    if (!csrf) {
      failure.value = 'ذخیره اطلاعات ممکن نشد. صفحه را دوباره بارگیری کنید.'
      return
    }

    const result = await $fetch<{ data: Profile, message: string }>(endpoint, {
      method: 'PUT',
      headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(csrf) },
      body: { first_name: draft.first_name.trim(), last_name: draft.last_name.trim() },
      retry: 0,
    })
    profile.value = result.data
    if (route.query.edit) await router.replace('/account')
    resetForm()
    notice.value = result.message
  } catch (error) {
    await handleError(error)
  } finally {
    saving.value = false
  }
}

onMounted(loadProfile)
</script>

<template>
  <div v-if="!profile">
    <template v-if="failure">
      <p role="alert">{{ failure }}</p>
      <button class="outline" @click="loadProfile">تلاش دوباره</button>
    </template>
    <p v-else role="status">در حال دریافت اطلاعات…</p>
  </div>
  <div v-else class="profile">
    <aside>
      <div class="welcome">
        <picture aria-hidden="true">
          <source :media="theme === 'dark' ? 'all' : theme === 'light' ? 'not all' : '(prefers-color-scheme: dark)'" srcset="/kishin/heroDark.png">
          <img src="/kishin/heroLight.png" alt="">
        </picture>
        <span>خوش اومدی،</span>
        <b>{{ profile.first_name ? profile.first_name + ' جان' : 'همراه کیشین' }}</b>
      </div>
      <NuxtLink class="overview" to="/account">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
        اطلاعات شخصی
        <svg class="end" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
      </NuxtLink>
      <NuxtLink class="overview" to="/account/addresses">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
        نشانی‌های من
        <svg class="end" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
      </NuxtLink>
    </aside>
    <div class="details">
      <slot :complete="profile.is_complete">
        <div class="row">
          <h2>{{ !profile.is_complete ? 'تکمیل اطلاعات' : editing ? 'ویرایش اطلاعات' : 'اطلاعات شخصی' }}</h2>
          <NuxtLink v-if="!editing" class="edit" to="/account?edit=1">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l4 4M4 20l5-1L21 7a2.83 2.83 0 0 0-4-4L5 15z"/></svg>ویرایش
          </NuxtLink>
        </div>
        <div class="phone">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2h10q2 0 2 2v16q0 2-2 2H7q-2 0-2-2V4q0-2 2-2M11 18h2"/></svg>
          <div>شماره موبایل<bdi dir="ltr">{{ profile.phone }}</bdi></div>
          <span v-if="verified" class="verified end"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12l5 5L20 6"/></svg>تأیید شده</span>
        </div>
        <form v-if="editing" novalidate @submit.prevent="save">
          <div class="names">
            <label v-for="field in fields" :key="field.key">{{ field.label }}
              <input v-model="draft[field.key]" :autocomplete="field.autocomplete" :name="field.key"
                required maxlength="100" :disabled="saving" :aria-invalid="!!errors[field.key]"
                :aria-describedby="errors[field.key] ? field.key + '-error' : undefined"
                @input="delete errors[field.key]">
              <span v-if="errors[field.key]" :id="field.key + '-error'" role="alert" class="auth-field-error">{{ errors[field.key]?.[0] }}</span>
            </label>
          </div>
          <p v-if="!profile.is_complete">برای ثبت سفارش، نام و نام خانوادگی خود را وارد کنید.</p>
          <p v-if="failure" role="alert" class="auth-field-error">{{ failure }}</p>
          <div class="actions">
            <button type="submit" class="primary" :disabled="saving">{{ saving ? 'در حال ذخیره…' : profile.is_complete ? 'ذخیره تغییرات' : 'ذخیره اطلاعات' }}</button>
            <button v-if="profile.is_complete" type="button" class="outline" :disabled="saving" @click="router.replace('/account')">انصراف</button>
          </div>
        </form>
        <dl v-else class="names">
          <div v-for="field in fields" :key="field.key"><dt>{{ field.label }}</dt><dd>{{ profile[field.key] }}</dd></div>
        </dl>
        <p role="status">{{ notice }}</p>
      </slot>
    </div>
    <button class="logout" :disabled="saving" @click="logout?.()">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 4h7v16h-7M15 12H3m5-5-5 5 5 5"/></svg>خروج از حساب
    </button>
  </div>
</template>

<style scoped>
.profile { display:grid; grid-template-columns:34% minmax(0,1fr); grid-template-rows:max-content 1fr; gap:6px 6%; align-items:start; animation:rise .3s ease-out }
.details { grid-column:2; grid-row:1 / 3; min-width:0 }
.welcome { height:208px; border-radius:30px; background:var(--peach); color:light-dark(#922316,var(--accent)); padding:32px 26px; position:relative; overflow:hidden; isolation:isolate; font-size:18px }
.welcome picture { position:absolute; width:260px; max-width:none; left:-88px; top:-16px; z-index:-1 }
.welcome b { display:block; font-size:clamp(24px,2.4vw,32px); max-width:58%; white-space:nowrap; overflow:hidden; text-overflow:ellipsis }
svg { flex:none; width:21px; fill:none; stroke:currentColor; stroke-width:1.85; stroke-linecap:round; stroke-linejoin:round }
.overview,.logout,.edit,.phone,.verified { display:flex; align-items:center; gap:12px; font-weight:700 }
.overview,.logout { padding:14px 18px; border-radius:15px }
.overview { margin-top:6px }
.welcome + .overview { margin-top:22px }
.overview[aria-current=page],.overview:hover { background:var(--chip) }
.logout,.edit,[role=status] { color:var(--accent) }
.end { margin-inline-start:auto }
.edit { gap:7px; font-size:16px }
h2 { font-size:clamp(24px,3vw,30px) }
.phone { margin:22px 0 26px; padding:20px 0; border-block:1px solid var(--line); font-size:15px; line-height:1.5 }
.phone > svg { background:var(--chip); padding:11px; width:44px; border-radius:50% }
.phone div,dt { color:var(--muted); font-weight:400 }
bdi { display:block; font-weight:bold; font-size:21px; color:var(--ink) }
.verified { font-size:14px; gap:6px; border-radius:25px; padding:5px 12px; background:light-dark(#e3ead7,#30422d); color:light-dark(#40633b,#c5e1b4) }
.verified svg { width:16px }
.names { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:22px; margin:0 }
dd { font-size:23px; margin:0; font-weight:bold; overflow-wrap:anywhere }
label { min-width:0; font-weight:bold }
input { font-weight:400; font-size:18px; padding:10px 16px; color:var(--ink) }
input:not([aria-invalid=true]) { border-color:var(--line) }
.actions { flex-wrap:wrap }
.outline { border:1px solid var(--line) }
[role=status]:not(:empty) { margin-top:20px }
@media(max-width:980px) {
  .profile { grid-template-columns:minmax(0,1fr); gap:26px }
  .details { grid-area:auto }
  aside { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px }
  .welcome { grid-column:1/-1 }
  .overview,.welcome + .overview { justify-content:center; padding:12px 4px; margin:0; gap:6px; font-size:15px }
  .overview .end { display:none }
  .welcome { height:150px; padding:23px 20px }
  .welcome picture { top:-36px; width:220px; left:-75px }
  .welcome b { font-size:30px }
  .logout { padding-inline:0; justify-self:start }
}
@media(max-width:620px) {
  form .names { grid-template-columns:1fr; gap:12px }
  .phone { margin-top:14px }
}
@media(max-width:370px) {
  .phone { gap:6px }
  .phone > svg { display:none }
  .welcome picture { left:-108px }
}
</style>
