export type MenuSaleType = 'fixed_price' | 'percentage'

export interface MenuSale {
  sale_type: MenuSaleType | null
  sale_amount: number | null
}

export interface MenuExtra {
  id: number
  name: string
  price_toman: number
  is_available: boolean
}

export interface MenuPricing extends MenuSale {
  variants: (MenuExtra & MenuSale)[]
  extras: MenuExtra[]
}
