<script setup lang="ts">
useHead({ title: 'کدهای تخفیف | کیشین', meta: [{ name: 'robots', content: 'noindex' }] })

type DiscountType = 'percentage' | 'fixed_amount'
interface PromoCode {
  id: number
  code: string
  discount_type: DiscountType
  amount: number
  applies_to_all: boolean
  is_active: boolean
  starts_at: string | null
  ends_at: string | null
  redemption_limit: number | null
  customer_limit: number | null
  category_ids: number[]
  product_ids: number[]
  variant_ids: number[]
}
interface CatalogCategory {
  id: number
  name: string
  products: { id: number, name: string, pricing?: { variants: { id: number, name: string }[] } }[]
}

const { accountStatus, canManageMenu, refreshAccount } = useKishinAccount()
const openAccount = inject<() => void>('open-account')
const endpoint = '/api/v1/admin/promo-codes'
const codes = ref<PromoCode[]>([])
const catalog = ref<CatalogCategory[]>([])
const loading = ref(false)
const loadError = ref('')
const draft = ref<ReturnType<typeof toDraft>>()
const formHeading = ref<HTMLHeadingElement>()
const errorSummary = ref<HTMLElement>()
const saving = ref(false)
const errors = ref<Record<string, string[]>>({})
const failure = ref('')
const notice = ref('')
let loadVersion = 0

const money = (value: number) => value.toLocaleString('fa-IR')

function statusLabel(item: PromoCode) {
  if (!item.is_active) return 'غیرفعال'
  if (item.ends_at && Date.parse(item.ends_at) <= Date.now()) return 'پایان‌یافته'
  if (item.starts_at && Date.parse(item.starts_at) > Date.now()) return 'زمان‌بندی‌شده'
  return 'فعال'
}

function toLocal(value?: string | null) {
  if (!value) return ''
  const date = new Date(value)
  const local = new Date(date.getTime() - date.getTimezoneOffset() * 60000)
  return local.toISOString().slice(0, 19)
}

function toUtc(value: string) {
  return value ? new Date(value).toISOString().slice(0, 19) + '+00:00' : null
}

function toDraft(code?: PromoCode) {
  return {
    id: code?.id,
    code: code?.code ?? '',
    discount_type: code?.discount_type ?? 'percentage' as DiscountType,
    amount: String(code?.amount ?? ''),
    applies_to_all: code?.applies_to_all ?? true,
    is_active: code?.is_active ?? true,
    starts_at: toLocal(code?.starts_at),
    ends_at: toLocal(code?.ends_at),
    redemption_limit: String(code?.redemption_limit ?? ''),
    customer_limit: String(code?.customer_limit ?? ''),
    category_ids: [...(code?.category_ids ?? [])],
    product_ids: [...(code?.product_ids ?? [])],
    variant_ids: [...(code?.variant_ids ?? [])],
  }
}

async function load() {
  const request = ++loadVersion
  loading.value = true
  loadError.value = ''
  try {
    const [promo, menu] = await Promise.all([
      $fetch<{ data: PromoCode[] }>(endpoint, { retry: 0 }),
      $fetch<{ data: CatalogCategory[] }>('/api/v1/admin/menu', { retry: 0 }),
    ])
    if (loadVersion !== request) return
    codes.value = promo.data
    catalog.value = menu.data
  } catch {
    if (loadVersion === request) loadError.value = 'دریافت کدها و منو ممکن نشد.'
  } finally {
    if (loadVersion === request) loading.value = false
  }
}

watch(canManageMenu, allowed => {
  if (allowed) void load()
  else {
    loadVersion++
    loading.value = false
    codes.value = []
    catalog.value = []
    draft.value = undefined
    notice.value = ''
  }
}, { immediate: true })

function edit(code?: PromoCode) {
  draft.value = toDraft(code)
  errors.value = {}
  failure.value = ''
  notice.value = ''
  nextTick(() => formHeading.value?.focus())
}

