import { type FormEvent, useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { api, toMinor } from '../../../shared/lib/api'
import type { ApiResponse, ShippingZone } from '../../../shared/types/modules'

export default function ShippingZoneFormPage() {
  const { id } = useParams()
  const isEdit = Boolean(id)
  const navigate = useNavigate()
  const queryClient = useQueryClient()

  const [name, setName] = useState('')
  const [districtsText, setDistrictsText] = useState('')
  const [fee, setFee] = useState('')
  const [isDefault, setIsDefault] = useState(false)
  const [isActive, setIsActive] = useState(true)
  const [error, setError] = useState('')

  const { data: zone } = useQuery({
    queryKey: ['shipping-zone', id],
    enabled: isEdit,
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<ShippingZone>>(`/merchant/shipping/zones/${id}`)
      return res.data
    },
  })

  useEffect(() => {
    if (!zone) return
    setName(zone.name)
    setDistrictsText(zone.districts.join('\n'))
    setFee(String(zone.fee_minor / 100))
    setIsDefault(zone.is_default)
    setIsActive(zone.is_active)
  }, [zone])

  const saveMutation = useMutation({
    mutationFn: async () => {
      const districts = districtsText
        .split(/[\n,]+/)
        .map((d) => d.trim())
        .filter(Boolean)
      const payload = {
        name,
        districts,
        fee_minor: toMinor(fee),
        is_default: isDefault,
        is_active: isActive,
      }
      if (isEdit) return api.put(`/merchant/shipping/zones/${id}`, payload)
      return api.post('/merchant/shipping/zones', payload)
    },
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['shipping-zones'] })
      navigate('/shipping')
    },
    onError: () => setError('Failed to save zone'),
  })

  return (
    <div className="max-w-lg">
      <Link to="/shipping" className="text-sm text-red-600 hover:underline">
        ← Back to shipping
      </Link>
      <h1 className="mt-2 text-2xl font-bold">{isEdit ? 'Edit zone' : 'New shipping zone'}</h1>

      <form
        onSubmit={(e: FormEvent) => {
          e.preventDefault()
          saveMutation.mutate()
        }}
        className="mt-6 space-y-4"
      >
        <div>
          <label className="mb-1 block text-sm font-medium">Zone name</label>
          <input
            required
            value={name}
            onChange={(e) => setName(e.target.value)}
            className="w-full rounded-lg border border-slate-300 px-3 py-2"
          />
        </div>
        <div>
          <label className="mb-1 block text-sm font-medium">Districts (one per line)</label>
          <textarea
            rows={4}
            value={districtsText}
            onChange={(e) => setDistrictsText(e.target.value)}
            placeholder="Dhaka&#10;Chittagong"
            className="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm"
          />
          <p className="mt-1 text-xs text-slate-500">Leave empty for the default catch-all zone</p>
        </div>
        <div>
          <label className="mb-1 block text-sm font-medium">Delivery fee (BDT)</label>
          <input
            required
            type="number"
            min="0"
            value={fee}
            onChange={(e) => setFee(e.target.value)}
            className="w-full rounded-lg border border-slate-300 px-3 py-2"
          />
        </div>
        <label className="flex items-center gap-2 text-sm">
          <input type="checkbox" checked={isDefault} onChange={(e) => setIsDefault(e.target.checked)} />
          Default zone (fallback for unmatched districts)
        </label>
        <label className="flex items-center gap-2 text-sm">
          <input type="checkbox" checked={isActive} onChange={(e) => setIsActive(e.target.checked)} />
          Active
        </label>
        {error && <p className="text-sm text-red-600">{error}</p>}
        <button
          type="submit"
          disabled={saveMutation.isPending}
          className="rounded-lg bg-red-600 px-4 py-2 font-semibold text-white hover:bg-red-700 disabled:opacity-60"
        >
          {saveMutation.isPending ? 'Saving…' : 'Save zone'}
        </button>
      </form>
    </div>
  )
}
