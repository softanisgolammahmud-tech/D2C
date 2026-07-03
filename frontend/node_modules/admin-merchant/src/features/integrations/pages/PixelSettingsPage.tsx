import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../../shared/lib/api'

interface PixelSettings {
  pixel_id: string | null
  has_access_token: boolean
  is_enabled: boolean
}

export default function PixelSettingsPage() {
  const queryClient = useQueryClient()
  const [pixelId, setPixelId] = useState('')
  const [accessToken, setAccessToken] = useState('')
  const [enabled, setEnabled] = useState(false)

  const { data, isLoading } = useQuery({
    queryKey: ['pixel'],
    queryFn: async () => {
      const { data: res } = await api.get<{ data: PixelSettings }>('/merchant/integrations/pixel')
      return res.data
    },
  })

  useEffect(() => {
    if (data) {
      setPixelId(data.pixel_id ?? '')
      setEnabled(data.is_enabled)
    }
  }, [data])

  const saveMutation = useMutation({
    mutationFn: async () =>
      api.post('/merchant/integrations/pixel', {
        pixel_id: pixelId,
        access_token: accessToken || undefined,
        is_enabled: enabled,
      }),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['pixel'] })
      setAccessToken('')
    },
  })

  if (isLoading) return <p className="text-slate-500">Loading...</p>

  return (
    <div className="max-w-lg">
      <h1 className="mb-6 text-2xl font-bold text-slate-900">Meta Pixel</h1>
      <form
        className="space-y-4 rounded-xl border border-slate-200 bg-white p-4"
        onSubmit={(e) => {
          e.preventDefault()
          saveMutation.mutate()
        }}
      >
        <div>
          <label className="mb-1 block text-sm text-slate-600">Pixel ID</label>
          <input
            className="w-full rounded border px-3 py-2 text-sm"
            value={pixelId}
            onChange={(e) => setPixelId(e.target.value)}
          />
        </div>
        <div>
          <label className="mb-1 block text-sm text-slate-600">
            Access token {data?.has_access_token && '(saved — leave blank to keep)'}
          </label>
          <input
            type="password"
            className="w-full rounded border px-3 py-2 text-sm"
            value={accessToken}
            onChange={(e) => setAccessToken(e.target.value)}
          />
        </div>
        <label className="flex items-center gap-2 text-sm">
          <input type="checkbox" checked={enabled} onChange={(e) => setEnabled(e.target.checked)} />
          Enable pixel on storefront
        </label>
        <button type="submit" className="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">
          Save settings
        </button>
      </form>
    </div>
  )
}
