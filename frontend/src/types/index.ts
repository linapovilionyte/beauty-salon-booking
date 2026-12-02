
export interface Salon {
  id: number
  name: string
  address: string
  phone: string | null
  email: string | null
  description: string | null
  created_at: string
  updated_at: string
}

export interface Service {
  id: number
  salon_id: number
  name: string
  description: string | null
  duration_minutes: number
  price: string
  created_at: string
  updated_at: string
}

export interface Reservation {
  id: number
  service_id: number
  client_name: string
  client_email: string
  client_phone: string | null
  reservation_datetime: string
  status: 'pending' | 'confirmed' | 'cancelled' | 'completed'
  notes: string | null
  created_at: string
  updated_at: string
}
