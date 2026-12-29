export interface ProductExtra {
  id: number
  name: string
  price_toman: number
  is_available: boolean
}

export interface ProductVariant extends ProductExtra {
  sale_price_toman: number | null
}

export interface MenuProduct {
  slug: string
  name: string
  description: string
  image_url: string | null
  image_urls: string[]
  price_toman: number
  is_available: boolean
  ordering?: {
    base_sale_price_toman: number | null
    variants: ProductVariant[]
    extras: ProductExtra[]
  }
}

export interface MenuResponse {
  data: { slug: string, name: string, products: MenuProduct[] }[]
}

export interface CartSelection {
  slug: string
  variant_id: number | null
  extra_ids: number[]
}

export interface CartLine extends CartSelection {
  quantity: number
  seen_unit_toman?: number
}

const storageKey = 'kishin-cart'
const maximumLineQuantity = 100
const maximumLines = 50

export function baseSelection(slug: string): CartSelection {
  return { slug, variant_id: null, extra_ids: [] }
}

function normalize(selection: CartSelection): CartSelection {
  return { ...selection, extra_ids: [...new Set(selection.extra_ids)].sort((a, b) => a - b) }
}

export function cartLineKey(selection: CartSelection) {
  return JSON.stringify([selection.slug, selection.variant_id, selection.extra_ids])
}

function positiveInteger(value: unknown): value is number {
  return typeof value === 'number' && Number.isSafeInteger(value) && value > 0
}

function validPrice(value: unknown): value is number {
  return value === 0 || positiveInteger(value)
}

function validSlug(value: unknown): value is string {
  return typeof value === 'string' && value.length <= 255 && /^[a-z0-9-]+$/.test(value)
}

function parseCart(saved: unknown): CartLine[] {
  if (!Array.isArray(saved)) {
    if (!saved || typeof saved !== 'object') return []
    return Object.entries(saved).flatMap(([slug, quantity]) =>
      validSlug(slug) && positiveInteger(quantity) ? [{ ...baseSelection(slug), quantity }] : [],
    )
  }

  const lines = new Map<string, CartLine>()
  for (const raw of saved) {
    if (!raw || typeof raw !== 'object') continue
    const { slug, quantity, variant_id, extra_ids, seen_unit_toman } = raw as Partial<CartLine>
    if (!validSlug(slug) || !positiveInteger(quantity)
      || (variant_id !== null && !positiveInteger(variant_id))
      || !Array.isArray(extra_ids) || !extra_ids.every(positiveInteger)) continue

    const line = normalize({ slug, variant_id, extra_ids })
    const key = cartLineKey(line)
    const total = quantity + (lines.get(key)?.quantity ?? 0)
    if (Number.isSafeInteger(total)) {
      lines.set(key, { ...line, quantity: total, seen_unit_toman: validPrice(seen_unit_toman) ? seen_unit_toman : undefined })
    }
  }
  return [...lines.values()]
}

export function useMenuCart() {
  const cart = useState<CartLine[]>('kishin-cart', () => [])
  const count = computed(() => cart.value.reduce((sum, line) => sum + line.quantity, 0))

  function persist() {
    try {
      localStorage.setItem(storageKey, JSON.stringify(cart.value))
    } catch {}
  }

  function restore() {
    try {
      const saved: unknown = JSON.parse(localStorage.getItem(storageKey) || 'null')
      cart.value = parseCart(saved)
      if (saved && !Array.isArray(saved)) persist()
    } catch {}
  }

  function quantityFor(selection: CartSelection) {
    const key = cartLineKey(normalize(selection))
    return cart.value.find(line => cartLineKey(line) === key)?.quantity ?? 0
  }

  function change(selection: CartSelection, delta: number, seenPrice?: number): boolean {
    const normalized = normalize(selection)
    const key = cartLineKey(normalized)
    const index = cart.value.findIndex(line => cartLineKey(line) === key)
    const quantity = (cart.value[index]?.quantity ?? 0) + delta
    if (delta > 0 && (quantity > maximumLineQuantity || (index === -1 && cart.value.length >= maximumLines))) return false

    if (quantity <= 0) {
      if (index >= 0) cart.value.splice(index, 1)
    } else if (index >= 0) {
      cart.value[index] = { ...normalized, quantity, seen_unit_toman: cart.value[index]?.seen_unit_toman ?? seenPrice }
    } else {
      cart.value.push({ ...normalized, quantity, seen_unit_toman: seenPrice })
    }

    persist()
    return true
  }

  function replace(original: CartSelection, next: CartSelection, quantity: number, seenPrice: number): boolean {
    const before = cartLineKey(normalize(original))
    const selection = normalize(next)
    const after = cartLineKey(selection)
    const index = cart.value.findIndex(line => cartLineKey(line) === before)
    if (index < 0) return false
    const duplicate = before === after ? undefined : cart.value.find(line => cartLineKey(line) === after)
    const total = quantity + (duplicate?.quantity ?? 0)
    if (total > maximumLineQuantity) return false

    const updated = { ...selection, quantity: total, seen_unit_toman: duplicate?.seen_unit_toman ?? seenPrice }
    cart.value = cart.value.filter(line => cartLineKey(line) !== after || before === after)
      .map(line => cartLineKey(line) === before ? updated : line)
    persist()
    return true
  }

  function rememberPrices(prices: ReadonlyMap<string, number>) {
    for (const line of cart.value) {
      const price = prices.get(cartLineKey(line))
      if (price !== undefined) line.seen_unit_toman = price
    }
    persist()
  }

  return { cart, count, restore, quantityFor, change, replace, rememberPrices }
}
