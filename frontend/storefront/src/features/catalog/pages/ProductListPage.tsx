import { Link } from 'react-router-dom'
import { formatPrice } from '../../../shared/lib/api'
import { useProducts } from '../useProducts'

export default function ProductListPage() {
  const { data: products, isLoading, isError } = useProducts()

  return (
    <div className="mx-auto max-w-5xl px-4 py-8">
      <h1 className="text-2xl font-extrabold text-slate-900">Our Products</h1>

      {isLoading && <p className="mt-8 text-slate-400">Loading products…</p>}
      {isError && <p className="mt-8 text-red-600">Could not load products.</p>}

      <div className="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
        {products?.map((product) => {
          const image = product.images?.find((i) => i.is_primary) ?? product.images?.[0]
          return (
            <Link
              key={product.id}
              to={`/products/${product.slug}`}
              className="group overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg"
            >
              <div className="aspect-square bg-slate-100">
                {image ? (
                  <img
                    src={image.url}
                    alt={image.alt_text ?? product.title}
                    className="h-full w-full object-cover transition group-hover:scale-105"
                  />
                ) : (
                  <div className="flex h-full items-center justify-center text-4xl">🛍️</div>
                )}
              </div>
              <div className="p-3">
                <h2 className="line-clamp-2 text-sm font-semibold text-slate-900">{product.title}</h2>
                <p className="mt-1 text-sm font-bold text-red-600">
                  {formatPrice(product.price_minor)}
                  {product.compare_at_price_minor ? (
                    <span className="ml-1.5 text-xs font-medium text-slate-400 line-through">
                      {formatPrice(product.compare_at_price_minor)}
                    </span>
                  ) : null}
                </p>
              </div>
            </Link>
          )
        })}
      </div>

      {products?.length === 0 && (
        <p className="mt-12 text-center text-slate-400">No products available yet.</p>
      )}
    </div>
  )
}
