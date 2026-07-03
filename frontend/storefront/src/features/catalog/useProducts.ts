import { useQuery } from '@tanstack/react-query'
import { api, type ApiResponse } from '../../shared/lib/api'
import type { Product, ProductListData } from '../../shared/types/store'

export function useProducts() {
  return useQuery({
    queryKey: ['store-products'],
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<ProductListData>>('/store/products', {
        params: { per_page: 100 },
      })
      return res.data.products
    },
    staleTime: 60 * 1000,
  })
}

export function useProductBySlug(slug: string | undefined) {
  return useQuery({
    queryKey: ['store-product', slug],
    enabled: Boolean(slug),
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<Product>>(`/store/products/${slug}`)
      return res.data
    },
  })
}

/** Resolve a bound product from the loaded product list. */
export function findProductById(products: Product[] | undefined, id: number | undefined | null) {
  if (!products || !id) return undefined
  return products.find((p) => p.id === id)
}
