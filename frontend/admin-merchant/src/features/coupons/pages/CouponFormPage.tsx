import { type FormEvent, type ReactNode, useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { api, toMinor } from '../../../shared/lib/api'
import type { ApiResponse, Coupon, CouponType } from '../../../shared/types/modules'

export default function CouponFormPage() {
  const { id } = useParams()
  const isEdit = Boolean(id)
  const navigate = useNavigate()
  const queryClient = useQueryClient()

  const [code, setCode] = useState('')
  const [type, setType] = useState<CouponType>('percent')
  const [value, setValue] = useState('')
  const [minOrder, setMinOrder] = useState('')
  const [maxUses, setMaxUses] = useState('')
  const [isActive, setIsActive] = useState(true)
  const [error, setError] = useState('')

  const { data: coupon } = useQuery({
    queryKey: ['coupon', id],
    enabled: isEdit,
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<Coupon>>(`/merchant/coupons/${id}`)
      return res.data
    },
  })

  useEffect(() => {
    if (!coupon) return
    setCode(coupon.code)
    setType(coupon.type)
    setValue(coupon.type === 'percent' ? String(coupon.value) : String(coupon.value / 100))
    setMinOrder(coupon.min_order_minor ? String(coupon.min_order_minor / 100) : '')
    setMaxUses(coupon.max_uses != null ? String(coupon.max_uses) : '')
    setIsActive(coupon.is_active)
  }, [coupon])

  const saveMutation = useMutation({
    mutationFn: async () => {
      const payload = {
        code: code.toUpperCase(),
        type,
        value: type === 'percent' ? parseInt(value, 10) : toMinor(value),
        min_order_minor: minOrder ? toMinor(minOrder) : 0,
        max_uses: maxUses ? parseInt(maxUses, 10) : null,
        is_active: isActive,
      }
      if (isEdit) return api.put(`/merchant/coupons/${id}`, payload)
      return api.post('/merchant/coupons', payload)
    },
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['coupons'] })
      navigate('/coupons')
    },
    onError: () => setError('Failed to save coupon'),
  })

  const handleSubmit = (e: FormEvent) => {
    e.preventDefault()
    saveMutation.mutate()
  }

  return (
    <div className="max-w-lg">
      <Link to="/coupons" className="text-sm text-red-600 hover:underline">
        ← Back to coupons
      </Link>
      <h1 className="mt-2 text-2xl font-bold">{isEdit ? 'Edit coupon' : 'New coupon'}</h1>

      <form onSubmit={handleSubmit} className="mt-6 space-y-4">
        <Field label="Code">
          <input
            required
            value={code}
            onChange={(e) => setCode(e.target.value)}
            className="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono uppercase"
          />
        </Field>
        <Field label="Type">
          <select
            value={type}
            onChange={(e) => setType(e.target.value as CouponType)}
            className="w-full rounded-lg border border-slate-300 px-3 py-2"
          >
            <option value="percent">Percent off</option>
            <option value="fixed">Fixed amount (BDT)</option>
          </select>
        </Field>
        <Field label={type === 'percent' ? 'Percent (1–100)' : 'Amount (BDT)'}>
          <input
            required
            type="number"
            min="1"
            value={value}
            onChange={(e) => setValue(e.target.value)}
            className="w-full rounded-lg border border-slate-300 px-3 py-2"
          />
        </Field>
        <Field label="Minimum order (BDT, optional)">
          <input
            type="number"
            min="0"
            value={minOrder}
            onChange={(e) => setMinOrder(e.target.value)}
            className="w-full rounded-lg border border-slate-300 px-3 py-2"
          />
        </Field>
        <Field label="Max uses (optional)">
          <input
            type="number"
            min="1"
            value={maxUses}
            onChange={(e) => setMaxUses(e.target.value)}
            className="w-full rounded-lg border border-slate-300 px-3 py-2"
          />
        </Field>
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
          {saveMutation.isPending ? 'Saving…' : 'Save coupon'}
        </button>
      </form>
    </div>
  )
}

function Field({ label, children }: { label: string; children: ReactNode }) {
  return (
    <div>
      <label className="mb-1 block text-sm font-medium text-slate-700">{label}</label>
      {children}
    </div>
  )
}
