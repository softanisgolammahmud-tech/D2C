import { useMemo, useState, type FormEvent } from 'react'
import { useMutation } from '@tanstack/react-query'
import type { CodOrderFormField } from '@d2c/builder-schema'
import { api, formatPrice, type ApiResponse } from '../../shared/lib/api'
import { trackMetaPurchase, trackStoreEvent } from '../../shared/lib/analytics'
import { useStore } from '../store/StoreContext'
import type {
  CheckoutPayload,
  CheckoutResponse,
  PaymentMethodCode,
  Product,
  ProductVariant,
} from '../../shared/types/store'

interface CodOrderFormProps {
  product: Product
  fields?: CodOrderFormField[]
  buttonText?: string
  successMessage?: string
  variantMode?: 'single' | 'selector'
  defaultVariantId?: number | null
  accent?: string
}

const DEFAULT_FIELDS: CodOrderFormField[] = ['name', 'phone', 'address', 'district', 'upazila']

const FIELD_LABELS: Record<CodOrderFormField, string> = {
  name: 'Full name',
  phone: 'Phone number',
  address: 'Full address',
  district: 'District',
  upazila: 'Upazila / Thana',
  email: 'Email (optional)',
  notes: 'Order notes (optional)',
}

const PAYMENT_METHOD_LABELS: Record<PaymentMethodCode, { title: string; hint: string }> = {
  cod: { title: 'Cash on Delivery', hint: 'Pay when you receive' },
  bkash_manual: { title: 'bKash', hint: 'Send money, then submit your TrxID' },
  sslcommerz: { title: 'Card / Online', hint: 'Pay securely via SSLCommerz' },
}

function defaultVariant(product: Product, preferredId?: number | null): ProductVariant | undefined {
  const variants = product.variants ?? []
  if (preferredId) {
    const preferred = variants.find((v) => v.id === preferredId)
    if (preferred) return preferred
  }
  return variants.find((v) => v.is_default) ?? variants[0]
}

