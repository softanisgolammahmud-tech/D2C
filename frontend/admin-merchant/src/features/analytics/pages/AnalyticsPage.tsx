import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { api, formatPrice } from '../../../shared/lib/api'
import type { AnalyticsSummary, ApiResponse } from '../../../shared/types/merchant-modules'

export default function AnalyticsPage() {
  const [days, setDays] = useState<7 | 30>(30)

  const { data, isLoading } = useQuery({
    queryKey: ['analytics', days],
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<AnalyticsSummary>>(
        `/merchant/analytics/summary?days=${days}`,
      )
      return res.data
    },
  })

  return (
    <div>
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Analytics</h1>
          <p className="text-sm text-slate-500">Conversion and traffic summary</p>
        </div>
        <select
          value={days}
          onChange={(e) => setDays(Number(e.target.value) as 7 | 30)}
          className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
        >
          <option value={7}>Last 7 days</option>
          <option value={30}>Last 30 days</option>
        </select>
      </div>

      {isLoading && <p className="text-slate-500">Loading...</p>}

      {data && (
        <>
          <div className="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Metric label="Page views" value={String(data.page_views)} />
            <Metric label="Unique sessions" value={String(data.unique_sessions)} />
            <Metric label="Orders" value={String(data.orders_count)} />
            <Metric label="Conversion rate" value={`${data.conversion_rate}%`} />
          </div>

          <p className="mb-4 text-lg font-semibold">Revenue: {formatPrice(data.revenue_minor)}</p>

          <section className="rounded-xl border border-slate-200 bg-white p-4">
            <h2 className="mb-3 font-semibold">Top landing pages by orders</h2>
            <ul className="space-y-2 text-sm">
              {data.top_landing_pages.map((p) => (
                <li key={p.page_slug} className="flex justify-between">
                  <span className="font-mono">{p.page_slug}</span>
                  <span className="text-slate-500">{p.order_count} orders</span>
                </li>
              ))}
              {data.top_landing_pages.length === 0 && (
                <li className="text-slate-500">No attributed orders in this period.</li>
              )}
            </ul>
          </section>
        </>
      )}
    </div>
  )
}

function Metric({ label, value }: { label: string; value: string }) {
  return (
    <div className="rounded-xl border border-slate-200 bg-white p-4">
      <p className="text-sm text-slate-500">{label}</p>
      <p className="mt-1 text-2xl font-bold text-slate-900">{value}</p>
    </div>
  )
}
