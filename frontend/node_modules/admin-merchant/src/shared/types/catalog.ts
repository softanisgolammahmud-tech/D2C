export type ProductStatus = 'draft' | 'active' | 'archived'

export interface ProductVariant {
  id: number
  title: string
  sku: string | null
  price_minor: number
  compare_at_price_minor: number | null
  stock_qty: number
  is_default: boolean
}

export interface ProductImage {
  id: number
  path: string
  url: string
  alt_text: string | null
  is_primary: boolean
}

export interface Product {
  id: number
  title: string
  title_bn: string | null
  slug: string
  description: string | null
  status: ProductStatus
  price_minor: number
  compare_at_price_minor: number | null
  sku: string | null
  track_inventory: boolean
  variants?: ProductVariant[]
  images?: ProductImage[]
  created_at?: string
}

export interface Category {
  id: number
  name: string
  name_bn: string | null
  slug: string
  parent_id: number | null
  sort_order: number
  children?: Category[]
}

export interface PaginatedProducts {
  products: Product[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface ApiResponse<T> {
  success: boolean
  message: string
  data: T
}

export interface User {
  id: number
  name: string
  email: string
  merchants?: Array<{
    id: number
    name: string
    slug: string
    stores?: Array<{ id: number; name: string; slug: string }>
  }>
}
