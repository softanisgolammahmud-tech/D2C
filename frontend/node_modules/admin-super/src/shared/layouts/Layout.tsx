import { NavLink, Outlet } from 'react-router-dom'
import { useAuth } from '../../features/auth/context/AuthContext'

const navClass = ({ isActive }: { isActive: boolean }) =>
  `block rounded-lg px-3 py-2 text-sm font-medium ${
    isActive ? 'bg-indigo-50 text-indigo-600' : 'text-slate-600 hover:bg-slate-100'
  }`

export default function Layout() {
  const { user, logout } = useAuth()

  return (
    <div className="min-h-screen lg:flex">
      <aside className="w-full border-b border-slate-200 bg-white lg:w-64 lg:min-h-screen lg:border-b-0 lg:border-r">
        <div className="p-4">
          <p className="text-lg font-bold text-indigo-600">D2C Super Admin</p>
          <p className="mt-1 truncate text-xs text-slate-500">{user?.email}</p>
        </div>
        <nav className="flex gap-2 p-4 lg:flex-col">
          <NavLink to="/" end className={navClass}>
            Merchants
          </NavLink>
          <NavLink to="/plans" className={navClass}>
            Plans
          </NavLink>
          <NavLink to="/templates" className={navClass}>
            Templates
          </NavLink>
          <button
            type="button"
            onClick={() => void logout()}
            className="rounded-lg px-3 py-2 text-left text-sm text-slate-500 hover:bg-slate-100 lg:mt-auto"
          >
            Logout
          </button>
        </nav>
      </aside>
      <main className="flex-1 p-4 lg:p-8">
        <Outlet />
      </main>
    </div>
  )
}
