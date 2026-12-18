import api from './api'
import type { AuthResponse, AuthUser } from '../types'

export interface LoginData {
    email: string
    password: string
}

export interface RegisterData {
    name: string
    email: string
    password: string
    password_confirmation: string
}

interface RefreshResponse {
    message: string
    access_token: string
    token_type: 'bearer'
    expires_in: number
    refresh_token: string
}

const saveAuthData = (data: AuthResponse) => {
    localStorage.setItem('access_token', data.access_token)
    localStorage.setItem('refresh_token', data.refresh_token)
    localStorage.setItem('auth_user', JSON.stringify(data.user))
}

export const getStoredUser = (): AuthUser | null => {
    const storedUser = localStorage.getItem('auth_user')

    if (!storedUser) {
        return null
    }

    try {
        return JSON.parse(storedUser) as AuthUser
    } catch {
        localStorage.removeItem('auth_user')
        return null
    }
}

export const login = async (data: LoginData): Promise<AuthResponse> => {
    const response = await api.post<AuthResponse>('/login', data)
    saveAuthData(response.data)
    return response.data
}

export const register = async (
    data: RegisterData,
): Promise<AuthResponse> => {
    const response = await api.post<AuthResponse>('/register', data)
    saveAuthData(response.data)
    return response.data
}

export const logout = async (): Promise<void> => {
    const refreshToken = localStorage.getItem('refresh_token')

    try {
        await api.post('/logout', {
            refresh_token: refreshToken,
        })
    } finally {
        localStorage.removeItem('access_token')
        localStorage.removeItem('refresh_token')
        localStorage.removeItem('auth_user')
    }
}

export const refreshToken = async (): Promise<RefreshResponse> => {
    const currentRefreshToken = localStorage.getItem('refresh_token')

    if (!currentRefreshToken) {
        throw new Error('Refresh token nerastas.')
    }

    const response = await api.post<RefreshResponse>('/refresh', {
        refresh_token: currentRefreshToken,
    })

    localStorage.setItem('access_token', response.data.access_token)
    localStorage.setItem('refresh_token', response.data.refresh_token)

    return response.data
}