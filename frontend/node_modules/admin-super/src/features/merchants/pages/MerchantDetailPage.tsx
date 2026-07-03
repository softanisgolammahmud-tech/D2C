import { Link, useParams } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, formatPrice } from '../../../shared/lib/api'
import type { ApiResponse, Merchant, MerchantUsage } from '../../../shared/types/platform'
import StatusBadge from '../components/StatusBadge'

interface MerchantDetail {
  merchant: Merchant
  usage: MerchantUsage
}

export default function MerchantDetailPage() {
  const { id } = useParams()
  const queryClient = useQueryClient()

  const { data, isLoading, error } = useQuery({
    queryKey: ['merchant', id],
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<MerchantDetail>>(`/platform/merchants/${id}`)
      return res.data
    },
    enabled: Boolean(id),
  })

  const statusMutation = useMutation({
    mutationFn: async (action: 'suspend' | 'activate') =>
      api.patch(`/platform/merchants/${id}/${action}`),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['merchant', id] })
      void queryClient.invalidateQueries({ queryKey: ['merchants'] })
    },
  })

  if (isLoading) return <p className="text-slate-500">Loading merchant...</p>
  if (error || !data) return <p className="text-red-600">Failed to load merchant</p>

  const { merchant, usage } = data
  const isSuspended = merchant.status === 'suspended'

  const handleToggle = () => {
    const action = isSuspended ? 'activate' : 'suspend'
    if (window.confirm(`${isSuspended ? 'Activate' : 'Suspend'} "${merchant.name}"?`)) {
      statusMutation.mutate(action)
    }
  }

  return (
    <div>
      <Link to="/" className="text-sm text-indigo-600 hover:underline">
        &larr; Back to merchants
      </Link>

      <div className="mt-3 mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="flex items-center gap-3 text-2xl font-bold text-slate-900">
            {merchant.name}
            <StatusBadge status={merchant.status} />
          </h1>
          <p className="text-sm text-slate-500">
            {merchant.slug}
            {merchant.email ? ` · ${merchant.email}` : ''}
            {merchant.phone ? ` · ${merchant.phone}` : ''}
          </p>
        </div>
        <button
          type="button"
          onClick={handleToggle}
          disabled={statusMutation.isPending}
          className={`rounded-lg px-4 py-2 text-sm font-semibold text-white disabled:opacity-60 ${
            isSuspended ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-red-600 hover:bg-red-700'
          }`}
        >
          {statusMutation.isPending ? 'Working...' : isSuspended ? 'Activate' : 'Suspend'}
        </button>
      </div>

      <div className="grid gap-4 md:grid-cols-3">
        {[
          { label: 'Products', value: usage.products },
          { label: 'Orders', value: usage.orders },
          { label: 'Funnel pages', value: usage.funnel_pages },
        ].map((stat) => (
          <div key={stat.label} className="rounded-xl border border-slate-200 bg-white p-4">
            <p className="text-xs font-medium text-slate-500 uppercase">{stat.label}</p>
            <p className="mt-1 text-2xl font-bold text-slate-900">{stat.value}</p>
          </div>
        ))}
      </div>

      <div className="mt-6 grid gap-6 lg:grid-cols-2">
        <section className="rounded-xl border border-slate-200 bg-white p-4">
          <h2 className="font-semibold text-slate-900">Subscription</h2>
          {merchant.subscription ? (
            <dl className="mt-3 space-y-2 text-sm">
              <div className="flex justify-between">
                <dt className="text-slate-500">Plan</dt>
                <dd className="font-medium">{merchant.subscription.plan?.name ?? '—'}</dd>
              </div>
              <div className="flex justify-between">
                <dt className="text-slate-500">Price</dt>
                <dd className="font-medium">
                  {merchant.subscription.plan
                    ? `${formatPrice(merchant.subscription.plan.price_minor, merchant.subscription.plan.currency)} / ${merchant.subscription.plan.interval}`
                    : '—'}
                </dd>
              </div>
              <div className="flex justify-between">
                <dt className="text-slate-500">Status</dt>
                <dd className="font-medium capitalize">{merchant.subscription.status}</dd>
              </div>
            </dl>
          ) : (
            <p className="mt-3 text-sm text-slate-500">No subscription</p>
          )}
        </section>

        <section className="rounded-xl border border-slate-200 bg-white p-4">
          <h2 className="font-semibold text-slate-900">Team</h2>
          <ul className="mt-3 space-y-2 text-sm">
            {merchant.users?.map((user) => (
              <li key={user.id} className="flex justify-between">
                <span className="font-medium text-slate-900">{user.name}</span>
                <span className="text-slate-500">{user.email}</span>
              </li>
            ))}
            {(merchant.users?.length ?? 0) === 0 && (
              <li className="text-slate-500">No users</li>
            )}
          </ul>
        </section>
      </div>

      <section className="mt-6 rounded-xl border border-slate-200 bg-white p-4">
        <h2 className="font-semibold text-slate-900">Stores</h2>
        <table className="mt-3 min-w-full text-sm">
          <thead className="text-left text-slate-500">
            <tr>
              <th className="py-2 font-medium">Store</th>
              <th className="py-2 font-medium">Status</th>
              <th className="py-2 font-medium">Domains</th>
            </tr>
          </thead>
          <tbody>
            {merchant.stores?.map((store) => (
              <tr key={store.id} className="border-t border-slate-100">
                <td className="py-2">
                  <p className="font-medium text-slate-900">{store.name}</p>
                  <p className="text-xs text-slate-400">{store.slug}</p>
                </td>
                <td className="py-2 capitalize">{store.status ?? '—'}</td>
                <td className="py-2">{store.domains?.join(', ') || '—'}</td>
              </tr>
            ))}
          </tbody>
        </table>
        {(merchant.stores?.length ?? 0) === 0 && (
          <p className="mt-3 text-sm text-slate-500">No stores</p>
        )}
      </section>
    </div>
  )
}
