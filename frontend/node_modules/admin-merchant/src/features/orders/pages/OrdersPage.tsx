import { Link } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { api, formatPrice } from '../../../shared/lib/api'
import type { ApiResponse, PaginatedOrders } from '../../../shared/types/orders'
import { ORDER_STATUS_LABELS } from '../../../shared/types/orders'

function statusBadgeClass(status: string): string {
  if (status === 'pending' || status === 'pending_call') return 'bg-amber-100 text-amber-800'
  if (status === 'confirmed' || status === 'processing') return 'bg-blue-100 text-blue-800'
  if (status === 'shipped' || status === 'delivered') return 'bg-green-100 text-green-800'
  if (status === 'cancelled' || status === 'returned') return 'bg-slate-200 text-slate-700'
  return 'bg-slate-100 text-slate-700'
}

export default function OrdersPage() {
  const { data, isLoading, error } = useQuery({
    queryKey: ['orders'],
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<PaginatedOrders>>('/merchant/orders')
      return res.data
    },
  })

  return (
    <div>
      <div className="mb-6">
        <h1 className="text-2xl font-bold text-slate-900">Orders</h1>
        <p className="text-sm text-slate-500">COD and checkout orders from your funnels</p>
      </div>

      {isLoading && <p className="text-slate-500">Loading orders...</p>}
      {error && <p className="text-red-600">Failed to load orders</p>}

      <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table className="min-w-full text-sm">
          <thead className="bg-slate-50 text-left text-slate-500">
            <tr>
              <th className="px-4 py-3 font-medium">Order</th>
              <th className="px-4 py-3 font-medium">Customer</th>
              <th className="px-4 py-3 font-medium">Total</th>
              <th className="px-4 py-3 font-medium">Payment</th>
              <th className="px-4 py-3 font-medium">Status</th>
              <th className="px-4 py-3 font-medium" />
            </tr>
          </thead>
          <tbody>
            {data?.orders.map((order) => (
              <tr key={order.id} className="border-t border-slate-100">
                <td className="px-4 py-3">
                  <p className="font-medium text-slate-900">#{order.id}</p>
                  <p className="text-xs text-slate-400">
                    {order.created_at
                      ? new Date(order.created_at).toLocaleString('en-BD')
                      : '—'}
                  </p>
                </td>
                <td className="px-4 py-3">
                  <p className="font-medium">{order.customer.name}</p>
                  <p className="text-xs text-slate-400">{order.customer.phone}</p>
                </td>
                <td className="px-4 py-3">{formatPrice(order.total_minor)}</td>
                <td className="px-4 py-3 capitalize">{order.payment_method}</td>
                <td className="px-4 py-3">
                  <span
                    className={`rounded-full px-2 py-1 text-xs font-medium ${statusBadgeClass(order.status)}`}
                  >
                    {ORDER_STATUS_LABELS[order.status]}
                  </span>
                </td>
                <td className="px-4 py-3 text-right">
                  <Link to={`/orders/${order.id}`} className="text-red-600 hover:underline">
                    View
                  </Link>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        {data?.orders.length === 0 && (
          <p className="p-8 text-center text-slate-500">No orders yet.</p>
        )}
      </div>
    </div>
  )
}
