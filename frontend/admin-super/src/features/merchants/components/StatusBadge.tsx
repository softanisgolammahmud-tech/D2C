const styles: Record<string, string> = {
  active: 'bg-emerald-50 text-emerald-700',
  pending: 'bg-amber-50 text-amber-700',
  suspended: 'bg-red-50 text-red-700',
}

export default function StatusBadge({ status }: { status: string | null }) {
  const key = status ?? 'unknown'
  const style = styles[key] ?? 'bg-slate-100 text-slate-600'

  return (
    <span className={`rounded-full px-2 py-1 text-xs font-medium capitalize ${style}`}>{key}</span>
  )
}
