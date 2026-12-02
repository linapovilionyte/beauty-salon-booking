import api from './api'
import type { Salon } from '../types'

export const getSalons = async (): Promise<Salon[]> => {
  const response = await api.get('/salons')

  return Array.isArray(response.data)
  ? response.data
  : response.data.data
}