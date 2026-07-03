import { NavLink, Outlet } from 'react-router-dom'
import { useAuth } from '../../features/auth/context/AuthContext'

const navClass = ({ isActive }: { isActive: boolean }) =>
  `block rounded-lg px-3 py-2 text-sm font-medium ${
    isActive ? 'bg-red-50 text-red-600' : 'text-slate-600 hover:bg-slate-100'
  }`

export default function Layout() {
  const { user, logout } = useAuth()

  return (
    <div className="min-h-screen lg:flex">
      <aside className="w-full border-b border-slate-200 bg-white lg:w-64 lg:min-h-screen lg:border-b-0 lg:border-r">
        <div className="p-4">
          <p className="text-lg font-bold text-red-600">D2C Merchant</p>
          <p className="mt-1 truncate text-xs text-slate-500">{user?.email}</p>
        </div>
        <nav className="flex gap-2 overflow-x-auto p-4 lg:flex-col lg:overflow-visible">
          <NavLink to="/" end className={navClass}>
            Dashboard
          </NavLink>
          <NavLink to="/products" className={navClass}>
            Products
          </NavLink>
          <NavLink to="/orders" className={navClass}>
            Orders
          </NavLink>
          <NavLink to="/customers" className={navClass}>
            Customers
          </NavLink>
          <NavLink to="/categories" className={navClass}>
            Categories
          </NavLink>
          <NavLink to="/coupons" className={navClass}>
            Coupons
          </NavLink>
          <NavLink to="/shipping" className={navClass}>
            Shipping
          </NavLink>
          <NavLink to="/funnel" className={navClass}>
            Funnel Pages
          </NavLink>
          <NavLink to="/analytics" className={navClass}>
            Analytics
          </NavLink>
          <NavLink to="/integrations/pixel" className={navClass}>
            Meta Pixel
          </NavLink>
          <NavLink to="/team" className={navClass}>
            Team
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
