import api from './api'
import type { Salon } from '../types'

export interface SalonData {
  name: string
  address: string
  phone?: string | null
  email?: string | null
  description?: string | null
}

export const getSalons = async (): Promise<Salon[]> => {
  const response = await api.get('/salons')

  return Array.isArray(response.data)
  ? response.data
  : response.data.data
}

export const createSalon = async (
  data: SalonData,
): Promise<Salon> => {
  const response = await api.post('/salons', data)
  return response.data
}

export const updateSalon = async (
  id: number,
  data: Partial<SalonData>,
): Promise<Salon> => {
  const response = await api.patch(`/salons/${id}`, data)
  return response.data
}

export const deleteSalon = async (id: number): Promise<void> => {
  await api.delete(`/salons/${id}`)
}