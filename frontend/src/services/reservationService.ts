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

export interface UpdateReservationData {
  service_id?: number
  client_name?: string
  client_email?: string
  client_phone?: string | null
  reservation_datetime?: string
  status?: Reservation['status']
  notes?: string | null
}

interface PaginatedReservations {
  data: Reservation[]
  links: {
    self: string
    first: string
    last: string
    prev: string | null
    next: string | null
  }
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

// Gauti rezervacijų sąrašą
export const getReservations = async (): Promise<Reservation[]> => {
  const response = await api.get<PaginatedReservations>('/reservations')
  return response.data.data
}

// Gauti vieną rezervaciją
export const getReservation = async (
  id: number,
): Promise<Reservation> => {
  const response = await api.get<Reservation>(`/reservations/${id}`)
  return response.data
}

// Sukurti rezervaciją
export const createReservation = async (
  data: CreateReservationData,
): Promise<Reservation> => {
  const response = await api.post<Reservation>('/reservations', data)
  return response.data
}

// Redaguoti rezervaciją
export const updateReservation = async (
  id: number,
  data: UpdateReservationData,
): Promise<Reservation> => {
  const response = await api.patch<Reservation>(
    `/reservations/${id}`,
    data,
  )
  return response.data
}

// Ištrinti rezervaciją
export const deleteReservation = async (
  id: number,
): Promise<void> => {
  await api.delete(`/reservations/${id}`)
}