export interface ApiResponse<T> {
  success: boolean
  message: string
  data: T
}

export interface Meta {
  current_page: number
  last_page: number
  per_page: number
  total: number
}

export interface PlatformUser {
  id: number
  name: string
  email: string
  user_type?: string
}

export interface Plan {
  id: number
  name: string
  slug: string
  price_minor: number
  currency: string
  interval: string
  features: Record<string, unknown> | null
  is_active: boolean
  subscriptions_count?: number
}

export interface Subscription {
  id: number
  status: string
  starts_at: string | null
  ends_at: string | null
  plan?: Plan
}

export interface StoreInfo {
  id: number
  name: string
  slug: string
  status: string | null
  domains?: string[]
}

export type MerchantStatus = 'pending' | 'active' | 'suspended'

export interface Merchant {
  id: number
  name: string
  slug: string
  email: string | null
  phone: string | null
  status: MerchantStatus | null
  currency: string
  onboarded_at: string | null
  created_at: string | null
  stores_count?: number
  users_count?: number
  subscription?: Subscription
  stores?: StoreInfo[]
  users?: PlatformUser[]
}

export interface MerchantUsage {
  products: number
  orders: number
  funnel_pages: number
}

export interface PageTemplate {
  id: number
  key: string
  name: string
  category: string
  description: string | null
  schema: Record<string, unknown>
  is_active: boolean
  sort_order: number
  updated_at: string | null
}