async function save() {
  if (!draft.value || saving.value || !canManageMenu.value) return
  const { id, ...fields } = draft.value
  saving.value = true
  errors.value = {}
  failure.value = ''
  try {
    const csrf = document.cookie.split('; ').find(cookie => cookie.startsWith('XSRF-TOKEN='))?.slice(11)
    if (!csrf) {
      await refreshAccount()
      failure.value = 'نشست به‌روزرسانی شد. دوباره ذخیره کنید.'
      return
    }
    const { data } = await $fetch<{ data: PromoCode }>(id === undefined ? endpoint : endpoint + '/' + id, {
      method: id === undefined ? 'POST' : 'PUT',
      headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(csrf) },
      body: {
        ...fields,
        starts_at: toUtc(fields.starts_at), ends_at: toUtc(fields.ends_at),
        redemption_limit: fields.redemption_limit || null, customer_limit: fields.customer_limit || null,
        category_ids: fields.applies_to_all ? [] : fields.category_ids,
        product_ids: fields.applies_to_all ? [] : fields.product_ids,
        variant_ids: fields.applies_to_all ? [] : fields.variant_ids,
      },
      retry: 0,
    })
    if (!canManageMenu.value) return
    codes.value = id === undefined ? [data, ...codes.value] : codes.value.map(item => item.id === id ? data : item)
    draft.value = undefined
    notice.value = 'کد ' + data.code + ' ذخیره شد.'
  } catch (error) {
    const response = error as { status?: number, data?: { errors?: Record<string, string[]>, message?: string } }
    errors.value = response.data?.errors ?? {}
    failure.value = Object.keys(errors.value).length ? 'موارد مشخص‌شده را بررسی کنید.'
      : (response.status === 419 ? 'نشست به‌روزرسانی شد. دوباره ذخیره کنید.' : response.data?.message || 'ذخیرهٔ کد ممکن نشد.')
    if ([401,403,419].includes(response.status ?? 0)) await refreshAccount()
    nextTick(() => errorSummary.value?.focus())
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <section class="promotions" aria-labelledby="promotions-title">
    <div class="page-heading">
      <div>
        <NuxtLink class="back" to="/admin/menu">→ مدیریت منو</NuxtLink>
        <h1 id="promotions-title">کدهای تخفیف</h1>
      </div>
      <button v-if="canManageMenu && !loading && !loadError && !draft" class="primary" type="button" @click="edit()">افزودن کد</button>
    </div>

    <p v-if="accountStatus === 'pending' || loading" role="status">در حال بارگذاری…</p>
    <div v-else-if="accountStatus === 'error'" role="alert">
      <p>ارتباط با کیشین برقرار نشد.</p>
      <button class="outline" type="button" @click="refreshAccount">تلاش دوباره</button>
    </div>
    <div v-else-if="accountStatus === 'guest'">
      <p>برای مدیریت کدهای تخفیف وارد حساب شوید.</p>
      <button class="primary" type="button" @click="openAccount?.()">ورود یا ثبت‌نام</button>
    </div>
    <p v-else-if="!canManageMenu">دسترسی مدیریت منو لازم است.</p>
    <div v-else-if="loadError" role="alert">
      <p>{{ loadError }}</p>
      <button class="outline" type="button" @click="load">تلاش دوباره</button>
    </div>
    <template v-else>
      <p v-if="notice" role="status" class="notice">{{ notice }}</p>
      <form v-if="draft" class="editor" novalidate @submit.prevent="save">
        <h2 ref="formHeading" tabindex="-1">{{ draft.id ? 'ویرایش کد تخفیف' : 'کد تخفیف جدید' }}</h2>
        <fieldset :disabled="saving" class="fields">
          <div class="pair">
            <label>کد تخفیف
              <input v-model.trim="draft.code" dir="ltr" maxlength="40" autocapitalize="characters" placeholder="KISHIN15" :aria-invalid="!!errors.code">
            </label>
            <label>{{ draft.discount_type === 'percentage' ? 'درصد تخفیف' : 'مبلغ تخفیف به تومان' }}
              <input v-model.trim="draft.amount" dir="ltr" inputmode="numeric" maxlength="10" :aria-invalid="!!errors.amount">
            </label>
          </div>
          <fieldset class="choices">
            <legend>نوع تخفیف</legend>
            <label><input v-model="draft.discount_type" type="radio" name="discount" value="percentage"> درصدی</label>
            <label><input v-model="draft.discount_type" type="radio" name="discount" value="fixed_amount"> مبلغ ثابت</label>
          </fieldset>
          <fieldset>
            <legend>محدودهٔ تخفیف</legend>
            <div class="choices">
              <label><input v-model="draft.applies_to_all" type="radio" name="scope" :value="true"> همهٔ منو</label>
              <label><input v-model="draft.applies_to_all" type="radio" name="scope" :value="false"> موارد انتخاب‌شده</label>
            </div>
            <div v-if="!draft.applies_to_all" class="targets">
              <details v-for="category in catalog" :key="category.id">
                <summary>{{ category.name }}</summary>
                <label class="choice"><input v-model="draft.category_ids" type="checkbox" :value="category.id"> کل این دسته</label>
                <div v-for="product in category.products" :key="product.id" class="target-product">
                  <label class="choice"><input v-model="draft.product_ids" type="checkbox" :value="product.id"> {{ product.name }}</label>
                  <label v-for="variant in product.pricing?.variants ?? []" :key="variant.id" class="choice variant">
                    <input v-model="draft.variant_ids" type="checkbox" :value="variant.id"> {{ product.name }} · {{ variant.name }}
                  </label>
                </div>
              </details>
            </div>
          </fieldset>
          <fieldset>
            <legend>زمان و سقف استفاده</legend>
            <p class="hint">زمان‌ها به وقت دستگاه شما هستند. فیلد خالی یعنی بدون محدودیت.</p>
            <div class="pair">
              <label>شروع <input v-model="draft.starts_at" type="datetime-local" step="1" dir="ltr" :aria-invalid="!!errors.starts_at"></label>
              <label>پایان <input v-model="draft.ends_at" type="datetime-local" step="1" dir="ltr" :aria-invalid="!!errors.ends_at"></label>
              <label>سقف کل <input v-model.trim="draft.redemption_limit" inputmode="numeric" dir="ltr" :aria-invalid="!!errors.redemption_limit"></label>
              <label>سقف هر مشتری <input v-model.trim="draft.customer_limit" inputmode="numeric" dir="ltr" :aria-invalid="!!errors.customer_limit"></label>
            </div>
          </fieldset>
          <label class="choice"><input v-model="draft.is_active" type="checkbox"> فعال</label>
        </fieldset>
        <div v-if="failure" ref="errorSummary" role="alert" tabindex="-1" class="auth-field-error">
          {{ failure }}
          <ul v-if="Object.keys(errors).length">
            <li v-for="message in [...new Set(Object.values(errors).flat())]" :key="message">{{ message }}</li>
          </ul>
        </div>
        <div class="buttons">
          <button type="submit" class="primary" :disabled="saving">{{ saving ? 'در حال ذخیره…' : 'ذخیرهٔ کد' }}</button>
          <button type="button" class="outline" :disabled="saving" @click="draft = undefined">انصراف</button>
        </div>
      </form>

      <p v-if="!codes.length && !draft" class="empty">هنوز کد تخفیفی ثبت نشده است.</p>
      <ul v-if="codes.length" class="code-list">
        <li v-for="item in codes" :key="item.id">
          <div class="code-name">
            <bdi dir="ltr">{{ item.code }}</bdi>
            <p>{{ money(item.amount) }} {{ item.discount_type === 'percentage' ? 'درصد' : 'تومان' }} · {{ item.applies_to_all ? 'همهٔ منو' : 'موارد انتخاب‌شده' }}</p>
          </div>
          <span class="enabled" :class="{ off: !item.is_active }">{{ statusLabel(item) }}</span>
          <button class="edit-button" type="button" :disabled="!!draft || saving" :aria-label="'ویرایش ' + item.code" @click="edit(item)">ویرایش</button>
        </li>
      </ul>
    </template>
  </section>
</template>

<style scoped>
.promotions { max-width:790px; margin:clamp(24px,5vw,56px) auto }
.page-heading,.buttons,.choices { display:flex; align-items:center; flex-wrap:wrap; gap:8px 14px }
.page-heading { justify-content:space-between; margin-bottom:22px }
.page-heading h1 { font-size:clamp(32px,5vw,52px); line-height:1.35; margin:6px 0 }
.back,.hint,.code-name p { color:var(--muted); font-size:14px }
.editor,.code-list,.empty { border:1px solid var(--line); border-radius:22px; padding:clamp(14px,4vw,25px) }
fieldset { margin:0; border:0; padding:0; min-width:0 }
.fields { display:grid; gap:16px }
legend { font-weight:700; margin-bottom:6px }
.pair { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px 14px }
.pair input { display:block; min-width:0; min-height:46px; color:var(--ink); border-color:var(--line); padding:8px 12px }
.pair input[aria-invalid=true] { border-color:var(--accent) }
.choice,.choices label { display:flex; align-items:center; gap:7px; min-height:36px }
.choice input,.choices input { width:17px; height:17px; margin:0; accent-color:var(--accent); flex:none }
.targets { border:1px solid var(--line); border-radius:14px; padding:6px 12px; margin-top:8px; max-height:285px; overflow:auto }
details:not(:last-child) { border-bottom:1px solid var(--line) }
summary { cursor:pointer; padding:7px 0; font-weight:700 }
.target-product { margin-inline-start:10px }
.variant { margin-inline-start:14px; color:var(--muted) }
.buttons .primary,.buttons .outline,.page-heading .primary { min-height:44px; padding-inline:18px }
.code-list { margin-top:20px; list-style:none }
.code-list li { display:flex; flex-wrap:wrap; align-items:center; gap:8px 12px; padding-block:10px }
.code-list li + li { border-top:1px solid var(--line) }
.code-name { flex:1; min-width:120px; overflow-wrap:anywhere }
.code-name bdi { font-weight:700 }
.enabled,.edit-button { padding:4px 11px; border-radius:16px; background:var(--chip); font-weight:700; font-size:14px }
.enabled.off,.notice { color:var(--accent) }
@media(max-width:470px) {
  .pair { grid-template-columns:1fr }
  .code-list,.editor { padding-inline:12px }
}
</style>
