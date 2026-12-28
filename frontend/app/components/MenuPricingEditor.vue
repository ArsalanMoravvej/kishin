<script setup lang="ts">
import type { MenuExtra, MenuPricing, MenuSale, MenuSaleType } from '~/types/menuPricing'

const props = defineProps<{ slug: string, name: string, priceToman: number, pricing: MenuPricing }>()
const emit = defineEmits<{ close: [], saved: [MenuPricing] }>()
const { refreshAccount } = useKishinAccount()

type Group = 'variants' | 'extras'
interface OptionDraft {
  key: number
  id?: number
  name: string
  price: string
  available: boolean
  kind: MenuSaleType | ''
  amount: string
}

const dialog = ref<HTMLDialogElement>()
const summary = ref<HTMLElement>()
const saving = ref(false)
const failure = ref('')
const notice = ref('')
const errors = ref<Record<string, string[]>>({})
const removed = ref(0)
let nextKey = 0

const groups: { key: Group, title: string, addLabel: string }[] = [
  { key: 'variants', title: 'انواع غذا', addLabel: 'افزودن نوع' },
  { key: 'extras', title: 'افزودنی‌ها', addLabel: 'افزودن گزینه' },
]
const kind = ref<MenuSaleType | ''>('')
const amount = ref('')
const options = reactive<Record<Group, OptionDraft[]>>({ variants: [], extras: [] })
const money = (value: number) => value.toLocaleString('fa-IR')

function toDraft(item: MenuExtra & Partial<MenuSale>): OptionDraft {
  return {
    key: nextKey++, id: item.id, name: item.name, price: String(item.price_toman),
    available: item.is_available, kind: item.sale_type ?? '', amount: String(item.sale_amount ?? ''),
  }
}

function load(pricing: MenuPricing) {
  kind.value = pricing.sale_type ?? ''
  amount.value = String(pricing.sale_amount ?? '')
  options.variants = pricing.variants.map(toDraft)
  options.extras = pricing.extras.map(toDraft)
  removed.value = 0
}

function clearFeedback() {
  errors.value = {}
  failure.value = ''
  notice.value = ''
}

function add(group: Group) {
  clearFeedback()
  const key = nextKey++
  options[group].push({ key, name: '', price: '', available: true, kind: '', amount: '' })
  nextTick(() => document.getElementById('pricing-name-' + key)?.focus())
}

function remove(group: Group, index: number) {
  clearFeedback()
  const [option] = options[group].splice(index, 1)
  if (option?.id !== undefined) removed.value++
}

function sale(saleKind: MenuSaleType | '', saleAmount: string) {
  return { sale_type: saleKind || null, sale_amount: saleKind ? saleAmount : null }
}

function payload(group: Group) {
  return options[group].map(option => ({
    id: option.id,
    name: option.name.trim(),
    price_toman: option.price.trim(),
    is_available: option.available,
    ...(group === 'variants' ? sale(option.kind, option.amount.trim()) : {}),
  }))
}

function fieldError(group: Group, index: number, field: string) {
  return errors.value[group + '.' + index + '.' + field]?.[0]
}

async function save() {
  if (saving.value) return
  clearFeedback()
  saving.value = true

  try {
    const csrf = document.cookie.split('; ').find(cookie => cookie.startsWith('XSRF-TOKEN='))?.slice(11)
    if (!csrf) {
      await refreshAccount()
      failure.value = 'دوباره روی ذخیره قیمت‌گذاری بزنید.'
      return
    }

    const { data } = await $fetch<{ data: MenuPricing }>(
      '/api/v1/admin/menu/products/' + encodeURIComponent(props.slug) + '/pricing',
      {
        method: 'PUT',
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(csrf) },
        retry: 0,
        body: { ...sale(kind.value, amount.value.trim()), variants: payload('variants'), extras: payload('extras') },
      },
    )
    load(data)
    emit('saved', data)
    notice.value = 'قیمت‌گذاری ذخیره شد.'
  } catch (error) {
    const response = error as { status?: number, data?: { message?: string, errors?: Record<string, string[]> } }
    if ([401, 403, 419].includes(response.status ?? 0)) await refreshAccount()
    errors.value = response.data?.errors ?? {}
    failure.value = Object.keys(errors.value).length
      ? 'موارد مشخص‌شده را بررسی کنید.'
      : (response.status === 419 ? 'نشست به‌روزرسانی شد. دوباره ذخیره کنید.' : response.data?.message || 'ذخیره قیمت‌گذاری ممکن نشد.')
    nextTick(() => summary.value?.focus())
  } finally {
    saving.value = false
  }
}

load(props.pricing)
onMounted(() => dialog.value?.showModal())
</script>

