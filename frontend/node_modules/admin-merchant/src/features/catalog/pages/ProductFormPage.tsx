import { type ChangeEvent, type FormEvent, useEffect, useRef, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { api, formatPrice, toMinor } from '../../../shared/lib/api'
import type { ApiResponse, Product, ProductImage, ProductStatus } from '../../../shared/types/catalog'

export default function ProductFormPage() {
  const { id } = useParams()
  const isEdit = Boolean(id)
  const navigate = useNavigate()
  const queryClient = useQueryClient()

  const [title, setTitle] = useState('')
  const [titleBn, setTitleBn] = useState('')
  const [price, setPrice] = useState('')
  const [comparePrice, setComparePrice] = useState('')
  const [status, setStatus] = useState<ProductStatus>('draft')
  const [description, setDescription] = useState('')
  const [stockQty, setStockQty] = useState('0')
  const [error, setError] = useState('')
  const [uploadError, setUploadError] = useState('')
  const fileInputRef = useRef<HTMLInputElement>(null)

  const { data: product, isLoading } = useQuery({
    queryKey: ['product', id],
    enabled: isEdit,
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<Product>>(`/merchant/products/${id}`)
      return res.data
    },
  })

  useEffect(() => {
    if (!product) return
    setTitle(product.title)
    setTitleBn(product.title_bn ?? '')
    setPrice(String(product.price_minor / 100))
    setComparePrice(
      product.compare_at_price_minor ? String(product.compare_at_price_minor / 100) : '',
    )
    setStatus(product.status)
    setDescription(product.description ?? '')
    const variant = product.variants?.find((v) => v.is_default) ?? product.variants?.[0]
    setStockQty(String(variant?.stock_qty ?? 0))
  }, [product])

  const saveMutation = useMutation({
    mutationFn: async () => {
      const payload = {
        title,
        title_bn: titleBn || null,
        description: description || null,
        status,
        price_minor: toMinor(price),
        compare_at_price_minor: comparePrice ? toMinor(comparePrice) : null,
        variants: [
          {
            title: 'Default',
            price_minor: toMinor(price),
            compare_at_price_minor: comparePrice ? toMinor(comparePrice) : null,
            stock_qty: parseInt(stockQty, 10) || 0,
            is_default: true,
          },
        ],
      }

      if (isEdit) {
        return api.put(`/merchant/products/${id}`, payload)
      }
      return api.post('/merchant/products', payload)
    },
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['products'] })
      navigate('/products')
    },
    onError: () => setError('Failed to save product'),
  })

  const uploadMutation = useMutation({
    mutationFn: async (file: File) => {
      const form = new FormData()
      form.append('image', file)
      form.append('is_primary', product?.images?.length ? '0' : '1')
      const { data: res } = await api.post<ApiResponse<ProductImage>>(
        `/merchant/products/${id}/images`,
        form,
      )
      return res.data
    },
    onSuccess: () => {
      setUploadError('')
      void queryClient.invalidateQueries({ queryKey: ['product', id] })
      if (fileInputRef.current) fileInputRef.current.value = ''
    },
    onError: () => setUploadError('Failed to upload image'),
  })

  const handleImageSelect = (e: ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0]
    if (file) uploadMutation.mutate(file)
  }

  const handleSubmit = (e: FormEvent) => {
    e.preventDefault()
    setError('')
    saveMutation.mutate()
  }

  if (isEdit && isLoading) {
    return <p className="text-slate-500">Loading product...</p>
  }

  return (
    <div className="mx-auto max-w-2xl">
      <Link to="/" className="text-sm text-red-600 hover:underline">
        ← Back to products
      </Link>
      <h1 className="mt-2 text-2xl font-bold">{isEdit ? 'Edit Product' : 'New Product'}</h1>

      {error && <p className="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600">{error}</p>}

      <form onSubmit={handleSubmit} className="mt-6 space-y-4 rounded-xl border bg-white p-6">
        <label className="block text-sm font-medium">
          Title (EN)
          <input
            value={title}
            onChange={(e) => setTitle(e.target.value)}
            className="mt-1 w-full rounded-lg border px-3 py-2"
            required
          />
        </label>

        <label className="block text-sm font-medium">
          Title (BN)
          <input
            value={titleBn}
            onChange={(e) => setTitleBn(e.target.value)}
            className="mt-1 w-full rounded-lg border px-3 py-2"
          />
        </label>

        <div className="grid gap-4 sm:grid-cols-2">
          <label className="block text-sm font-medium">
            Price (BDT)
            <input
              type="number"
              step="0.01"
              value={price}
              onChange={(e) => setPrice(e.target.value)}
              className="mt-1 w-full rounded-lg border px-3 py-2"
              required
            />
          </label>
          <label className="block text-sm font-medium">
            Compare at price
            <input
              type="number"
              step="0.01"
              value={comparePrice}
              onChange={(e) => setComparePrice(e.target.value)}
              className="mt-1 w-full rounded-lg border px-3 py-2"
            />
          </label>
        </div>

        {price && (
          <p className="text-sm text-slate-500">
            Preview: {formatPrice(toMinor(price))}
            {comparePrice && (
              <span className="ml-2 line-through">{formatPrice(toMinor(comparePrice))}</span>
            )}
          </p>
        )}

        <label className="block text-sm font-medium">
          Stock quantity
          <input
            type="number"
            value={stockQty}
            onChange={(e) => setStockQty(e.target.value)}
            className="mt-1 w-full rounded-lg border px-3 py-2"
            min={0}
          />
        </label>

        <label className="block text-sm font-medium">
          Status
          <select
            value={status}
            onChange={(e) => setStatus(e.target.value as ProductStatus)}
            className="mt-1 w-full rounded-lg border px-3 py-2"
          >
            <option value="draft">Draft</option>
            <option value="active">Active</option>
            <option value="archived">Archived</option>
          </select>
        </label>

        <label className="block text-sm font-medium">
          Description
          <textarea
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            rows={4}
            className="mt-1 w-full rounded-lg border px-3 py-2"
          />
        </label>

        {isEdit && (
          <div className="space-y-3">
            <p className="text-sm font-medium">Product images</p>
            {uploadError && (
              <p className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600">{uploadError}</p>
            )}
            {product?.images && product.images.length > 0 && (
              <div className="flex flex-wrap gap-3">
                {product.images.map((img) => (
                  <div key={img.id} className="relative">
                    <img
                      src={img.url}
                      alt={img.alt_text ?? product.title}
                      className="h-20 w-20 rounded-lg border object-cover"
                    />
                    {img.is_primary && (
                      <span className="absolute -right-1 -top-1 rounded bg-red-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">
                        Primary
                      </span>
                    )}
                  </div>
                ))}
              </div>
            )}
            <label className="flex cursor-pointer items-center gap-2 text-sm text-red-600 hover:underline">
              <input
                ref={fileInputRef}
                type="file"
                accept="image/*"
                className="hidden"
                onChange={handleImageSelect}
                disabled={uploadMutation.isPending}
              />
              {uploadMutation.isPending ? 'Uploading...' : '+ Upload image'}
            </label>
          </div>
        )}

        <button
          type="submit"
          disabled={saveMutation.isPending}
          className="w-full rounded-lg bg-red-600 py-2.5 font-semibold text-white hover:bg-red-700 disabled:opacity-60"
        >
          {saveMutation.isPending ? 'Saving...' : 'Save Product'}
        </button>
      </form>
    </div>
  )
}
