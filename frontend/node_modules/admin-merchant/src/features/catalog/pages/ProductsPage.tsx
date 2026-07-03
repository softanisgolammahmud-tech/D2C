import { Link } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, formatPrice } from '../../../shared/lib/api'
import type { ApiResponse, PaginatedProducts } from '../../../shared/types/catalog'

export default function ProductsPage() {
  const queryClient = useQueryClient()

  const { data, isLoading, error } = useQuery({
    queryKey: ['products'],
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<PaginatedProducts>>('/merchant/products')
      return res.data
    },
  })

  const deleteMutation = useMutation({
    mutationFn: async (id: number) => api.delete(`/merchant/products/${id}`),
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: ['products'] }),
  })

  const handleDelete = (id: number, title: string) => {
    if (window.confirm(`Delete "${title}"? This cannot be undone.`)) {
      deleteMutation.mutate(id)
    }
  }

  return (
    <div>
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Products</h1>
          <p className="text-sm text-slate-500">Manage your catalog for ad funnels</p>
        </div>
        <Link
          to="/products/new"
          className="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700"
        >
          + Add Product
        </Link>
      </div>

      {isLoading && <p className="text-slate-500">Loading products...</p>}
      {error && <p className="text-red-600">Failed to load products</p>}

      <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table className="min-w-full text-sm">
          <thead className="bg-slate-50 text-left text-slate-500">
            <tr>
              <th className="px-4 py-3 font-medium">Product</th>
              <th className="px-4 py-3 font-medium">Price</th>
              <th className="px-4 py-3 font-medium">Stock</th>
              <th className="px-4 py-3 font-medium">Status</th>
              <th className="px-4 py-3 font-medium" />
            </tr>
          </thead>
          <tbody>
            {data?.products.map((product) => {
              const defaultVariant = product.variants?.find((v) => v.is_default) ?? product.variants?.[0]
              return (
                <tr key={product.id} className="border-t border-slate-100">
                  <td className="px-4 py-3">
                    <p className="font-medium text-slate-900">{product.title}</p>
                    <p className="text-xs text-slate-400">{product.slug}</p>
                  </td>
                  <td className="px-4 py-3">{formatPrice(product.price_minor)}</td>
                  <td className="px-4 py-3">{defaultVariant?.stock_qty ?? '—'}</td>
                  <td className="px-4 py-3">
                    <span className="rounded-full bg-slate-100 px-2 py-1 text-xs capitalize">
                      {product.status}
                    </span>
                  </td>
                  <td className="px-4 py-3 text-right">
                    <Link
                      to={`/products/${product.id}/edit`}
                      className="text-red-600 hover:underline"
                    >
                      Edit
                    </Link>
                    <button
                      type="button"
                      onClick={() => handleDelete(product.id, product.title)}
                      disabled={deleteMutation.isPending}
                      className="ml-3 text-slate-500 hover:text-red-600 hover:underline"
                    >
                      Delete
                    </button>
                  </td>
                </tr>
              )
            })}
          </tbody>
        </table>
        {data?.products.length === 0 && (
          <p className="p-8 text-center text-slate-500">No products yet. Add your first product.</p>
        )}
      </div>
    </div>
  )
}
