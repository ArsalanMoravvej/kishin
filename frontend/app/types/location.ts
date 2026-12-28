export interface Coordinates {
  latitude: number
  longitude: number
}

export interface SelectedLocation extends Coordinates {
  address: string | null
}
