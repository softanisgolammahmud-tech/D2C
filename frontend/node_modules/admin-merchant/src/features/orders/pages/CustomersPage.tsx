import { useQuery } from '@tanstack/react-query'
import { api } from '../../../shared/lib/api'
import type { ApiResponse, PaginatedCustomers } from '../../../shared/types/orders'

export default function CustomersPage() {
  const { data, isLoading, error } = useQuery({
    queryKey: ['customers'],
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<PaginatedCustomers>>('/merchant/customers')
      return res.data
    },
  })

  return (
    <div>
      <div className="mb-6">
        <h1 className="text-2xl font-bold text-slate-900">Customers</h1>
        <p className="text-sm text-slate-500">People who ordered from your store</p>
      </div>

      {isLoading && <p className="text-slate-500">Loading customers...</p>}
      {error && <p className="text-red-600">Failed to load customers</p>}

      <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table className="min-w-full text-sm">
          <thead className="bg-slate-50 text-left text-slate-500">
            <tr>
              <th className="px-4 py-3 font-medium">Name</th>
              <th className="px-4 py-3 font-medium">Phone</th>
              <th className="px-4 py-3 font-medium">Location</th>
              <th className="px-4 py-3 font-medium">Orders</th>
            </tr>
          </thead>
          <tbody>
            {data?.customers.map((customer) => (
              <tr key={customer.id} className="border-t border-slate-100">
                <td className="px-4 py-3 font-medium">{customer.name}</td>
                <td className="px-4 py-3">{customer.phone}</td>
                <td className="px-4 py-3 text-slate-500">
                  {[customer.area, customer.city].filter(Boolean).join(', ') || '—'}
                </td>
                <td className="px-4 py-3">{customer.orders_count ?? 0}</td>
              </tr>
            ))}
          </tbody>
        </table>
        {data?.customers.length === 0 && (
          <p className="p-8 text-center text-slate-500">No customers yet.</p>
        )}
      </div>
    </div>
  )
}
