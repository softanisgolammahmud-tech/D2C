import { type FormEvent, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../../shared/lib/api'
import type { ApiResponse, Category } from '../../../shared/types/catalog'

function CategoryRow({
  category,
  onUpdated,
  onDeleted,
}: {
  category: Category
  onUpdated: () => void
  onDeleted: () => void
}) {
  const [editing, setEditing] = useState(false)
  const [name, setName] = useState(category.name)
  const [nameBn, setNameBn] = useState(category.name_bn ?? '')

  const updateMutation = useMutation({
    mutationFn: async () =>
      api.put(`/merchant/categories/${category.id}`, {
        name,
        name_bn: nameBn || null,
      }),
    onSuccess: () => {
      setEditing(false)
      onUpdated()
    },
  })

  const deleteMutation = useMutation({
    mutationFn: async () => api.delete(`/merchant/categories/${category.id}`),
    onSuccess: onDeleted,
  })

  if (editing) {
    return (
      <li className="rounded-lg border bg-white px-4 py-3">
        <form
          onSubmit={(e) => {
            e.preventDefault()
            updateMutation.mutate()
          }}
          className="space-y-2"
        >
          <input
            value={name}
            onChange={(e) => setName(e.target.value)}
            className="w-full rounded-lg border px-3 py-2 text-sm"
            required
          />
          <input
            value={nameBn}
            onChange={(e) => setNameBn(e.target.value)}
            placeholder="Name (BN)"
            className="w-full rounded-lg border px-3 py-2 text-sm"
          />
          <div className="flex gap-2">
            <button
              type="submit"
              disabled={updateMutation.isPending}
              className="rounded-lg bg-red-600 px-3 py-1.5 text-sm font-semibold text-white"
            >
              Save
            </button>
            <button
              type="button"
              onClick={() => {
                setEditing(false)
                setName(category.name)
                setNameBn(category.name_bn ?? '')
              }}
              className="text-sm text-slate-500 hover:underline"
            >
              Cancel
            </button>
          </div>
        </form>
      </li>
    )
  }

  return (
    <li className="flex items-center justify-between rounded-lg border bg-white px-4 py-3">
      <div>
        <p className="font-medium">{category.name}</p>
        {category.name_bn && <p className="text-xs text-slate-500">{category.name_bn}</p>}
      </div>
      <div className="flex gap-3">
        <button
          type="button"
          onClick={() => setEditing(true)}
          className="text-sm text-slate-600 hover:underline"
        >
          Edit
        </button>
        <button
          type="button"
          onClick={() => deleteMutation.mutate()}
          disabled={deleteMutation.isPending}
          className="text-sm text-red-600 hover:underline"
        >
          Delete
        </button>
      </div>
    </li>
  )
}

export default function CategoriesPage() {
  const queryClient = useQueryClient()
  const [name, setName] = useState('')
  const [nameBn, setNameBn] = useState('')

  const { data: categories, isLoading } = useQuery({
    queryKey: ['categories'],
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<Category[]>>('/merchant/categories')
      return res.data
    },
  })

  const createMutation = useMutation({
    mutationFn: async () => api.post('/merchant/categories', { name, name_bn: nameBn || null }),
    onSuccess: () => {
      setName('')
      setNameBn('')
      void queryClient.invalidateQueries({ queryKey: ['categories'] })
    },
  })

  const invalidate = () => void queryClient.invalidateQueries({ queryKey: ['categories'] })

  const handleSubmit = (e: FormEvent) => {
    e.preventDefault()
    createMutation.mutate()
  }

  return (
    <div className="mx-auto max-w-2xl">
      <h1 className="text-2xl font-bold">Categories</h1>
      <p className="text-sm text-slate-500">Organize products for your store</p>

      <form onSubmit={handleSubmit} className="mt-6 space-y-3 rounded-xl border bg-white p-4">
        <input
          value={name}
          onChange={(e) => setName(e.target.value)}
          placeholder="Category name (EN)"
          className="w-full rounded-lg border px-3 py-2 text-sm"
          required
        />
        <input
          value={nameBn}
          onChange={(e) => setNameBn(e.target.value)}
          placeholder="Category name (BN)"
          className="w-full rounded-lg border px-3 py-2 text-sm"
        />
        <button
          type="submit"
          disabled={createMutation.isPending}
          className="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white"
        >
          Add Category
        </button>
      </form>

      <ul className="mt-6 space-y-2">
        {isLoading && <li className="text-slate-500">Loading...</li>}
        {categories?.map((cat) => (
          <CategoryRow key={cat.id} category={cat} onUpdated={invalidate} onDeleted={invalidate} />
        ))}
      </ul>
    </div>
  )
}
