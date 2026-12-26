export interface MenuProduct {
  slug: string
  name: string
  description: string
  image_url: string | null
  image_urls: string[]
  price_toman: number
  is_available: boolean
}

export interface MenuResponse {
  data: { slug: string, name: string, products: MenuProduct[] }[]
}

export function useMenuCart() {
  const cart = useState<Record<string, number>>('kishin-cart', () => ({}))
  const count = computed(() => Object.values(cart.value).reduce((total, quantity) => total + quantity, 0))

  function change(slug: string, delta: number) {
    const quantity = (cart.value[slug] || 0) + delta
    if (quantity > 0) cart.value[slug] = quantity
    else delete cart.value[slug]

    try {
      localStorage.setItem('kishin-cart', JSON.stringify(cart.value))
    } catch {}
  }

  return { cart, count, change }
}
