import api from './api'
import type { Service } from '../types'

export interface ServiceData {
  salon_id: number
  name: string
  description?: string | null
  duration_minutes: number
  price: number
}

export const getServices = async (): Promise<Service[]> => {
  const response = await api.get('/services')

  return Array.isArray(response.data)
  ? response.data
  : response.data.data
}

export const createService = async (
  data: ServiceData,
): Promise<Service> => {
  const response = await api.post('/services', data)
  return response.data
}

export const updateService = async (
  id: number,
  data: Partial<ServiceData>,
): Promise<Service> => {
  const response = await api.patch(`/services/${id}`, data)
  return response.data
}

export const deleteService = async (id: number): Promise<void> => {
  await api.delete(`/services/${id}`)
}