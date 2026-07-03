import { Link } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../../shared/lib/api'
import type { ApiResponse, PageTemplate } from '../../../shared/types/platform'

export default function TemplatesPage() {
  const queryClient = useQueryClient()

  const { data: templates, isLoading, error } = useQuery({
    queryKey: ['templates'],
    queryFn: async () => {
      const { data: res } =
        await api.get<ApiResponse<{ templates: PageTemplate[] }>>('/platform/templates')
      return res.data.templates
    },
  })

  const toggleMutation = useMutation({
    mutationFn: async ({ id, enable }: { id: number; enable: boolean }) =>
      api.patch(`/platform/templates/${id}/${enable ? 'enable' : 'disable'}`),
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: ['templates'] }),
  })

  return (
    <div>
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Page Templates</h1>
          <p className="text-sm text-slate-500">Landing templates available to merchants</p>
        </div>
        <Link
          to="/templates/new"
          className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
        >
          + New Template
        </Link>
      </div>

      {isLoading && <p className="text-slate-500">Loading templates...</p>}
      {error && <p className="text-red-600">Failed to load templates</p>}

      <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table className="min-w-full text-sm">
          <thead className="bg-slate-50 text-left text-slate-500">
            <tr>
              <th className="px-4 py-3 font-medium">Template</th>
              <th className="px-4 py-3 font-medium">Category</th>
              <th className="px-4 py-3 font-medium">Sort</th>
              <th className="px-4 py-3 font-medium">Status</th>
              <th className="px-4 py-3 font-medium" />
            </tr>
          </thead>
          <tbody>
            {templates?.map((template) => (
              <tr key={template.id} className="border-t border-slate-100">
                <td className="px-4 py-3">
                  <p className="font-medium text-slate-900">{template.name}</p>
                  <p className="text-xs text-slate-400">{template.key}</p>
                </td>
                <td className="px-4 py-3">{template.category}</td>
                <td className="px-4 py-3">{template.sort_order}</td>
                <td className="px-4 py-3">
                  <span
                    className={`rounded-full px-2 py-1 text-xs font-medium ${
                      template.is_active
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'bg-slate-100 text-slate-500'
                    }`}
                  >
                    {template.is_active ? 'Enabled' : 'Disabled'}
                  </span>
                </td>
                <td className="px-4 py-3 text-right">
                  <Link
                    to={`/templates/${template.id}/edit`}
                    className="text-indigo-600 hover:underline"
                  >
                    Edit
                  </Link>
                  <button
                    type="button"
                    onClick={() =>
                      toggleMutation.mutate({ id: template.id, enable: !template.is_active })
                    }
                    disabled={toggleMutation.isPending}
                    className="ml-3 text-slate-500 hover:text-indigo-600 hover:underline"
                  >
                    {template.is_active ? 'Disable' : 'Enable'}
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        {templates?.length === 0 && (
          <p className="p-8 text-center text-slate-500">No templates yet.</p>
        )}
      </div>
    </div>
  )
}
