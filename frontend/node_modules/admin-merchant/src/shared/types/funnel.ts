import type { PageDocument } from '@d2c/builder-schema'

export type PageStatus = 'draft' | 'published' | 'archived'

export interface PageVersionSummary {
  id: number
  version: number
  status: 'published' | 'superseded'
  published_at: string | null
}

export interface FunnelPage {
  id: number
  store_id: number
  name: string
  slug: string
  template_key: string | null
  page_type: string
  status: PageStatus
  draft_schema: PageDocument
  published_version: PageVersionSummary | null
  published_at: string | null
  created_at?: string
  updated_at?: string
}

export interface PaginatedFunnelPages {
  pages: FunnelPage[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface PageTemplate {
  key: string
  name: string
  category: string
  description: string | null
  schema: PageDocument
}
