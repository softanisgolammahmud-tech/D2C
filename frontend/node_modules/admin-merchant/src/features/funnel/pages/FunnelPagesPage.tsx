import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../../shared/lib/api'
import type { ApiResponse } from '../../../shared/types/catalog'
import type { FunnelPage, PageTemplate, PaginatedFunnelPages } from '../../../shared/types/funnel'

const statusBadge: Record<string, string> = {
  draft: 'bg-slate-100 text-slate-600',
  published: 'bg-emerald-100 text-emerald-700',
  archived: 'bg-amber-100 text-amber-700',
}

export default function FunnelPagesPage() {
  const queryClient = useQueryClient()
  const [showCreate, setShowCreate] = useState(false)
  const [name, setName] = useState('')
  const [templateKey, setTemplateKey] = useState<string | null>(null)

  const { data, isLoading, error } = useQuery({
    queryKey: ['funnel-pages'],
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<PaginatedFunnelPages>>('/merchant/funnel-pages')
      return res.data
    },
  })

  const { data: templates } = useQuery({
    queryKey: ['funnel-templates'],
    queryFn: async () => {
      const { data: res } =
        await api.get<ApiResponse<{ templates: PageTemplate[] }>>('/merchant/funnel-templates')
      return res.data.templates
    },
  })

  const invalidate = () => void queryClient.invalidateQueries({ queryKey: ['funnel-pages'] })

  const createMutation = useMutation({
    mutationFn: async () => {
      const { data: res } = await api.post<ApiResponse<FunnelPage>>('/merchant/funnel-pages', {
        name,
        template_key: templateKey,
      })
      return res.data
    },
    onSuccess: () => {
      invalidate()
      setShowCreate(false)
      setName('')
      setTemplateKey(null)
    },
  })

  const deleteMutation = useMutation({
    mutationFn: async (id: number) => api.delete(`/merchant/funnel-pages/${id}`),
    onSuccess: invalidate,
  })

  const publishMutation = useMutation({
    mutationFn: async (id: number) => api.post(`/merchant/funnel-pages/${id}/publish`),
    onSuccess: invalidate,
  })

  const handleDelete = (page: FunnelPage) => {
    if (window.confirm(`Delete "${page.name}"? This cannot be undone.`)) {
      deleteMutation.mutate(page.id)
    }
  }

  return (
    <div>
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Funnel Pages</h1>
          <p className="text-sm text-slate-500">Landing pages for your ad campaigns</p>
        </div>
        <button
          type="button"
          onClick={() => setShowCreate(true)}
          className="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700"
        >
          + New Page
        </button>
      </div>

      {isLoading && <p className="text-slate-500">Loading pages...</p>}
      {error && <p className="text-red-600">Failed to load pages</p>}

      <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table className="min-w-full text-sm">
          <thead className="bg-slate-50 text-left text-slate-500">
            <tr>
              <th className="px-4 py-3 font-medium">Page</th>
              <th className="px-4 py-3 font-medium">Template</th>
              <th className="px-4 py-3 font-medium">Status</th>
              <th className="px-4 py-3 font-medium">Published</th>
              <th className="px-4 py-3 font-medium" />
            </tr>
          </thead>
          <tbody>
            {data?.pages.map((page) => (
              <tr key={page.id} className="border-t border-slate-100">
                <td className="px-4 py-3">
                  <p className="font-medium text-slate-900">{page.name}</p>
                  <p className="text-xs text-slate-400">/p/{page.slug}</p>
                </td>
                <td className="px-4 py-3 text-slate-500">{page.template_key ?? '—'}</td>
                <td className="px-4 py-3">
                  <span
                    className={`rounded-full px-2 py-1 text-xs capitalize ${statusBadge[page.status] ?? 'bg-slate-100'}`}
                  >
                    {page.status}
                  </span>
                </td>
                <td className="px-4 py-3 text-slate-500">
                  {page.published_version ? `v${page.published_version.version}` : '—'}
                </td>
                <td className="px-4 py-3 text-right whitespace-nowrap">
                  <Link to={`/funnel/${page.id}/edit`} className="text-red-600 hover:underline">
                    Edit
                  </Link>
                  <button
                    type="button"
                    onClick={() => publishMutation.mutate(page.id)}
                    disabled={publishMutation.isPending}
                    className="ml-3 text-emerald-600 hover:underline"
                  >
                    Publish
                  </button>
                  <button
                    type="button"
                    onClick={() => handleDelete(page)}
                    disabled={deleteMutation.isPending}
                    className="ml-3 text-slate-500 hover:text-red-600 hover:underline"
                  >
                    Delete
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        {data?.pages.length === 0 && (
          <p className="p-8 text-center text-slate-500">
            No pages yet. Create your first landing page from a template.
          </p>
        )}
      </div>

      {showCreate && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
          <div className="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
            <h2 className="text-lg font-bold text-slate-900">Create landing page</h2>

            <label className="mt-4 block text-sm font-medium text-slate-700">
              Page name
              <input
                value={name}
                onChange={(e) => setName(e.target.value)}
                placeholder="e.g. Hair Oil Offer"
                className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-red-500 focus:outline-none"
              />
            </label>

            <p className="mt-4 text-sm font-medium text-slate-700">Start from</p>
            <div className="mt-2 space-y-2">
              <button
                type="button"
                onClick={() => setTemplateKey(null)}
                className={`w-full rounded-xl border p-3 text-left text-sm ${
                  templateKey === null
                    ? 'border-red-500 bg-red-50'
                    : 'border-slate-200 hover:border-slate-300'
                }`}
              >
                <p className="font-semibold">Blank page</p>
                <p className="text-xs text-slate-500">Hero + COD order form starter</p>
              </button>
              {templates?.map((template) => (
                <button
                  key={template.key}
                  type="button"
                  onClick={() => setTemplateKey(template.key)}
                  className={`w-full rounded-xl border p-3 text-left text-sm ${
                    templateKey === template.key
                      ? 'border-red-500 bg-red-50'
                      : 'border-slate-200 hover:border-slate-300'
                  }`}
                >
                  <p className="font-semibold">{template.name}</p>
                  <p className="text-xs text-slate-500">{template.description}</p>
                </button>
              ))}
            </div>

            {createMutation.isError && (
              <p className="mt-3 text-sm text-red-600">Could not create the page.</p>
            )}

            <div className="mt-6 flex justify-end gap-2">
              <button
                type="button"
                onClick={() => setShowCreate(false)}
                className="rounded-lg px-4 py-2 text-sm text-slate-600 hover:bg-slate-100"
              >
                Cancel
              </button>
              <button
                type="button"
                disabled={!name.trim() || createMutation.isPending}
                onClick={() => createMutation.mutate()}
                className="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50"
              >
                {createMutation.isPending ? 'Creating…' : 'Create page'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
