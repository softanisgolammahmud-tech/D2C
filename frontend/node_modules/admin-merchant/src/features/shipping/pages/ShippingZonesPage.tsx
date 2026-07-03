import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, formatPrice } from '../../../shared/lib/api'

interface Zone {
  id: number
  name: string
  districts: string[]
  fee_minor: number
  is_default: boolean
  is_active: boolean
}

export default function ShippingZonesPage() {
  const queryClient = useQueryClient()
  const [form, setForm] = useState({ name: '', districts: '', fee: '60', is_default: false })

  const { data, isLoading } = useQuery({
    queryKey: ['shipping-zones'],
    queryFn: async () => {
      const { data: res } = await api.get<{ data: { zones: Zone[] } }>('/merchant/shipping/zones')
      return res.data.zones
    },
  })

  const createMutation = useMutation({
    mutationFn: async () =>
      api.post('/merchant/shipping/zones', {
        name: form.name,
        districts: form.districts.split(',').map((d) => d.trim()).filter(Boolean),
        fee_minor: Math.round(Number(form.fee) * 100),
        is_default: form.is_default,
        is_active: true,
      }),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['shipping-zones'] })
      setForm({ name: '', districts: '', fee: '60', is_default: false })
    },
  })

  return (
    <div>
      <h1 className="mb-6 text-2xl font-bold text-slate-900">Shipping zones</h1>

      <form
        className="mb-6 space-y-2 rounded-xl border border-slate-200 bg-white p-4"
        onSubmit={(e) => {
          e.preventDefault()
          createMutation.mutate()
        }}
      >
        <input
          className="w-full rounded border px-3 py-2 text-sm"
          placeholder="Zone name"
          value={form.name}
          onChange={(e) => setForm({ ...form, name: e.target.value })}
          required
        />
        <input
          className="w-full rounded border px-3 py-2 text-sm"
          placeholder="Districts (comma-separated)"
          value={form.districts}
          onChange={(e) => setForm({ ...form, districts: e.target.value })}
        />
        <div className="flex gap-2">
          <input
            className="rounded border px-3 py-2 text-sm"
            placeholder="Fee BDT"
            value={form.fee}
            onChange={(e) => setForm({ ...form, fee: e.target.value })}
          />
          <label className="flex items-center gap-2 text-sm">
            <input
              type="checkbox"
              checked={form.is_default}
              onChange={(e) => setForm({ ...form, is_default: e.target.checked })}
            />
            Default zone
          </label>
          <button type="submit" className="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">
            Add zone
          </button>
        </div>
      </form>

      {isLoading && <p className="text-slate-500">Loading...</p>}
      <ul className="space-y-2">
        {data?.map((z) => (
          <li key={z.id} className="rounded-xl border border-slate-200 bg-white p-4 text-sm">
            <p className="font-medium">
              {z.name} {z.is_default && <span className="text-xs text-slate-400">(default)</span>}
            </p>
            <p className="text-slate-500">{formatPrice(z.fee_minor)} — {z.districts.join(', ') || 'All unmatched'}</p>
          </li>
        ))}
      </ul>
    </div>
  )
}
