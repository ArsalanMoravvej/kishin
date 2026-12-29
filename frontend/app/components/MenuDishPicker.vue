<script setup lang="ts">
import type { CartLine, CartSelection, MenuProduct } from '~/composables/useMenuCart'

const props = defineProps<{ product: MenuProduct, category: string, initial?: CartLine }>()
const emit = defineEmits<{ close: [], added: [MenuProduct] }>()
const { change, replace } = useMenuCart()
const dialog = ref<HTMLDialogElement>()
const variants = computed(() => props.product.ordering?.variants ?? [])
const extras = computed(() => props.product.ordering?.extras ?? [])
const variantId = ref(props.initial?.variant_id ?? variants.value.find(variant => variant.is_available)?.id ?? null)
const extraIds = ref<number[]>(extras.value.filter(extra =>
  extra.is_available && props.initial?.extra_ids.includes(extra.id),
).map(extra => extra.id))
const failure = ref('')
const quantity = ref(props.initial?.quantity ?? 1)
const variant = computed(() => variants.value.find(item => item.id === variantId.value && item.is_available))
const canAdd = computed(() => props.product.is_available && (!variants.value.length || !!variant.value))
const unitPrice = computed(() => (
  variant.value ? variant.value.sale_price_toman ?? variant.value.price_toman
    : props.product.ordering?.base_sale_price_toman ?? props.product.price_toman
) + extras.value.filter(item => item.is_available && extraIds.value.includes(item.id))
  .reduce((sum, item) => sum + item.price_toman, 0))
const fa = (value: number) => value.toLocaleString('fa-IR')

function add() {
  if (!canAdd.value) return
  const selection: CartSelection = {
    slug: props.product.slug,
    variant_id: variant.value?.id ?? null,
    extra_ids: extras.value.filter(item => item.is_available && extraIds.value.includes(item.id)).map(item => item.id),
  }

  const saved = props.initial
    ? replace(props.initial, selection, quantity.value, unitPrice.value)
    : change(selection, quantity.value, unitPrice.value)
  if (!saved) {
    failure.value = 'ظرفیت این ردیف یا سبد خرید تکمیل شده است.'
    return
  }

  emit('added', props.product)
  dialog.value?.close()
}

onMounted(() => dialog.value?.showModal())
</script>

<template>
  <dialog ref="dialog" class="dish-picker" aria-labelledby="picker-title" @close="emit('close')">
    <form @submit.prevent="add" @change="failure = ''">
      <div class="picker-grid">
        <MenuProductGallery class="picker-art" :item="product" :category="category" />
        <section class="picker-options">
          <div class="picker-heading">
            <h2 id="picker-title">{{ product.name }}</h2>
            <button type="button" class="dialog-close" aria-label="بستن انتخاب غذا" @click="dialog?.close()">×</button>
          </div>
          <p class="muted">{{ product.description }}</p>

          <fieldset v-if="variants.length" class="choice-group">
            <legend>اندازه یا نوع غذا</legend>
            <div class="sizes">
              <label v-for="item in variants" :key="item.id" class="option">
                <span><input v-model="variantId" name="dish-variant" type="radio" :value="item.id" :disabled="!item.is_available"> {{ item.name }}</span>
                <small v-if="!item.is_available">ناموجود</small>
                <small v-else>
                  <del v-if="item.sale_price_toman !== null">{{ fa(item.price_toman) }}</del>
                  {{ fa(item.sale_price_toman ?? item.price_toman) }} تومان
                </small>
              </label>
            </div>
          </fieldset>

          <fieldset v-if="extras.length" class="choice-group">
            <legend>افزودنی‌ها <small>اختیاری</small></legend>
            <div class="extras">
              <label v-for="item in extras" :key="item.id" class="option">
                <span><input v-model="extraIds" type="checkbox" :value="item.id" :disabled="!item.is_available"> {{ item.name }}</span>
                <small>{{ item.is_available ? '+ ' + fa(item.price_toman) + ' تومان' : 'ناموجود' }}</small>
              </label>
            </div>
          </fieldset>
        </section>
      </div>
      <div class="picker-footer">
        <p v-if="failure" role="alert" class="auth-field-error">{{ failure }}</p>
        <div class="picker-actions">
          <div class="quantity" aria-label="تعداد">
            <button type="button" aria-label="افزایش تعداد" :disabled="quantity >= 100" @click="quantity++">+</button>
            <b aria-live="polite">{{ fa(quantity) }}</b>
            <button type="button" aria-label="کاهش تعداد" :disabled="quantity <= 1" @click="quantity--">−</button>
          </div>
          <strong v-if="canAdd" class="picker-price" aria-live="polite">{{ fa(unitPrice * quantity) }} <small>تومان</small></strong>
          <button type="submit" class="primary" :disabled="!canAdd">{{ initial ? 'ذخیرهٔ تغییرات' : 'افزودن به سبد' }}</button>
        </div>
      </div>
    </form>
  </dialog>
</template>

<style scoped>
.dish-picker { width:min(94%,900px); max-height:90dvh; border:1px solid var(--line); overflow:auto; overscroll-behavior:contain }
.dish-picker form { display:block }
.picker-grid { display:grid; grid-template-columns:minmax(0,1.1fr) minmax(0,1fr); align-items:start; gap:22px; padding:22px }
.picker-art { grid-column:2; grid-row:1 }
.picker-options { grid-column:1; grid-row:1; min-width:0 }
.picker-heading,.picker-actions { display:flex; align-items:center; justify-content:space-between; gap:12px }
.picker-heading h2 { font-size:clamp(23px,3vw,34px); line-height:1.35 }
.picker-heading .dialog-close { flex:none }
.muted,small,del { color:var(--muted) }
dl,p { margin:0 }
.choice-group { border:0; border-top:1px solid var(--line); margin:16px 0 0; padding:8px 0 0; min-width:0 }
legend { font-weight:700; padding-inline-end:9px }
legend small { font-weight:400; margin-inline-start:5px }
.sizes,.extras { display:grid; gap:7px }
.sizes { grid-template-columns:repeat(2,minmax(0,1fr)) }
.option { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:4px 8px; border:1px solid var(--line); border-radius:14px; padding:8px 11px; cursor:pointer }
.option:has(input:checked) { border-color:var(--accent); background:var(--peach) }
.option:has(input:disabled) { opacity:.62; cursor:default }
.option input { width:16px; height:16px; margin:0 0 0 4px; accent-color:var(--accent); vertical-align:middle }
.option small { font-size:13px }
.sizes .option small { width:100% }
del { margin-inline-end:4px }
.picker-footer { position:sticky; bottom:0; z-index:1; padding:12px 22px; border-top:1px solid var(--line); background:var(--bg) }
.picker-price { font-size:22px; margin-inline-start:auto; white-space:nowrap }
.picker-price small { font-size:13px; font-weight:400 }
.quantity { display:flex; align-items:center; gap:5px; border:1px solid var(--line); border-radius:30px }
.quantity button { width:34px; min-height:38px; font-size:20px }
.picker-footer .primary { min-height:44px; padding-inline:16px }
@media(max-width:640px) {
  .picker-grid { grid-template-columns:1fr; gap:12px; padding:14px }
  .picker-art,.picker-options { grid-area:auto }
  .picker-footer { padding-inline:12px }
  .picker-actions { flex-wrap:wrap; gap:6px 10px }
  .picker-footer .primary { font-size:15px; flex:1 }
  .picker-price { font-size:18px }
}
</style>
