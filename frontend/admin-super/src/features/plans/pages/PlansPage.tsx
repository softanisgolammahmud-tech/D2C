import { type FormEvent, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { isAxiosError } from 'axios'
import { api, formatPrice, toMinor } from '../../../shared/lib/api'
import type { ApiResponse, Plan } from '../../../shared/types/platform'

const inputClass =
  'mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500'

interface PlanFormState {
  name: string
  slug: string
  price: string
  interval: string
  is_active: boolean
}

const emptyForm: PlanFormState = { name: '', slug: '', price: '0', interval: 'monthly', is_active: true }

export default function PlansPage() {
  const queryClient = useQueryClient()
  const [editing, setEditing] = useState<Plan | null>(null)
  const [showForm, setShowForm] = useState(false)
  const [form, setForm] = useState<PlanFormState>(emptyForm)
  const [formError, setFormError] = useState('')

  const { data: plans, isLoading, error } = useQuery({
    queryKey: ['plans'],
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<{ plans: Plan[] }>>('/platform/plans')
      return res.data.plans
    },
  })

  const saveMutation = useMutation({
    mutationFn: async () => {
      const payload = {
        name: form.name,
        slug: form.slug,
        price_minor: toMinor(form.price),
        interval: form.interval,
        is_active: form.is_active,
      }
      if (editing) {
        return api.patch(`/platform/plans/${editing.id}`, payload)
      }
      return api.post('/platform/plans', payload)
    },
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['plans'] })
      closeForm()
    },
    onError: (err) => {
      if (isAxiosError(err) && err.response?.data?.message) {
        setFormError(String(err.response.data.message))
      } else {
        setFormError('Failed to save plan')
      }
    },
  })

  const openCreate = () => {
    setEditing(null)
    setForm(emptyForm)
    setFormError('')
    setShowForm(true)
  }

  const openEdit = (plan: Plan) => {
    setEditing(plan)
    setForm({
      name: plan.name,
      slug: plan.slug,
      price: String(plan.price_minor / 100),
      interval: plan.interval,
      is_active: plan.is_active,
    })
    setFormError('')
    setShowForm(true)
  }

  const closeForm = () => {
    setShowForm(false)
    setEditing(null)
    setForm(emptyForm)
    setFormError('')
  }

  const handleSubmit = (e: FormEvent) => {
    e.preventDefault()
    setFormError('')
    saveMutation.mutate()
  }

  return (
    <div>
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Plans</h1>
          <p className="text-sm text-slate-500">Subscription tiers offered to merchants</p>
        </div>
        <button
          type="button"
          onClick={openCreate}
          className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
        >
          + New Plan
        </button>
      </div>

      {isLoading && <p className="text-slate-500">Loading plans...</p>}
      {error && <p className="text-red-600">Failed to load plans</p>}

      {showForm && (
        <form
          onSubmit={handleSubmit}
          className="mb-6 rounded-xl border border-indigo-200 bg-white p-4"
        >
          <h2 className="font-semibold text-slate-900">{editing ? `Edit ${editing.name}` : 'New plan'}</h2>

          {formError && (
            <p className="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600">{formError}</p>
          )}

          <div className="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <label className="block text-sm font-medium text-slate-700">
              Name *
              <input
                value={form.name}
                onChange={(e) => setForm((p) => ({ ...p, name: e.target.value }))}
                className={inputClass}
                required
              />
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Slug *
              <input
                value={form.slug}
                onChange={(e) => setForm((p) => ({ ...p, slug: e.target.value }))}
                pattern="[a-z0-9]+(-[a-z0-9]+)*"
                className={inputClass}
                required
              />
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Price (BDT) *
              <input
                type="number"
                min="0"
                step="0.01"
                value={form.price}
                onChange={(e) => setForm((p) => ({ ...p, price: e.target.value }))}
                className={inputClass}
                required
              />
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Interval
              <select
                value={form.interval}
                onChange={(e) => setForm((p) => ({ ...p, interval: e.target.value }))}
                className={inputClass}
              >
                <option value="monthly">Monthly</option>
                <option value="yearly">Yearly</option>
              </select>
            </label>
          </div>

          <label className="mt-4 flex items-center gap-2 text-sm font-medium text-slate-700">
            <input
              type="checkbox"
              checked={form.is_active}
              onChange={(e) => setForm((p) => ({ ...p, is_active: e.target.checked }))}
            />
            Active (available for new merchants)
          </label>

          <div className="mt-4 flex gap-3">
            <button
              type="submit"
              disabled={saveMutation.isPending}
              className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60"
            >
              {saveMutation.isPending ? 'Saving...' : 'Save Plan'}
            </button>
            <button
              type="button"
              onClick={closeForm}
              className="rounded-lg px-4 py-2 text-sm text-slate-600 hover:bg-slate-100"
            >
              Cancel
            </button>
          </div>
        </form>
      )}

      <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table className="min-w-full text-sm">
          <thead className="bg-slate-50 text-left text-slate-500">
            <tr>
              <th className="px-4 py-3 font-medium">Plan</th>
              <th className="px-4 py-3 font-medium">Price</th>
              <th className="px-4 py-3 font-medium">Interval</th>
              <th className="px-4 py-3 font-medium">Subscribers</th>
              <th className="px-4 py-3 font-medium">Status</th>
              <th className="px-4 py-3 font-medium" />
            </tr>
          </thead>
          <tbody>
            {plans?.map((plan) => (
              <tr key={plan.id} className="border-t border-slate-100">
                <td className="px-4 py-3">
                  <p className="font-medium text-slate-900">{plan.name}</p>
                  <p className="text-xs text-slate-400">{plan.slug}</p>
                </td>
                <td className="px-4 py-3">{formatPrice(plan.price_minor, plan.currency)}</td>
                <td className="px-4 py-3 capitalize">{plan.interval}</td>
                <td className="px-4 py-3">{plan.subscriptions_count ?? 0}</td>
                <td className="px-4 py-3">
                  <span
                    className={`rounded-full px-2 py-1 text-xs font-medium ${
                      plan.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'
                    }`}
                  >
                    {plan.is_active ? 'Active' : 'Inactive'}
                  </span>
                </td>
                <td className="px-4 py-3 text-right">
                  <button
                    type="button"
                    onClick={() => openEdit(plan)}
                    className="text-indigo-600 hover:underline"
                  >
                    Edit
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        {plans?.length === 0 && (
          <p className="p-8 text-center text-slate-500">No plans yet. Create the first plan.</p>
        )}
      </div>
    </div>
  )
}
