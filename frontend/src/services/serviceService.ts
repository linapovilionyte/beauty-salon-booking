import api from './api'
import type { Service } from '../types'

export const getServices = async (): Promise<Service[]> => {
  const response = await api.get('/services')

  return Array.isArray(response.data)
  ? response.data
  : response.data.data
}