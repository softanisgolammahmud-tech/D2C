import axios from 'axios'

const TOKEN_KEY = 'd2c_merchant_token'
const MERCHANT_KEY = 'd2c_merchant_id'

export const api = axios.create({
  baseURL: '/api/v1',
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem(TOKEN_KEY)
  const merchantId = localStorage.getItem(MERCHANT_KEY)

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  if (merchantId) {
    config.headers['X-Merchant-Id'] = merchantId
  }

  return config
})

export function setAuthToken(token: string): void {
  localStorage.setItem(TOKEN_KEY, token)
}

export function setMerchantId(id: number): void {
  localStorage.setItem(MERCHANT_KEY, String(id))
}

export function clearAuth(): void {
  localStorage.removeItem(TOKEN_KEY)
  localStorage.removeItem(MERCHANT_KEY)
}

export function getAuthToken(): string | null {
  return localStorage.getItem(TOKEN_KEY)
}

export function formatPrice(minor: number): string {
  return `৳${(minor / 100).toLocaleString('en-BD', { minimumFractionDigits: 0 })}`
}

export function toMinor(major: string): number {
  const parsed = parseFloat(major)
  return Number.isNaN(parsed) ? 0 : Math.round(parsed * 100)
}
