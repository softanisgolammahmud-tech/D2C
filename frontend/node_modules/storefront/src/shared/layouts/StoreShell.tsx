import { Link, Outlet } from 'react-router-dom'
import { useStore } from '../../features/store/StoreContext'

export default function StoreShell() {
  const { store, loading, error } = useStore()

  if (loading) {
    return (
      <div className="flex min-h-screen items-center justify-center text-slate-400">
        Loading store…
      </div>
    )
  }

  if (error || !store) {
    return (
      <div className="flex min-h-screen flex-col items-center justify-center gap-2 text-center">
        <p className="text-5xl">🏪</p>
        <h1 className="text-xl font-bold">Store not found</h1>
        <p className="text-sm text-slate-500">
          No store is configured for this domain.
        </p>
      </div>
    )
  }

  return (
    <div className="flex min-h-screen flex-col">
      <header className="sticky top-0 z-40 border-b border-slate-100 bg-white/90 backdrop-blur">
        <div className="mx-auto flex max-w-5xl items-center justify-between px-4 py-3">
          <Link to="/" className="text-lg font-extrabold tracking-tight text-slate-900">
            {store.name}
          </Link>
          <nav className="flex items-center gap-4 text-sm font-medium text-slate-600">
            <Link to="/" className="hover:text-slate-900">
              Products
            </Link>
          </nav>
        </div>
      </header>
      <main className="flex-1">
        <Outlet />
      </main>
      <footer className="border-t border-slate-100 bg-slate-50 py-6 text-center text-xs text-slate-400">
        © {new Date().getFullYear()} {store.name}
      </footer>
    </div>
  )
}
