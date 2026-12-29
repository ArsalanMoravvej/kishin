import type { CartLine } from '~/composables/useMenuCart'

interface CartIssue { code: string, message: string, extra_id?: number }
interface QuotedLine extends CartLine {
  name: string | null
  variant_name: string | null
  status: 'available' | 'unavailable' | 'removed'
  total_price_toman: number
  issues: CartIssue[]
}
export interface CartQuote {
  items: QuotedLine[]
  subtotal_before_discounts_toman: number
  sale_discount_toman: number
  promo: { code: string, status: string, discount_toman: number, message: string } | null
  total_toman: number
  maximum_quantity: number
  minimum_order_toman: number
  issues: CartIssue[]
  can_checkout: boolean
}

export const cartPromoStorageKey = 'kishin-cart-promo'
export const acceptedCartQuoteStorageKey = 'kishin-cart-quote'
