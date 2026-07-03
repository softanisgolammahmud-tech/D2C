import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import { api, formatPrice } from '../../../shared/lib/api'
import type { ApiResponse, Order, OrderStatus } from '../../../shared/types/orders'
import {
  ORDER_STATUS_LABELS,
  ORDER_STATUS_TRANSITIONS,
} from '../../../shared/types/orders'

export default function OrderDetailPage() {
  const { id } = useParams()
  const queryClient = useQueryClient()

  const { data: order, isLoading, error } = useQuery({
    queryKey: ['order', id],
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<Order>>(`/merchant/orders/${id}`)
      return res.data
    },
  })

  const statusMutation = useMutation({
    mutationFn: async (status: OrderStatus) =>
      api.patch(`/merchant/orders/${id}/status`, { status }),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['order', id] })
      void queryClient.invalidateQueries({ queryKey: ['orders'] })
    },
  })

  if (isLoading) {
    return <p className="text-slate-500">Loading order...</p>
  }

  if (error || !order) {
    return <p className="text-red-600">Failed to load order</p>
  }

  const nextStatuses = ORDER_STATUS_TRANSITIONS[order.status] ?? []

  return (
    <div className="mx-auto max-w-3xl">
      <Link to="/orders" className="text-sm text-red-600 hover:underline">
        ← Back to orders
      </Link>

      <div className="mt-4 flex flex-wrap items-start justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold">Order #{order.id}</h1>
          <p className="text-sm text-slate-500">
            Placed{' '}
            {order.created_at
              ? new Date(order.created_at).toLocaleString('en-BD')
              : '—'}
          </p>
        </div>
        <div className="text-right">
          <p className="text-2xl font-bold text-slate-900">{formatPrice(order.total_minor)}</p>
          <p className="text-sm capitalize text-slate-500">
            {order.payment_method} · {order.payment_status}
          </p>
        </div>
      </div>

      <div className="mt-6 grid gap-4 sm:grid-cols-2">
        <section className="rounded-xl border bg-white p-4">
          <h2 className="font-semibold text-slate-900">Customer</h2>
          <p className="mt-2 font-medium">{order.customer.name}</p>
          <p className="text-sm text-slate-600">{order.customer.phone}</p>
          {order.customer.email && (
            <p className="text-sm text-slate-600">{order.customer.email}</p>
          )}
          <p className="mt-2 text-sm text-slate-600">{order.customer.address_line}</p>
          {(order.customer.area || order.customer.city) && (
            <p className="text-sm text-slate-500">
              {[order.customer.area, order.customer.city].filter(Boolean).join(', ')}
            </p>
          )}
        </section>

        <section className="rounded-xl border bg-white p-4">
          <h2 className="font-semibold text-slate-900">Status</h2>
          <p className="mt-2 text-sm">
            Current:{' '}
            <span className="font-medium">{ORDER_STATUS_LABELS[order.status]}</span>
          </p>
          {nextStatuses.length > 0 ? (
            <div className="mt-3 flex flex-wrap gap-2">
              {nextStatuses.map((status) => (
                <button
                  key={status}
                  type="button"
                  disabled={statusMutation.isPending}
                  onClick={() => statusMutation.mutate(status)}
                  className="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100 disabled:opacity-60"
                >
                  Mark {ORDER_STATUS_LABELS[status]}
                </button>
              ))}
            </div>
          ) : (
            <p className="mt-2 text-sm text-slate-500">No further status changes available.</p>
          )}
        </section>
      </div>

      <section className="mt-6 rounded-xl border bg-white p-4">
        <h2 className="font-semibold text-slate-900">Items</h2>
        <ul className="mt-3 divide-y">
          {order.items?.map((item) => (
            <li key={item.id} className="flex justify-between py-3 text-sm">
              <div>
                <p className="font-medium">{item.title}</p>
                {item.variant_title && (
                  <p className="text-slate-500">{item.variant_title}</p>
                )}
                <p className="text-slate-400">Qty {item.quantity}</p>
              </div>
              <p className="font-medium">{formatPrice(item.line_total_minor)}</p>
            </li>
          ))}
        </ul>
        <div className="mt-4 space-y-1 border-t pt-4 text-sm">
          <div className="flex justify-between text-slate-600">
            <span>Subtotal</span>
            <span>{formatPrice(order.subtotal_minor)}</span>
          </div>
          <div className="flex justify-between text-slate-600">
            <span>Shipping</span>
            <span>{formatPrice(order.shipping_minor)}</span>
          </div>
          {order.discount_minor > 0 && (
            <div className="flex justify-between text-slate-600">
              <span>Discount</span>
              <span>-{formatPrice(order.discount_minor)}</span>
            </div>
          )}
          <div className="flex justify-between font-semibold text-slate-900">
            <span>Total</span>
            <span>{formatPrice(order.total_minor)}</span>
          </div>
        </div>
      </section>
    </div>
  )
}
