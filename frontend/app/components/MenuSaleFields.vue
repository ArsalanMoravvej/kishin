<script setup lang="ts">
import type { MenuSaleType } from '~/types/menuPricing'

const kind = defineModel<MenuSaleType | ''>('kind', { required: true })
const amount = defineModel<string>('amount', { required: true })
defineProps<{ idPrefix: string, typeError?: string, amountError?: string }>()

const choices = [
  { value: '', label: 'بدون تخفیف' },
  { value: 'fixed_price', label: 'قیمت فروش' },
  { value: 'percentage', label: 'درصد تخفیف' },
] as const
</script>

<template>
  <div class="sale-fields">
    <fieldset class="sale-choice">
      <legend>نوع تخفیف</legend>
      <div class="segments" :aria-invalid="!!typeError">
        <label v-for="choice in choices" :key="choice.value">
          <input v-model="kind" type="radio" :name="idPrefix + '-type'" :value="choice.value"
            :aria-describedby="typeError ? idPrefix + '-type-error' : undefined"
            @change="amount = ''">
          <span>{{ choice.label }}</span>
        </label>
      </div>
      <span v-if="typeError" :id="idPrefix + '-type-error'" class="auth-field-error">{{ typeError }}</span>
    </fieldset>
    <label v-if="kind" class="sale-amount">
      {{ kind === 'fixed_price' ? 'قیمت فروش به تومان' : 'درصد تخفیف' }}
      <input :id="idPrefix + '-amount'" v-model.trim="amount" dir="ltr" inputmode="numeric"
        :maxlength="kind === 'percentage' ? 3 : 10" :aria-invalid="!!amountError"
        :aria-describedby="amountError ? idPrefix + '-amount-error' : undefined">
      <span v-if="amountError" :id="idPrefix + '-amount-error'" class="auth-field-error">{{ amountError }}</span>
    </label>
  </div>
</template>

<style scoped>
.sale-fields { display:grid; gap:12px }
.sale-choice { min-width:0; border:0; margin:0; padding:0 }
legend { padding:0; margin-bottom:4px }
.segments { display:inline-grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:3px; max-width:100%; padding:4px; border:1px solid var(--line); border-radius:16px; background:var(--chip) }
.segments label { position:relative; min-width:0; cursor:pointer }
.segments input { position:absolute; inset:0; width:100%; height:100%; margin:0; opacity:0; cursor:inherit }
.segments span { display:grid; place-items:center; min-height:40px; padding:5px clamp(4px,2vw,16px); border:1px solid transparent; border-radius:11px; color:var(--muted); font-size:clamp(12px,3.8vw,15px); line-height:1.35; text-align:center }
.segments input:checked + span { background:var(--bg); border-color:var(--line); color:var(--accent); font-weight:700 }
.segments input:focus-visible + span { outline:2px solid var(--accent); outline-offset:-2px }
.segments input:disabled + span { opacity:.65 }
.sale-amount { display:block; width:min(100%,240px) }
.sale-amount input { display:block; min-height:46px; width:100%; margin:4px 0 0; border:1px solid var(--line); border-radius:12px; padding:8px 11px; background:var(--bg); color:var(--ink); font:inherit }
[aria-invalid=true] { border-color:var(--accent) }
</style>
