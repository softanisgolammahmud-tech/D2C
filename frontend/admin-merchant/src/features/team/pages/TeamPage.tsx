import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../../shared/lib/api'

interface Member {
  id: number
  name: string
  email: string
  role: string
}

interface Invite {
  id: number
  email: string
  role: string
  expires_at: string
}

export default function TeamPage() {
  const queryClient = useQueryClient()
  const [email, setEmail] = useState('')

  const { data, isLoading } = useQuery({
    queryKey: ['team'],
    queryFn: async () => {
      const { data: res } = await api.get<{ data: { members: Member[]; invites: Invite[] } }>('/merchant/team')
      return res.data
    },
  })

  const inviteMutation = useMutation({
    mutationFn: async () => api.post('/merchant/team', { email, role: 'merchant_staff' }),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['team'] })
      setEmail('')
    },
  })

  const revokeMutation = useMutation({
    mutationFn: async (id: number) => api.delete(`/merchant/team/invites/${id}`),
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: ['team'] }),
  })

  return (
    <div>
      <h1 className="mb-6 text-2xl font-bold text-slate-900">Team</h1>

      <form
        className="mb-6 flex gap-2"
        onSubmit={(e) => {
          e.preventDefault()
          inviteMutation.mutate()
        }}
      >
        <input
          type="email"
          className="flex-1 rounded border px-3 py-2 text-sm"
          placeholder="staff@example.com"
          value={email}
          onChange={(e) => setEmail(e.target.value)}
          required
        />
        <button type="submit" className="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">
          Invite
        </button>
      </form>

      {isLoading && <p className="text-slate-500">Loading...</p>}

      <section className="mb-6 rounded-xl border border-slate-200 bg-white p-4">
        <h2 className="mb-3 font-semibold">Members</h2>
        <ul className="space-y-2 text-sm">
          {data?.members.map((m) => (
            <li key={m.id} className="flex justify-between">
              <span>
                {m.name} ({m.email})
              </span>
              <span className="text-slate-400">{m.role}</span>
            </li>
          ))}
        </ul>
      </section>

      <section className="rounded-xl border border-slate-200 bg-white p-4">
        <h2 className="mb-3 font-semibold">Pending invites</h2>
        <ul className="space-y-2 text-sm">
          {data?.invites.map((i) => (
            <li key={i.id} className="flex justify-between">
              <span>{i.email}</span>
              <button type="button" className="text-red-600" onClick={() => revokeMutation.mutate(i.id)}>
                Revoke
              </button>
            </li>
          ))}
        </ul>
      </section>
    </div>
  )
}
