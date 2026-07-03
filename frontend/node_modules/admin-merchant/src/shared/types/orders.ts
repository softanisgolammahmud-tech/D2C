import type { ApiResponse } from './catalog'

export type OrderStatus =
  | 'pending'
  | 'pending_call'
  | 'confirmed'
  | 'processing'
  | 'shipped'
  | 'delivered'
  | 'cancelled'
  | 'returned'

export type PaymentStatus = 'unpaid' | 'paid' | 'failed' | 'refunded'
export type PaymentMethod = 'cod' | 'sslcommerz' | 'bkash_manual' | 'nagad_manual'

export interface OrderCustomer {
  id: number
  name: string
  phone: string
  email: string | null
  address_line: string | null
  area: string | null
  city: string | null
  country: string
}

export interface OrderItem {
  id: number
  product_id: number
  product_variant_id: number | null
  title: string
  variant_title: string | null
  quantity: number
  unit_price_minor: number
  line_total_minor: number
}

export interface Order {
  id: number
  merchant_id: number
  store_id: number
  status: OrderStatus
  payment_status: PaymentStatus
  payment_method: PaymentMethod
  source: string
  subtotal_minor: number
  shipping_minor: number
  discount_minor: number
  total_minor: number
  currency: string
  customer: OrderCustomer
  items?: OrderItem[]
  created_at?: string
}

export interface PaginatedOrders {
  orders: Order[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface Customer {
  id: number
  name: string
  phone: string
  email: string | null
  address_line: string | null
  area: string | null
  city: string | null
  country: string
  orders_count?: number
  created_at?: string
}

export interface PaginatedCustomers {
  customers: Customer[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export type { ApiResponse }

/** Mirrors backend UpdateOrderStatusAction allowed transitions */
export const ORDER_STATUS_TRANSITIONS: Record<OrderStatus, OrderStatus[]> = {
  pending: ['pending_call', 'confirmed', 'cancelled'],
  pending_call: ['confirmed', 'cancelled'],
  confirmed: ['processing', 'cancelled'],
  processing: ['shipped'],
  shipped: ['delivered'],
  delivered: ['returned'],
  cancelled: [],
  returned: [],
}

export const ORDER_STATUS_LABELS: Record<OrderStatus, string> = {
  pending: 'Pending',
  pending_call: 'Pending call',
  confirmed: 'Confirmed',
  processing: 'Processing',
  shipped: 'Shipped',
  delivered: 'Delivered',
  cancelled: 'Cancelled',
  returned: 'Returned',
}
