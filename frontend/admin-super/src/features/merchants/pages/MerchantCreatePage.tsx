import { type FormEvent, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useMutation, useQuery } from '@tanstack/react-query'
import { isAxiosError } from 'axios'
import { api } from '../../../shared/lib/api'
import type { ApiResponse, Merchant, Plan } from '../../../shared/types/platform'

const inputClass =
  'mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500'

export default function MerchantCreatePage() {
  const navigate = useNavigate()
  const [form, setForm] = useState({
    name: '',
    email: '',
    phone: '',
    owner_name: '',
    owner_email: '',
    owner_password: '',
    plan_id: '',
    store_name: '',
    domain: '',
  })
  const [errors, setErrors] = useState<Record<string, string[]>>({})

  const { data: plans } = useQuery({
    queryKey: ['plans'],
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<{ plans: Plan[] }>>('/platform/plans')
      return res.data.plans
    },
  })

  const createMutation = useMutation({
    mutationFn: async () => {
      const payload: Record<string, unknown> = {
        name: form.name,
        owner_name: form.owner_name,
        owner_email: form.owner_email,
        owner_password: form.owner_password,
        plan_id: Number(form.plan_id),
      }
      if (form.email) payload.email = form.email
      if (form.phone) payload.phone = form.phone
      if (form.store_name) payload.store_name = form.store_name
      if (form.domain) payload.domain = form.domain

      const { data: res } = await api.post<ApiResponse<Merchant>>('/platform/merchants', payload)
      return res.data
    },
    onSuccess: (merchant) => navigate(`/merchants/${merchant.id}`),
    onError: (err) => {
      if (isAxiosError(err) && err.response?.data?.errors) {
        setErrors(err.response.data.errors as Record<string, string[]>)
      }
    },
  })

  const handleSubmit = (e: FormEvent) => {
    e.preventDefault()
    setErrors({})
    createMutation.mutate()
  }

  const set = (key: keyof typeof form) => (e: { target: { value: string } }) =>
    setForm((prev) => ({ ...prev, [key]: e.target.value }))

  const fieldError = (key: string) =>
    errors[key]?.[0] ? <p className="mt-1 text-xs text-red-600">{errors[key]?.[0]}</p> : null

  return (
    <div className="max-w-2xl">
      <Link to="/" className="text-sm text-indigo-600 hover:underline">
        &larr; Back to merchants
      </Link>
      <h1 className="mt-3 text-2xl font-bold text-slate-900">New Merchant</h1>
      <p className="text-sm text-slate-500">
        Provisions the merchant, owner account, subscription and default store
      </p>

      <form onSubmit={handleSubmit} className="mt-6 space-y-6">
        <section className="rounded-xl border border-slate-200 bg-white p-4">
          <h2 className="font-semibold text-slate-900">Business</h2>
          <div className="mt-3 grid gap-4 sm:grid-cols-2">
            <label className="block text-sm font-medium text-slate-700">
              Name *
              <input value={form.name} onChange={set('name')} className={inputClass} required />
              {fieldError('name')}
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Business email
              <input type="email" value={form.email} onChange={set('email')} className={inputClass} />
              {fieldError('email')}
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Phone
              <input value={form.phone} onChange={set('phone')} className={inputClass} />
              {fieldError('phone')}
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Plan *
              <select value={form.plan_id} onChange={set('plan_id')} className={inputClass} required>
                <option value="">Select plan...</option>
                {plans?.map((plan) => (
                  <option key={plan.id} value={plan.id}>
                    {plan.name}
                  </option>
                ))}
              </select>
              {fieldError('plan_id')}
            </label>
          </div>
        </section>

        <section className="rounded-xl border border-slate-200 bg-white p-4">
          <h2 className="font-semibold text-slate-900">Owner account</h2>
          <div className="mt-3 grid gap-4 sm:grid-cols-2">
            <label className="block text-sm font-medium text-slate-700">
              Owner name *
              <input value={form.owner_name} onChange={set('owner_name')} className={inputClass} required />
              {fieldError('owner_name')}
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Owner email *
              <input
                type="email"
                value={form.owner_email}
                onChange={set('owner_email')}
                className={inputClass}
                required
              />
              {fieldError('owner_email')}
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Password *
              <input
                type="password"
                value={form.owner_password}
                onChange={set('owner_password')}
                className={inputClass}
                minLength={8}
                required
              />
              {fieldError('owner_password')}
            </label>
          </div>
        </section>

        <section className="rounded-xl border border-slate-200 bg-white p-4">
          <h2 className="font-semibold text-slate-900">Default store</h2>
          <div className="mt-3 grid gap-4 sm:grid-cols-2">
            <label className="block text-sm font-medium text-slate-700">
              Store name
              <input
                value={form.store_name}
                onChange={set('store_name')}
                placeholder="Defaults to merchant name"
                className={inputClass}
              />
              {fieldError('store_name')}
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Domain
              <input
                value={form.domain}
                onChange={set('domain')}
                placeholder="e.g. shop.localhost"
                className={inputClass}
              />
              {fieldError('domain')}
            </label>
          </div>
        </section>

        <button
          type="submit"
          disabled={createMutation.isPending}
          className="rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60"
        >
          {createMutation.isPending ? 'Creating...' : 'Create Merchant'}
        </button>
      </form>
    </div>
  )
}
