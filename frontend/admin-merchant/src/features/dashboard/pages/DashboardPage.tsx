import { Link } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { api, formatPrice } from '../../../shared/lib/api'

interface DashboardStats {
  orders_today: { count: number; revenue_minor: number }
  orders_7d: { count: number; revenue_minor: number }
  orders_30d: { count: number; revenue_minor: number }
  pending_orders: number
  top_products: { product_id: number; title: string; order_count: number }[]
  recent_orders: {
    id: number
    status: string
    total_minor: number
    customer_name: string | null
    created_at: string | null
  }[]
}

export default function DashboardPage() {
  const { data, isLoading, error } = useQuery({
    queryKey: ['dashboard'],
    queryFn: async () => {
      const { data: res } = await api.get<{ data: DashboardStats }>('/merchant/dashboard')
      return res.data
    },
  })

  if (isLoading) return <p className="text-slate-500">Loading dashboard...</p>
  if (error || !data) return <p className="text-red-600">Failed to load dashboard</p>

  return (
    <div>
      <h1 className="mb-6 text-2xl font-bold text-slate-900">Dashboard</h1>

      <div className="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard label="Orders today" value={String(data.orders_today.count)} sub={formatPrice(data.orders_today.revenue_minor)} />
        <StatCard label="Last 7 days" value={String(data.orders_7d.count)} sub={formatPrice(data.orders_7d.revenue_minor)} />
        <StatCard label="Last 30 days" value={String(data.orders_30d.count)} sub={formatPrice(data.orders_30d.revenue_minor)} />
        <StatCard label="Pending orders" value={String(data.pending_orders)} sub="Needs action" />
      </div>

      <div className="grid gap-6 lg:grid-cols-2">
        <section className="rounded-xl border border-slate-200 bg-white p-4">
          <h2 className="mb-3 font-semibold text-slate-900">Recent orders</h2>
          <ul className="space-y-2 text-sm">
            {data.recent_orders.map((o) => (
              <li key={o.id} className="flex justify-between border-b border-slate-100 py-2">
                <Link to={`/orders/${o.id}`} className="text-red-600 hover:underline">
                  #{o.id} {o.customer_name ?? 'Guest'}
                </Link>
                <span>{formatPrice(o.total_minor)}</span>
              </li>
            ))}
          </ul>
        </section>

        <section className="rounded-xl border border-slate-200 bg-white p-4">
          <h2 className="mb-3 font-semibold text-slate-900">Top products (30d)</h2>
          <ul className="space-y-2 text-sm">
            {data.top_products.map((p) => (
              <li key={p.product_id} className="flex justify-between border-b border-slate-100 py-2">
                <span>{p.title}</span>
                <span className="text-slate-500">{p.order_count} orders</span>
              </li>
            ))}
          </ul>
        </section>
      </div>
    </div>
  )
}

function StatCard({ label, value, sub }: { label: string; value: string; sub: string }) {
  return (
    <div className="rounded-xl border border-slate-200 bg-white p-4">
      <p className="text-sm text-slate-500">{label}</p>
      <p className="mt-1 text-2xl font-bold text-slate-900">{value}</p>
      <p className="text-xs text-slate-400">{sub}</p>
    </div>
  )
}
