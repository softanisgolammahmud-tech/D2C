import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../../shared/lib/api'

interface Coupon {
  id: number
  code: string
  type: 'percent' | 'fixed'
  value: number
  min_order_minor: number
  max_uses: number | null
  used_count: number
  is_active: boolean
}

export default function CouponsPage() {
  const queryClient = useQueryClient()
  const [form, setForm] = useState({ code: '', type: 'percent', value: '10', min_order_minor: '0' })

  const { data, isLoading } = useQuery({
    queryKey: ['coupons'],
    queryFn: async () => {
      const { data: res } = await api.get<{ data: { coupons: Coupon[] } }>('/merchant/coupons')
      return res.data.coupons
    },
  })

  const createMutation = useMutation({
    mutationFn: async () =>
      api.post('/merchant/coupons', {
        code: form.code,
        type: form.type,
        value: form.type === 'percent' ? Number(form.value) : Number(form.value) * 100,
        min_order_minor: Number(form.min_order_minor) * 100,
        is_active: true,
      }),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['coupons'] })
      setForm({ code: '', type: 'percent', value: '10', min_order_minor: '0' })
    },
  })

  const deleteMutation = useMutation({
    mutationFn: async (id: number) => api.delete(`/merchant/coupons/${id}`),
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: ['coupons'] }),
  })

  return (
    <div>
      <h1 className="mb-6 text-2xl font-bold text-slate-900">Coupons</h1>

      <form
        className="mb-6 flex flex-wrap gap-2 rounded-xl border border-slate-200 bg-white p-4"
        onSubmit={(e) => {
          e.preventDefault()
          createMutation.mutate()
        }}
      >
        <input
          className="rounded border px-3 py-2 text-sm"
          placeholder="Code"
          value={form.code}
          onChange={(e) => setForm({ ...form, code: e.target.value })}
          required
        />
        <select
          className="rounded border px-3 py-2 text-sm"
          value={form.type}
          onChange={(e) => setForm({ ...form, type: e.target.value })}
        >
          <option value="percent">Percent</option>
          <option value="fixed">Fixed (BDT)</option>
        </select>
        <input
          className="w-24 rounded border px-3 py-2 text-sm"
          placeholder="Value"
          value={form.value}
          onChange={(e) => setForm({ ...form, value: e.target.value })}
          required
        />
        <button type="submit" className="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">
          Add coupon
        </button>
      </form>

      {isLoading && <p className="text-slate-500">Loading...</p>}
      <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table className="min-w-full text-sm">
          <thead className="bg-slate-50 text-left text-slate-500">
            <tr>
              <th className="px-4 py-3">Code</th>
              <th className="px-4 py-3">Type</th>
              <th className="px-4 py-3">Uses</th>
              <th className="px-4 py-3" />
            </tr>
          </thead>
          <tbody>
            {data?.map((c) => (
              <tr key={c.id} className="border-t border-slate-100">
                <td className="px-4 py-3 font-medium">{c.code}</td>
                <td className="px-4 py-3 capitalize">
                  {c.type} ({c.type === 'percent' ? `${c.value}%` : `৳${c.value / 100}`})
                </td>
                <td className="px-4 py-3">
                  {c.used_count}
                  {c.max_uses != null ? ` / ${c.max_uses}` : ''}
                </td>
                <td className="px-4 py-3 text-right">
                  <button
                    type="button"
                    className="text-red-600 hover:underline"
                    onClick={() => deleteMutation.mutate(c.id)}
                  >
                    Delete
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  )
}
