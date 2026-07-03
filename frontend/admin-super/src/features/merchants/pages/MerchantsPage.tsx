import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { api } from '../../../shared/lib/api'
import type { ApiResponse, Merchant, Meta } from '../../../shared/types/platform'
import StatusBadge from '../components/StatusBadge'

interface MerchantList {
  merchants: Merchant[]
  meta: Meta
}

export default function MerchantsPage() {
  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('')

  const { data, isLoading, error } = useQuery({
    queryKey: ['merchants', search, status],
    queryFn: async () => {
      const params = new URLSearchParams()
      if (search) params.set('search', search)
      if (status) params.set('status', status)
      const { data: res } = await api.get<ApiResponse<MerchantList>>(
        `/platform/merchants?${params.toString()}`,
      )
      return res.data
    },
  })

  return (
    <div>
      <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Merchants</h1>
          <p className="text-sm text-slate-500">All tenant accounts on the platform</p>
        </div>
        <Link
          to="/merchants/new"
          className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
        >
          + New Merchant
        </Link>
      </div>

      <div className="mb-4 flex flex-wrap gap-3">
        <input
          type="search"
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          placeholder="Search name, slug or email..."
          className="w-full max-w-xs rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
        />
        <select
          value={status}
          onChange={(e) => setStatus(e.target.value)}
          className="rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
        >
          <option value="">All statuses</option>
          <option value="pending">Pending</option>
          <option value="active">Active</option>
          <option value="suspended">Suspended</option>
        </select>
      </div>

      {isLoading && <p className="text-slate-500">Loading merchants...</p>}
      {error && <p className="text-red-600">Failed to load merchants</p>}

      <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table className="min-w-full text-sm">
          <thead className="bg-slate-50 text-left text-slate-500">
            <tr>
              <th className="px-4 py-3 font-medium">Merchant</th>
              <th className="px-4 py-3 font-medium">Plan</th>
              <th className="px-4 py-3 font-medium">Stores</th>
              <th className="px-4 py-3 font-medium">Users</th>
              <th className="px-4 py-3 font-medium">Status</th>
              <th className="px-4 py-3 font-medium" />
            </tr>
          </thead>
          <tbody>
            {data?.merchants.map((merchant) => (
              <tr key={merchant.id} className="border-t border-slate-100">
                <td className="px-4 py-3">
                  <p className="font-medium text-slate-900">{merchant.name}</p>
                  <p className="text-xs text-slate-400">
                    {merchant.slug}
                    {merchant.email ? ` · ${merchant.email}` : ''}
                  </p>
                </td>
                <td className="px-4 py-3">{merchant.subscription?.plan?.name ?? '—'}</td>
                <td className="px-4 py-3">{merchant.stores_count ?? '—'}</td>
                <td className="px-4 py-3">{merchant.users_count ?? '—'}</td>
                <td className="px-4 py-3">
                  <StatusBadge status={merchant.status} />
                </td>
                <td className="px-4 py-3 text-right">
                  <Link to={`/merchants/${merchant.id}`} className="text-indigo-600 hover:underline">
                    View
                  </Link>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        {data?.merchants.length === 0 && (
          <p className="p-8 text-center text-slate-500">No merchants found.</p>
        )}
      </div>
    </div>
  )
}
