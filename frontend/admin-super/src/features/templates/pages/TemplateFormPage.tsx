import { type FormEvent, useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { useMutation, useQuery } from '@tanstack/react-query'
import { isAxiosError } from 'axios'
import { api } from '../../../shared/lib/api'
import type { ApiResponse, PageTemplate } from '../../../shared/types/platform'

const inputClass =
  'mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500'

export default function TemplateFormPage() {
  const { id } = useParams()
  const navigate = useNavigate()
  const isEdit = Boolean(id)

  const [form, setForm] = useState({
    key: '',
    name: '',
    category: 'single_product_cod',
    description: '',
    sort_order: '0',
  })
  const [schemaText, setSchemaText] = useState('')
  const [jsonError, setJsonError] = useState('')
  const [serverErrors, setServerErrors] = useState<string[]>([])

  const { data: templates } = useQuery({
    queryKey: ['templates'],
    queryFn: async () => {
      const { data: res } =
        await api.get<ApiResponse<{ templates: PageTemplate[] }>>('/platform/templates')
      return res.data.templates
    },
    enabled: isEdit,
  })

  const template = templates?.find((t) => t.id === Number(id))

  useEffect(() => {
    if (template) {
      setForm({
        key: template.key,
        name: template.name,
        category: template.category,
        description: template.description ?? '',
        sort_order: String(template.sort_order),
      })
      setSchemaText(JSON.stringify(template.schema, null, 2))
    }
  }, [template])

  const saveMutation = useMutation({
    mutationFn: async (schema: Record<string, unknown>) => {
      const payload = {
        key: form.key,
        name: form.name,
        category: form.category,
        description: form.description || null,
        sort_order: Number(form.sort_order),
        schema,
      }
      if (isEdit) {
        return api.patch(`/platform/templates/${id}`, payload)
      }
      return api.post('/platform/templates', payload)
    },
    onSuccess: () => navigate('/templates'),
    onError: (err) => {
      if (isAxiosError(err) && err.response?.data?.errors) {
        const errors = err.response.data.errors as Record<string, string[]>
        setServerErrors(Object.values(errors).flat())
      } else {
        setServerErrors(['Failed to save template'])
      }
    },
  })

  const handleSubmit = (e: FormEvent) => {
    e.preventDefault()
    setJsonError('')
    setServerErrors([])

    let parsed: unknown
    try {
      parsed = JSON.parse(schemaText)
    } catch {
      setJsonError('Schema is not valid JSON')
      return
    }

    if (typeof parsed !== 'object' || parsed === null || Array.isArray(parsed)) {
      setJsonError('Schema must be a JSON object')
      return
    }

    saveMutation.mutate(parsed as Record<string, unknown>)
  }

  const set = (key: keyof typeof form) => (e: { target: { value: string } }) =>
    setForm((prev) => ({ ...prev, [key]: e.target.value }))

  return (
    <div className="max-w-3xl">
      <Link to="/templates" className="text-sm text-indigo-600 hover:underline">
        &larr; Back to templates
      </Link>
      <h1 className="mt-3 text-2xl font-bold text-slate-900">
        {isEdit ? 'Edit Template' : 'New Template'}
      </h1>
      <p className="text-sm text-slate-500">
        The schema JSON is validated server-side against the page document contract
      </p>

      <form onSubmit={handleSubmit} className="mt-6 space-y-6">
        {serverErrors.length > 0 && (
          <div className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600">
            {serverErrors.map((message) => (
              <p key={message}>{message}</p>
            ))}
          </div>
        )}

        <section className="rounded-xl border border-slate-200 bg-white p-4">
          <div className="grid gap-4 sm:grid-cols-2">
            <label className="block text-sm font-medium text-slate-700">
              Key *
              <input
                value={form.key}
                onChange={set('key')}
                pattern="[a-z0-9_]+"
                placeholder="lp_cod_03"
                className={inputClass}
                required
              />
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Name *
              <input value={form.name} onChange={set('name')} className={inputClass} required />
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Category
              <select value={form.category} onChange={set('category')} className={inputClass}>
                <option value="single_product_cod">Single product COD</option>
                <option value="single_product_checkout">Single product checkout</option>
                <option value="catalog">Catalog</option>
                <option value="lead">Lead</option>
              </select>
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Sort order
              <input
                type="number"
                min="0"
                value={form.sort_order}
                onChange={set('sort_order')}
                className={inputClass}
              />
            </label>
          </div>
          <label className="mt-4 block text-sm font-medium text-slate-700">
            Description
            <textarea
              value={form.description}
              onChange={set('description')}
              rows={2}
              className={inputClass}
            />
          </label>
        </section>

        <section className="rounded-xl border border-slate-200 bg-white p-4">
          <label className="block text-sm font-medium text-slate-700">
            Schema JSON *
            <textarea
              value={schemaText}
              onChange={(e) => setSchemaText(e.target.value)}
              rows={20}
              spellCheck={false}
              placeholder='{"pageType": "single_product_cod", "theme": {...}, "seo": {...}, "settings": {...}, "sections": [...]}'
              className={`${inputClass} font-mono text-xs`}
              required
            />
          </label>
          {jsonError && <p className="mt-2 text-sm text-red-600">{jsonError}</p>}
        </section>

        <button
          type="submit"
          disabled={saveMutation.isPending}
          className="rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60"
        >
          {saveMutation.isPending ? 'Saving...' : 'Save Template'}
        </button>
      </form>
    </div>
  )
}
