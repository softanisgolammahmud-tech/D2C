import { useEffect } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { useStore } from '../store/StoreContext'
import { recordStoreEvent, trackMetaPurchase } from '../../shared/lib/analytics'

const OUTCOMES: Record<string, { icon: string; title: string; body: string }> = {
  success: {
    icon: '✅',
    title: 'Payment received',
    body: 'Thank you! Your payment is being confirmed and your order is on its way to processing.',
  },
  failed: {
    icon: '❌',
    title: 'Payment failed',
    body: 'Your payment could not be completed. You can go back and try again or choose Cash on Delivery.',
  },
  cancelled: {
    icon: '↩️',
    title: 'Payment cancelled',
    body: 'You cancelled the payment. Your order has not been charged.',
  },
}

const FALLBACK = {
  icon: 'ℹ️',
  title: 'Payment status',
  body: 'We are confirming your payment. You will receive a call or SMS once your order is confirmed.',
}

export default function PaymentResultPage() {
  const [params] = useSearchParams()
  const { pixel } = useStore()
  const pixelId = pixel?.pixel_id ?? null
  const outcomeKey = params.get('outcome') ?? ''
  const outcome = OUTCOMES[outcomeKey] ?? FALLBACK
  const orderId = params.get('order_id')
  const totalMinor = params.get('total_minor')

  useEffect(() => {
    if (outcomeKey !== 'success' || !orderId || !totalMinor) return
    const id = parseInt(orderId, 10)
    const total = parseInt(totalMinor, 10)
    if (Number.isNaN(id) || Number.isNaN(total)) return

    void recordStoreEvent('purchase', { metadata: { order_id: id, total_minor: total } })
    if (pixelId) trackMetaPurchase(total, id)
  }, [outcomeKey, orderId, totalMinor, pixelId])

  return (
    <div className="mx-auto max-w-md px-4 py-16 text-center">
      <p className="text-5xl">{outcome.icon}</p>
      <h1 className="mt-4 text-2xl font-extrabold text-slate-900">{outcome.title}</h1>
      <p className="mt-2 text-sm leading-relaxed text-slate-600">{outcome.body}</p>
      <Link
        to="/"
        className="mt-8 inline-block rounded-xl bg-slate-900 px-6 py-3 text-sm font-bold text-white hover:opacity-90"
      >
        Continue shopping
      </Link>
    </div>
  )
}
