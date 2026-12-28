export interface Coordinates {
  latitude: number
  longitude: number
}

export interface SelectedLocation extends Coordinates {
  address: string | null
}

export interface CustomerAddress extends Coordinates {
  id: number
  title: string
  address: string
  plaque: string | null
  unit: string | null
  recipient_name: string | null
  recipient_phone: string | null
  delivery_notes: string | null
  is_default: boolean
}
