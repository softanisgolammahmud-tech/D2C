import { type ReactNode } from 'react'
import { Navigate, Route, Routes } from 'react-router-dom'
import { useAuth } from '../features/auth/context/AuthContext'
import LoginPage from '../features/auth/pages/LoginPage'
import MerchantCreatePage from '../features/merchants/pages/MerchantCreatePage'
import MerchantDetailPage from '../features/merchants/pages/MerchantDetailPage'
import MerchantsPage from '../features/merchants/pages/MerchantsPage'
import PlansPage from '../features/plans/pages/PlansPage'
import TemplateFormPage from '../features/templates/pages/TemplateFormPage'
import TemplatesPage from '../features/templates/pages/TemplatesPage'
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
        <Route index element={<MerchantsPage />} />
        <Route path="merchants/new" element={<MerchantCreatePage />} />
        <Route path="merchants/:id" element={<MerchantDetailPage />} />
        <Route path="plans" element={<PlansPage />} />
        <Route path="templates" element={<TemplatesPage />} />
        <Route path="templates/new" element={<TemplateFormPage />} />
        <Route path="templates/:id/edit" element={<TemplateFormPage />} />
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
