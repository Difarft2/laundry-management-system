import axios from 'axios'
import { emitSessionEvent } from './session-events'
import { clearToken, getToken } from './token'

/**
 * Base URL mengikuti dokumentasi API: {{base_url}}/api/v1.
 *
 * VITE_API_BASE_URL berisi base URL tanpa versi, contoh:
 * http://127.0.0.1:8000/api
 */
const rawBaseUrl = import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/api'

const normalizedBaseUrl = rawBaseUrl.replace(/\/+$/, '')
const baseURL = `${normalizedBaseUrl}/v1`

export const http = axios.create({
  baseURL,
  timeout: 20000,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

http.interceptors.request.use((config) => {
  const token = getToken()

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

http.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status
    const url = String(error.config?.url ?? '')

    const isLoginRequest = url.includes('/auth/login')
    const isLogoutRequest = url.includes('/auth/logout')

    // Token yang benar-benar digunakan oleh request yang gagal.
    const requestAuthorization = error.config?.headers?.get('Authorization')

    // Token yang sedang aktif sekarang.
    const currentToken = getToken()

    // Hanya respons dari sesi aktif yang boleh mengakhiri sesi.
    const belongsToCurrentSession =
      Boolean(currentToken) && requestAuthorization === `Bearer ${currentToken}`

    if (status === 401 && !isLoginRequest && !isLogoutRequest && belongsToCurrentSession) {
      clearToken()
      emitSessionEvent('expired')
    } else if (status === 403) {
      emitSessionEvent('access-denied')
    }

    return Promise.reject(error)
  },
)

export interface ApiFieldErrors {
  [field: string]: string[]
}

export interface ApiError {
  status?: number
  message: string
  errors?: ApiFieldErrors
  isNetworkError?: boolean
}

const genericMessage: Record<number, string> = {
  400: 'Permintaan tidak dapat diproses.',
  401: 'Sesi Anda berakhir. Silakan login kembali.',
  403: 'Anda tidak memiliki izin untuk tindakan ini.',
  404: 'Data yang diminta tidak ditemukan.',
  422: 'Data yang dikirim belum valid.',
  429: 'Terlalu banyak percobaan. Coba lagi dalam satu menit.',
  500: 'Terjadi kesalahan pada server. Coba beberapa saat lagi.',
}

export const normalizeApiError = (error: unknown): ApiError => {
  if (axios.isAxiosError(error)) {
    if (!error.response) {
      return {
        message: `Tidak dapat terhubung ke server API. Pastikan backend berjalan di ${normalizedBaseUrl}`,
        isNetworkError: true,
      }
    }

    const status = error.response.status

    const raw = error.response.data as { message?: string; errors?: ApiFieldErrors } | undefined

    // 422 dengan errors merupakan validasi per field.
    // 422 tanpa errors dapat berisi pesan aturan bisnis dari backend.
    const isValidationError = status === 422 && Boolean(raw?.errors)

    return {
      status,
      message: isValidationError
        ? genericMessage[422]
        : (raw?.message ?? genericMessage[status] ?? 'Terjadi kesalahan.'),
      errors: raw?.errors,
    }
  }

  return {
    message: 'Terjadi kesalahan tak terduga.',
  }
}