<template>
  <dialog ref="dialog" class="pricing-dialog" aria-labelledby="pricing-title"
    @close="emit('close')" @cancel="saving && $event.preventDefault()">
    <form novalidate @submit.prevent="save" @input="notice = ''">
      <div class="top">
        <div>
          <h2 id="pricing-title">قیمت‌گذاری</h2>
          <p>{{ name }} · قیمت پایه {{ money(priceToman) }} تومان</p>
        </div>
        <button type="button" class="dialog-close" aria-label="بستن قیمت‌گذاری"
          :disabled="saving" @click="dialog?.close()">×</button>
      </div>
      <fieldset :disabled="saving" class="content">
        <section>
          <h3>تخفیف قیمت پایه</h3>
          <p>برای سفارش‌هایی که نوع جداگانه ندارند.</p>
          <MenuSaleFields v-model:kind="kind" v-model:amount="amount" id-prefix="base-sale"
            :type-error="errors.sale_type?.[0]" :amount-error="errors.sale_amount?.[0]" />
        </section>

        <section v-for="group in groups" :key="group.key">
          <div class="group-heading">
            <h3>{{ group.title }}</h3>
            <button type="button" class="add-option" :disabled="options[group.key].length >= 50" @click="add(group.key)">
              + {{ group.addLabel }}
            </button>
          </div>
          <p v-if="group.key === 'variants'">هر نوع، قیمت و موجودی خودش را دارد.</p>
          <p v-else>قیمت هر افزودنی برای همهٔ انواع یکسان است.</p>
          <p v-if="!options[group.key].length">هنوز گزینه‌ای اضافه نشده است.</p>
          <p v-if="errors[group.key]?.[0]" class="auth-field-error">{{ errors[group.key]?.[0] }}</p>
          <div v-for="(option, index) in options[group.key]" :key="option.key" class="option">
            <div class="option-fields">
              <label>نام
                <input :id="'pricing-name-' + option.key" v-model.trim="option.name" maxlength="255"
                  :aria-invalid="!!fieldError(group.key, index, 'name')"
                  :placeholder="group.key === 'variants' ? 'مثلاً بزرگ' : 'مثلاً پنیر اضافه'">
                <span v-if="fieldError(group.key, index, 'name')" class="auth-field-error">{{ fieldError(group.key, index, 'name') }}</span>
              </label>
              <label>قیمت به تومان
                <input v-model.trim="option.price" dir="ltr" inputmode="numeric" maxlength="10"
                  :aria-invalid="!!fieldError(group.key, index, 'price_toman')">
                <span v-if="fieldError(group.key, index, 'price_toman')" class="auth-field-error">{{ fieldError(group.key, index, 'price_toman') }}</span>
              </label>
            </div>
            <MenuSaleFields v-if="group.key === 'variants'" v-model:kind="option.kind" v-model:amount="option.amount"
              :id-prefix="'variant-sale-' + option.key" :type-error="fieldError(group.key, index, 'sale_type')"
              :amount-error="fieldError(group.key, index, 'sale_amount')" />
            <p v-if="fieldError(group.key, index, 'id')" class="auth-field-error">{{ fieldError(group.key, index, 'id') }}</p>
            <div class="option-actions">
              <label class="availability"><input v-model="option.available" type="checkbox"> موجود</label>
              <button type="button" class="remove" @click="remove(group.key, index)">حذف گزینه</button>
            </div>
          </div>
        </section>
      </fieldset>

      <div class="bottom">
        <p v-if="removed" class="muted">{{ money(removed) }} گزینهٔ ذخیره‌شده پس از تأیید حذف می‌شود.</p>
        <div v-if="failure" ref="summary" class="auth-field-error" role="alert" tabindex="-1">
          <p>{{ failure }}</p>
          <ul v-if="Object.keys(errors).length">
            <li v-for="message in [...new Set(Object.values(errors).flat())]" :key="message">{{ message }}</li>
          </ul>
        </div>
        <p v-if="notice" role="status">{{ notice }}</p>
        <div class="buttons">
          <button type="button" class="outline" :disabled="saving" @click="dialog?.close()">بستن</button>
          <button type="submit" class="primary" :disabled="saving">{{ saving ? 'در حال ذخیره…' : 'ذخیره قیمت‌گذاری' }}</button>
        </div>
      </div>
    </form>
  </dialog>
</template>

<style scoped>
.pricing-dialog { width:min(94%,650px); max-height:90dvh; border:1px solid var(--line); overflow:auto; overscroll-behavior:contain }
form { display:block }
.top,.content,.bottom { padding-inline:clamp(14px,4vw,25px) }
.top { padding-block:16px; border-bottom:1px solid var(--line) }
.top,.option-actions,.group-heading,.buttons { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px 12px }
.top p, section > p,.muted { color:var(--muted); font-size:14px }
.content { min-width:0; border:0; margin:0; padding-block:4px 16px }
section { padding-block:15px; border-bottom:1px solid var(--line) }
section:last-child { border-bottom:0 }
section > p { margin:2px 0 8px }
.option { display:grid; gap:8px; padding:12px; margin-top:10px; border:1px solid var(--line); border-radius:16px }
.option-fields { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px }
.option-fields input { min-height:46px; margin:4px 0 0; border-color:var(--line); border-radius:12px; color:var(--ink) }
.option-fields input[aria-invalid=true] { border-color:var(--accent) }
.availability { display:flex; align-items:center; gap:8px; min-height:38px }
.availability input { width:18px; height:18px; accent-color:var(--accent) }
.add-option,.remove { font-weight:700; color:var(--accent); min-height:40px }
.bottom { position:sticky; bottom:0; background:var(--bg); border-top:1px solid var(--line); padding-block:12px; z-index:1 }
.bottom ul { margin-block:0 6px }
.buttons { justify-content:flex-end; margin-top:4px }
.buttons button { min-height:44px; padding-inline:14px; font-size:15px }
@media(max-width:420px) {
  .option-fields { gap:8px }
  .option-fields input { padding-inline:8px }
}
</style>
