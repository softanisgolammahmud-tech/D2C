import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import {
  createSection,
  pageSchema,
  sectionRegistry,
  sectionTypes,
  type PageDocument,
  type PageSection,
  type SectionType,
} from '@d2c/builder-schema'
import { api } from '../../../shared/lib/api'
import type { ApiResponse } from '../../../shared/types/catalog'
import type { FunnelPage } from '../../../shared/types/funnel'
import SectionPropsForm from '../components/SectionPropsForm'

const inputClass =
  'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-red-500 focus:outline-none'

export default function FunnelPageEditorPage() {
  const { id } = useParams<{ id: string }>()
  const queryClient = useQueryClient()

  const [schema, setSchema] = useState<PageDocument | null>(null)
  const [name, setName] = useState('')
  const [slug, setSlug] = useState('')
  const [selectedId, setSelectedId] = useState<string | null>(null)
  const [showAddMenu, setShowAddMenu] = useState(false)
  const [validationErrors, setValidationErrors] = useState<string[]>([])
  const [savedAt, setSavedAt] = useState<Date | null>(null)

  const { data: page, isLoading } = useQuery({
    queryKey: ['funnel-page', id],
    enabled: Boolean(id),
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<FunnelPage>>(`/merchant/funnel-pages/${id}`)
      return res.data
    },
  })

  useEffect(() => {
    if (page) {
      setSchema(page.draft_schema)
      setName(page.name)
      setSlug(page.slug)
    }
  }, [page])

  const validate = (doc: PageDocument): boolean => {
    const result = pageSchema.safeParse(doc)
    if (!result.success) {
      setValidationErrors(
        result.error.issues.map((issue) => `${issue.path.join('.')}: ${issue.message}`),
      )
      return false
    }
    setValidationErrors([])
    return true
  }

  const saveMutation = useMutation({
    mutationFn: async () => {
      const { data: res } = await api.put<ApiResponse<FunnelPage>>(`/merchant/funnel-pages/${id}`, {
        name,
        slug,
        schema,
      })
      return res.data
    },
    onSuccess: () => {
      setSavedAt(new Date())
      void queryClient.invalidateQueries({ queryKey: ['funnel-pages'] })
    },
  })

  const publishMutation = useMutation({
    mutationFn: async () => {
      await api.put(`/merchant/funnel-pages/${id}`, { name, slug, schema })
      const { data: res } = await api.post<ApiResponse<FunnelPage>>(
        `/merchant/funnel-pages/${id}/publish`,
      )
      return res.data
    },
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['funnel-page', id] })
      void queryClient.invalidateQueries({ queryKey: ['funnel-pages'] })
    },
  })

  if (isLoading || !schema) {
    return <p className="text-slate-500">Loading editor...</p>
  }

  const sections = schema.sections
  const selected = sections.find((s) => s.id === selectedId) ?? null

  const updateSections = (next: PageSection[]) => {
    setSchema({ ...schema, sections: next })
  }

  const moveSection = (index: number, direction: -1 | 1) => {
    const target = index + direction
    if (target < 0 || target >= sections.length) return
    const next = [...sections]
    const a = next[index]
    const b = next[target]
    if (!a || !b) return
    next[index] = b
    next[target] = a
    updateSections(next)
  }

  const removeSection = (sectionId: string) => {
    updateSections(sections.filter((s) => s.id !== sectionId))
    if (selectedId === sectionId) setSelectedId(null)
  }

  const addSection = (type: SectionType) => {
    const section = createSection(type) as PageSection
    updateSections([...sections, section])
    setSelectedId(section.id)
    setShowAddMenu(false)
  }

  const handleSave = () => {
    if (validate(schema)) saveMutation.mutate()
  }

  const handlePublish = () => {
    if (validate(schema)) publishMutation.mutate()
  }

  return (
    <div>
      <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
          <Link to="/funnel" className="text-xs text-slate-400 hover:text-slate-600">
            ← Funnel pages
          </Link>
          <h1 className="text-2xl font-bold text-slate-900">{name || 'Edit page'}</h1>
          <p className="text-sm text-slate-500">
            {page?.status === 'published' && page.published_version
              ? `Published v${page.published_version.version}`
              : 'Draft — not published yet'}
            {savedAt ? ` · saved ${savedAt.toLocaleTimeString()}` : ''}
          </p>
        </div>
        <div className="flex gap-2">
          <button
            type="button"
            onClick={handleSave}
            disabled={saveMutation.isPending}
            className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50"
          >
            {saveMutation.isPending ? 'Saving…' : 'Save draft'}
          </button>
          <button
            type="button"
            onClick={handlePublish}
            disabled={publishMutation.isPending}
            className="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
          >
            {publishMutation.isPending ? 'Publishing…' : 'Publish'}
          </button>
        </div>
      </div>

      {validationErrors.length > 0 && (
        <div className="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
          <p className="font-semibold">Fix these before saving:</p>
          <ul className="mt-1 list-inside list-disc">
            {validationErrors.slice(0, 8).map((error, i) => (
              <li key={i}>{error}</li>
            ))}
          </ul>
        </div>
      )}

      {(saveMutation.isError || publishMutation.isError) && (
        <div className="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
          The server rejected the change. Check that all sections are complete (bound products must
          be active) and try again.
        </div>
      )}

      <div className="grid gap-6 lg:grid-cols-[320px_1fr]">
        {/* Left column: page meta + section list */}
        <div className="space-y-4">
          <div className="rounded-xl border border-slate-200 bg-white p-4">
            <p className="mb-3 text-xs font-bold uppercase tracking-wide text-slate-400">
              Page settings
            </p>
            <label className="block text-sm font-medium text-slate-700">
              Name
              <input value={name} onChange={(e) => setName(e.target.value)} className={`mt-1 ${inputClass}`} />
            </label>
            <label className="mt-3 block text-sm font-medium text-slate-700">
              Slug
              <input value={slug} onChange={(e) => setSlug(e.target.value)} className={`mt-1 ${inputClass}`} />
            </label>
            <label className="mt-3 block text-sm font-medium text-slate-700">
              SEO title
              <input
                value={schema.seo.title}
                onChange={(e) => setSchema({ ...schema, seo: { ...schema.seo, title: e.target.value } })}
                className={`mt-1 ${inputClass}`}
              />
            </label>
            <div className="mt-3 flex gap-4">
              <label className="block text-sm font-medium text-slate-700">
                Primary
                <input
                  type="color"
                  value={schema.theme.primaryColor}
                  onChange={(e) =>
                    setSchema({ ...schema, theme: { ...schema.theme, primaryColor: e.target.value } })
                  }
                  className="mt-1 block h-9 w-16 cursor-pointer rounded border border-slate-300"
                />
              </label>
              <label className="block text-sm font-medium text-slate-700">
                Accent
                <input
                  type="color"
                  value={schema.theme.accentColor}
                  onChange={(e) =>
                    setSchema({ ...schema, theme: { ...schema.theme, accentColor: e.target.value } })
                  }
                  className="mt-1 block h-9 w-16 cursor-pointer rounded border border-slate-300"
                />
              </label>
            </div>
          </div>

          <div className="rounded-xl border border-slate-200 bg-white p-4">
            <p className="mb-3 text-xs font-bold uppercase tracking-wide text-slate-400">Sections</p>
            <ul className="space-y-2">
              {sections.map((section, index) => (
                <li
                  key={section.id}
                  className={`flex items-center justify-between rounded-lg border px-3 py-2 text-sm ${
                    selectedId === section.id
                      ? 'border-red-400 bg-red-50'
                      : 'border-slate-200 hover:border-slate-300'
                  }`}
                >
                  <button
                    type="button"
                    onClick={() => setSelectedId(section.id)}
                    className="flex-1 text-left font-medium text-slate-700"
                  >
                    {sectionRegistry[section.type].label}
                  </button>
                  <span className="flex items-center gap-1 text-slate-400">
                    <button
                      type="button"
                      onClick={() => moveSection(index, -1)}
                      disabled={index === 0}
                      className="rounded px-1 hover:bg-slate-100 disabled:opacity-30"
                      title="Move up"
                    >
                      ↑
                    </button>
                    <button
                      type="button"
                      onClick={() => moveSection(index, 1)}
                      disabled={index === sections.length - 1}
                      className="rounded px-1 hover:bg-slate-100 disabled:opacity-30"
                      title="Move down"
                    >
                      ↓
                    </button>
                    <button
                      type="button"
                      onClick={() => removeSection(section.id)}
                      className="rounded px-1 hover:bg-slate-100 hover:text-red-600"
                      title="Remove"
                    >
                      ✕
                    </button>
                  </span>
                </li>
              ))}
            </ul>

            <div className="relative mt-3">
              <button
                type="button"
                onClick={() => setShowAddMenu((v) => !v)}
                className="w-full rounded-lg border border-dashed border-slate-300 py-2 text-sm font-medium text-slate-500 hover:border-red-400 hover:text-red-600"
              >
                + Add section
              </button>
              {showAddMenu && (
                <div className="absolute z-10 mt-1 max-h-64 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl">
                  {sectionTypes.map((type) => (
                    <button
                      key={type}
                      type="button"
                      onClick={() => addSection(type)}
                      className="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-slate-50"
                    >
                      <p className="font-medium text-slate-800">{sectionRegistry[type].label}</p>
                      <p className="text-xs text-slate-400">{sectionRegistry[type].description}</p>
                    </button>
                  ))}
                </div>
              )}
            </div>
          </div>
        </div>

        {/* Right column: selected section props */}
        <div className="rounded-xl border border-slate-200 bg-white p-6">
          {selected ? (
            <>
              <div className="mb-4 border-b border-slate-100 pb-3">
                <h2 className="font-bold text-slate-900">{sectionRegistry[selected.type].label}</h2>
                <p className="text-xs text-slate-400">{sectionRegistry[selected.type].description}</p>
              </div>
              <SectionPropsForm
                fields={sectionRegistry[selected.type].fields}
                props={selected.props as unknown as Record<string, unknown>}
                onChange={(nextProps) =>
                  updateSections(
                    sections.map((s) =>
                      s.id === selected.id
                        ? ({ ...s, props: nextProps } as unknown as PageSection)
                        : s,
                    ),
                  )
                }
              />
            </>
          ) : (
            <p className="py-16 text-center text-sm text-slate-400">
              Select a section on the left to edit its content.
            </p>
          )}
        </div>
      </div>
    </div>
  )
}
