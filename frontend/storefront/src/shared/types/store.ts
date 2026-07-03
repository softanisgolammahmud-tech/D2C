import type { PageDocument } from '@d2c/builder-schema'

export interface StoreBranding {
  primaryColor?: string
  accentColor?: string
  logoUrl?: string
}

export interface StoreInfo {
  id: number
  name: string
  slug: string
  status: string | null
  branding: StoreBranding | null
  domains?: string[]
  pixel?: { pixel_id: string } | null
}

export interface StoreBootstrap {
  store: StoreInfo
  payment_methods?: PaymentMethodCode[]
  pixel?: { pixel_id: string } | null
}

export type PaymentMethodCode = 'cod' | 'bkash_manual' | 'sslcommerz'

export interface ProductVariant {
  id: number
  title: string
  sku: string | null
  price_minor: number
  compare_at_price_minor: number | null
  stock_qty: number
  options: Record<string, string> | null
  is_default: boolean
  sort_order: number
}

export interface ProductImage {
  id: number
  path: string
  url: string
  alt_text: string | null
  sort_order: number
  is_primary: boolean
}

export interface Product {
  id: number
  title: string
  title_bn: string | null
  slug: string
  description: string | null
  description_bn: string | null
  status: string | null
  price_minor: number
  compare_at_price_minor: number | null
  sku: string | null
  variants?: ProductVariant[]
  images?: ProductImage[]
}

export interface ProductListData {
  products: Product[]
  meta: {
    current_page: number
    last_page: number
    total: number
  }
}

export interface StorePageData {
  page: {
    slug: string
    name: string
    page_type: string
    version: number | null
    published_at: string | null
  }
  schema: PageDocument
}

export interface OrderCustomerPayload {
  name: string
  phone: string
  email?: string
  address_line: string
  area?: string
  city?: string
  country?: string
}

export interface OrderItemPayload {
  product_id: number
  variant_id?: number | null
  quantity: number
}

export interface CodOrderPayload {
  customer: OrderCustomerPayload
  items: OrderItemPayload[]
  notes?: string
  attribution_snapshot?: Record<string, string>
}

export interface PlacedOrder {
  id: number
  status: string | null
  total_minor: number
  currency: string
}

export interface CheckoutPaymentInput {
  method: PaymentMethodCode
  bkash_trx_id?: string
  bkash_sender_number?: string
}

export interface CheckoutPayload extends CodOrderPayload {
  payment: CheckoutPaymentInput
  source?: 'landing_cod' | 'cart_checkout'
  coupon_code?: string
}

export interface PlacedPayment {
  id: number
  method: string | null
  status: string | null
  transaction_id: string | null
}

export interface CheckoutResponse {
  order: PlacedOrder
  payment: PlacedPayment | null
  redirect_url: string | null
}
