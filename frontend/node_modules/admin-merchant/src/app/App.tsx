import { type ReactNode } from 'react'
import { Navigate, Route, Routes } from 'react-router-dom'
import { useAuth } from '../features/auth/context/AuthContext'
import LoginPage from '../features/auth/pages/LoginPage'
import AnalyticsPage from '../features/analytics/pages/AnalyticsPage'
import CategoriesPage from '../features/catalog/pages/CategoriesPage'
import ProductFormPage from '../features/catalog/pages/ProductFormPage'
import ProductsPage from '../features/catalog/pages/ProductsPage'
import CouponFormPage from '../features/coupons/pages/CouponFormPage'
import CouponsPage from '../features/coupons/pages/CouponsPage'
import DashboardPage from '../features/dashboard/pages/DashboardPage'
import FunnelPageEditorPage from '../features/funnel/pages/FunnelPageEditorPage'
import FunnelPagesPage from '../features/funnel/pages/FunnelPagesPage'
import PixelSettingsPage from '../features/integrations/pages/PixelSettingsPage'
import CustomersPage from '../features/orders/pages/CustomersPage'
import OrderDetailPage from '../features/orders/pages/OrderDetailPage'
import OrdersPage from '../features/orders/pages/OrdersPage'
import ShippingZoneFormPage from '../features/shipping/pages/ShippingZoneFormPage'
import ShippingZonesPage from '../features/shipping/pages/ShippingZonesPage'
import TeamPage from '../features/team/pages/TeamPage'
import Layout from '../shared/layouts/Layout'

function ProtectedRoute({ children }: { children: ReactNode }) {
  const { user, loading } = useAuth()
  if (loading) return <p className="p-8 text-slate-500">Loading...</p>
  if (!user) return <Navigate to="/login" replace />
  return <>{children}</>
}

export default function App() {
  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />
      <Route
        element={
          <ProtectedRoute>
            <Layout />
          </ProtectedRoute>
        }
      >
        <Route index element={<DashboardPage />} />
        <Route path="products" element={<ProductsPage />} />
        <Route path="products/new" element={<ProductFormPage />} />
        <Route path="products/:id/edit" element={<ProductFormPage />} />
        <Route path="categories" element={<CategoriesPage />} />
        <Route path="orders" element={<OrdersPage />} />
        <Route path="orders/:id" element={<OrderDetailPage />} />
        <Route path="customers" element={<CustomersPage />} />
        <Route path="coupons" element={<CouponsPage />} />
        <Route path="coupons/new" element={<CouponFormPage />} />
        <Route path="coupons/:id/edit" element={<CouponFormPage />} />
        <Route path="shipping" element={<ShippingZonesPage />} />
        <Route path="shipping/new" element={<ShippingZoneFormPage />} />
        <Route path="shipping/:id/edit" element={<ShippingZoneFormPage />} />
        <Route path="integrations/pixel" element={<PixelSettingsPage />} />
        <Route path="analytics" element={<AnalyticsPage />} />
        <Route path="team" element={<TeamPage />} />
        <Route path="funnel" element={<FunnelPagesPage />} />
        <Route path="funnel/:id/edit" element={<FunnelPageEditorPage />} />
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
