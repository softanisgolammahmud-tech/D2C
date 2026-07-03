import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { formatPrice } from '../../../shared/lib/api'
import CodOrderForm from '../../order/CodOrderForm'
import { useProductBySlug } from '../useProducts'

export default function ProductDetailPage() {
  const { slug } = useParams<{ slug: string }>()
  const { data: product, isLoading, isError } = useProductBySlug(slug)
  const [activeImage, setActiveImage] = useState(0)

  if (isLoading) {
    return <p className="p-12 text-center text-slate-400">Loading product…</p>
  }

  if (isError || !product) {
    return (
      <div className="p-12 text-center">
        <p className="text-lg font-semibold">Product not found</p>
        <Link to="/" className="mt-2 inline-block text-sm text-red-600 hover:underline">
          Back to products
        </Link>
      </div>
    )
  }

  const images = product.images ?? []
  const current = images[activeImage] ?? images[0]

  return (
    <div className="mx-auto max-w-5xl px-4 py-8">
      <Link to="/" className="text-sm text-slate-500 hover:text-slate-800">
        ← All products
      </Link>

      <div className="mt-4 grid gap-8 md:grid-cols-2">
        <div>
          <div className="overflow-hidden rounded-3xl bg-slate-100">
            {current ? (
              <img
                src={current.url}
                alt={current.alt_text ?? product.title}
                className="aspect-square w-full object-cover"
              />
            ) : (
              <div className="flex aspect-square items-center justify-center text-6xl">🛍️</div>
            )}
          </div>
          {images.length > 1 && (
            <div className="mt-3 flex gap-2">
              {images.map((image, i) => (
                <button
                  key={image.id}
                  type="button"
                  onClick={() => setActiveImage(i)}
                  className={`h-16 w-16 overflow-hidden rounded-xl border-2 ${
                    i === activeImage ? 'border-red-500' : 'border-transparent'
                  }`}
                >
                  <img src={image.url} alt="" className="h-full w-full object-cover" />
                </button>
              ))}
            </div>
          )}
        </div>

        <div>
          <h1 className="text-2xl font-extrabold text-slate-900 md:text-3xl">{product.title}</h1>
          <p className="mt-2 text-2xl font-bold text-red-600">
            {formatPrice(product.price_minor)}
            {product.compare_at_price_minor ? (
              <span className="ml-2 text-base font-medium text-slate-400 line-through">
                {formatPrice(product.compare_at_price_minor)}
              </span>
            ) : null}
          </p>
          {product.description ? (
            <p className="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-600">
              {product.description}
            </p>
          ) : null}

          <div className="mt-8 rounded-3xl border border-slate-100 bg-white p-6 shadow-lg">
            <h2 className="text-lg font-bold">Order now — pay on delivery</h2>
            <div className="mt-4">
              <CodOrderForm product={product} variantMode="selector" accent="#dc2626" />
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
