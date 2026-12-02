import api from './api'
import type { Reservation } from '../types'

export interface CreateReservationData {
  service_id: number
  client_name: string
  client_email: string
  client_phone?: string
  reservation_datetime: string
  notes?: string
}

export const createReservation = async (
  data: CreateReservationData,
): Promise<Reservation> => {
  const response = await api.post<Reservation>('/reservations', data)
  return response.data
}