import type { ApiResponse } from './catalog'

export type CouponType = 'percent' | 'fixed'

export interface Coupon {
  id: number
  code: string
  type: CouponType
  value: number
  min_order_minor: number
  max_uses: number | null
  used_count: number
  starts_at: string | null
  ends_at: string | null
  is_active: boolean
}

export interface PaginatedCoupons {
  coupons: Coupon[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface ShippingZone {
  id: number
  name: string
  districts: string[]
  fee_minor: number
  is_default: boolean
  is_active: boolean
}

export interface ShippingZonesData {
  zones: ShippingZone[]
}

export interface PixelIntegration {
  id?: number
  pixel_id: string | null
  has_access_token: boolean
  is_enabled: boolean
}

export interface DashboardStats {
  orders_today: { count: number; revenue_minor: number }
  orders_7d: { count: number; revenue_minor: number }
  orders_30d: { count: number; revenue_minor: number }
  pending_orders: number
  top_products: Array<{ product_id: number; title: string; order_count: number }>
  recent_orders: Array<{
    id: number
    status: string
    total_minor: number
    customer_name: string | null
    created_at: string | null
  }>
}

export interface AnalyticsSummary {
  period_days: number
  page_views: number
  unique_sessions: number
  orders_count: number
  conversion_rate: number
  revenue_minor: number
  top_landing_pages: Array<{ page_slug: string; order_count: number }>
}

export interface TeamMember {
  id: number
  name: string
  email: string
  role: string
  is_owner: boolean
}

export interface TeamInvite {
  id: number
  email: string
  role: string
  expires_at: string
}

export interface TeamData {
  members: TeamMember[]
  invites: TeamInvite[]
}

export type { ApiResponse }