export default function CodOrderForm({
  product,
  fields = DEFAULT_FIELDS,
  buttonText = 'Confirm Order',
  successMessage = 'Thank you! We will call you shortly to confirm your order.',
  variantMode = 'single',
  defaultVariantId,
  accent,
}: CodOrderFormProps) {
  const { paymentMethods } = useStore()
  const variants = useMemo(() => product.variants ?? [], [product])
  const [variantId, setVariantId] = useState<number | undefined>(
    () => defaultVariant(product, defaultVariantId)?.id,
  )
  const [quantity, setQuantity] = useState(1)
  const [values, setValues] = useState<Partial<Record<CodOrderFormField, string>>>({})
  const [paymentMethod, setPaymentMethod] = useState<PaymentMethodCode>('cod')
  const [bkashTrxId, setBkashTrxId] = useState('')
  const [bkashSender, setBkashSender] = useState('')
  const [couponCode, setCouponCode] = useState('')
  const [placed, setPlaced] = useState<CheckoutResponse | null>(null)

  const selectedVariant = useMemo(
    () => variants.find((v) => v.id === variantId) ?? defaultVariant(product, defaultVariantId),
    [variants, variantId, product, defaultVariantId],
  )

  const unitPrice = selectedVariant?.price_minor ?? product.price_minor
  const total = unitPrice * quantity

  const mutation = useMutation({
    mutationFn: async () => {
      const payload: CheckoutPayload = {
        customer: {
          name: values.name ?? '',
          phone: values.phone ?? '',
          address_line: values.address ?? '',
          area: values.upazila || undefined,
          city: values.district || undefined,
          email: values.email || undefined,
          country: 'BD',
        },
        items: [
          {
            product_id: product.id,
            variant_id: selectedVariant?.id ?? null,
            quantity,
          },
        ],
        payment: {
          method: paymentMethod,
          ...(paymentMethod === 'bkash_manual'
            ? { bkash_trx_id: bkashTrxId, bkash_sender_number: bkashSender }
            : {}),
        },
        source: window.location.pathname.startsWith('/p/') ? 'landing_cod' : 'cart_checkout',
        notes: values.notes || undefined,
        coupon_code: couponCode.trim() || undefined,
        attribution_snapshot: { landing_path: window.location.pathname },
      }
      const { data: res } = await api.post<ApiResponse<CheckoutResponse>>('/store/checkout', payload)
      return res.data
    },
    onSuccess: (result) => {
      if (result.redirect_url) {
        window.location.assign(result.redirect_url)
        return
      }
      trackStoreEvent('purchase', {
        page_slug: window.location.pathname,
        product_id: product.id,
        metadata: { order_id: String(result.order.id), total_minor: result.order.total_minor },
      })
      trackMetaPurchase(result.order.total_minor, result.order.id)
      setPlaced(result)
    },
  })

  if (placed) {
    const isBkash = placed.payment?.method === 'bkash_manual'
    return (
      <div className="rounded-2xl border border-emerald-200 bg-emerald-50 p-6 text-center">
        <p className="text-3xl">✅</p>
        <h3 className="mt-2 text-lg font-bold text-emerald-800">Order placed!</h3>
        <p className="mt-1 text-sm text-emerald-700">
          {isBkash
            ? 'We received your bKash TrxID. Your payment will be verified shortly.'
            : successMessage}
        </p>
        <p className="mt-3 text-sm font-semibold text-emerald-900">
          Order #{placed.order.id} — {formatPrice(placed.order.total_minor)}{' '}
          {isBkash ? '(bKash — pending verification)' : '(cash on delivery)'}
        </p>
      </div>
    )
  }

  const handleSubmit = (e: FormEvent) => {
    e.preventDefault()
    mutation.mutate()
  }

  const accentColor = accent ?? 'var(--color-accent)'
  const availableMethods = paymentMethods.length > 0 ? paymentMethods : ['cod' as const]

  return (
    <form onSubmit={handleSubmit} className="space-y-3">
      {variantMode === 'selector' && variants.length > 1 && (
        <div>
          <label className="mb-1 block text-sm font-medium text-slate-700">Choose option</label>
          <div className="flex flex-wrap gap-2">
            {variants.map((variant) => (
              <button
                key={variant.id}
                type="button"
                onClick={() => setVariantId(variant.id)}
                className={`rounded-lg border px-3 py-2 text-sm font-medium transition ${
                  variant.id === selectedVariant?.id
                    ? 'border-slate-900 bg-slate-900 text-white'
                    : 'border-slate-300 bg-white text-slate-700 hover:border-slate-500'
                }`}
              >
                {variant.title} — {formatPrice(variant.price_minor)}
              </button>
            ))}
          </div>
        </div>
      )}

      {fields.map((field) => {
        const label = FIELD_LABELS[field]
        const required = field !== 'email' && field !== 'notes'
        const common = {
          required,
          value: values[field] ?? '',
          onChange: (e: { target: { value: string } }) =>
            setValues((prev) => ({ ...prev, [field]: e.target.value })),
          className:
            'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-slate-900 focus:outline-none',
          placeholder: label,
        }
        return (
          <div key={field}>
            <label className="mb-1 block text-sm font-medium text-slate-700">{label}</label>
            {field === 'notes' || field === 'address' ? (
              <textarea rows={field === 'notes' ? 2 : 3} {...common} />
            ) : (
              <input
                type={field === 'email' ? 'email' : field === 'phone' ? 'tel' : 'text'}
                {...common}
              />
            )}
          </div>
        )
      })}

      <div>
        <label className="mb-1 block text-sm font-medium text-slate-700">Payment method</label>
        <div className="space-y-2">
          {availableMethods.map((method) => {
            const meta = PAYMENT_METHOD_LABELS[method]
            const selected = method === paymentMethod
            return (
              <button
                key={method}
                type="button"
                onClick={() => setPaymentMethod(method)}
                className={`flex w-full items-center justify-between rounded-lg border px-3 py-2.5 text-left text-sm transition ${
                  selected
                    ? 'border-slate-900 bg-slate-900 text-white'
                    : 'border-slate-300 bg-white text-slate-700 hover:border-slate-500'
                }`}
              >
                <span className="font-semibold">{meta.title}</span>
                <span className={selected ? 'text-xs text-slate-300' : 'text-xs text-slate-500'}>
                  {meta.hint}
                </span>
              </button>
            )
          })}
        </div>
      </div>

      {paymentMethod === 'bkash_manual' && (
        <div className="space-y-2 rounded-lg border border-pink-200 bg-pink-50 p-3">
          <p className="text-xs text-pink-800">
            Send the total amount via bKash “Send Money”, then enter the transaction ID (TrxID)
            from your bKash confirmation SMS.
          </p>
          <input
            required
            value={bkashTrxId}
            onChange={(e) => setBkashTrxId(e.target.value)}
            placeholder="bKash TrxID (e.g. 9HX2A7B4CD)"
            className="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-slate-900 focus:outline-none"
          />
          <input
            required
            type="tel"
            value={bkashSender}
            onChange={(e) => setBkashSender(e.target.value)}
            placeholder="Your bKash number (e.g. 01712345678)"
            className="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-slate-900 focus:outline-none"
          />
        </div>
      )}

      {paymentMethod === 'sslcommerz' && (
        <p className="rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800">
          You will be redirected to the secure SSLCommerz page to pay by card, bKash, Nagad or
          bank.
        </p>
      )}

      <div>
        <label className="mb-1 block text-sm font-medium text-slate-700">Coupon code (optional)</label>
        <input
          value={couponCode}
          onChange={(e) => setCouponCode(e.target.value)}
          placeholder="SAVE10"
          className="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-slate-900 focus:outline-none"
        />
      </div>

      <div className="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2.5">
        <div className="flex items-center gap-2">
          <span className="text-sm text-slate-600">Qty</span>
          <div className="flex items-center rounded-lg border border-slate-300 bg-white">
            <button
              type="button"
              className="px-3 py-1 text-lg leading-none text-slate-600"
              onClick={() => setQuantity((q) => Math.max(1, q - 1))}
            >
              −
            </button>
            <span className="min-w-8 text-center text-sm font-semibold">{quantity}</span>
            <button
              type="button"
              className="px-3 py-1 text-lg leading-none text-slate-600"
              onClick={() => setQuantity((q) => Math.min(20, q + 1))}
            >
              +
            </button>
          </div>
        </div>
        <p className="text-sm font-bold">Total: {formatPrice(total)}</p>
      </div>

      {mutation.isError && (
        <p className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">
          Could not place the order. Please check your details and try again.
        </p>
      )}

      <button
        type="submit"
        disabled={mutation.isPending}
        className="w-full rounded-xl px-4 py-3.5 text-base font-bold text-white shadow-lg transition hover:opacity-90 disabled:opacity-60"
        style={{ backgroundColor: accentColor }}
      >
        {mutation.isPending
          ? 'Placing order…'
          : paymentMethod === 'sslcommerz'
            ? 'Pay & Confirm Order'
            : buttonText}
      </button>
      {paymentMethod === 'cod' && (
        <p className="text-center text-xs text-slate-500">Cash on delivery — pay when you receive</p>
      )}
    </form>
  )
}
