import axios from 'axios'

// Store identity is resolved server-side from the request Host header
// (see backend ResolveStoreFromDomain middleware). In dev the Vite proxy
// rewrites the Host header to VITE_STORE_DOMAIN; in production the app is
// served on the store's own domain so the header is correct by default.
export const api = axios.create({
  baseURL: '/api/v1',
  headers: { Accept: 'application/json' },
})

export interface ApiResponse<T> {
  success: boolean
  message: string
  data: T
}

export function formatPrice(minor: number): string {
  return `৳${(minor / 100).toLocaleString('en-BD', { minimumFractionDigits: 0 })}`
}
