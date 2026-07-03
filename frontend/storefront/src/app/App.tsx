import { Navigate, Route, Routes } from 'react-router-dom'
import ProductDetailPage from '../features/catalog/pages/ProductDetailPage'
import ProductListPage from '../features/catalog/pages/ProductListPage'
import LandingPage from '../features/landing/pages/LandingPage'
import PaymentResultPage from '../features/order/PaymentResultPage'
import { MetaPixel } from '../features/analytics/MetaPixel'
import StoreAnalytics from '../features/analytics/StoreAnalytics'
import StoreShell from '../shared/layouts/StoreShell'

export default function App() {
  return (
    <>
      <MetaPixel />
      <StoreAnalytics />
      <Routes>
      {/* Landing pages render full-bleed without the store chrome */}
      <Route path="/p/:slug" element={<LandingPage />} />

      <Route element={<StoreShell />}>
        <Route index element={<ProductListPage />} />
        <Route path="products/:slug" element={<ProductDetailPage />} />
        <Route path="payment/result" element={<PaymentResultPage />} />
      </Route>

      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
    </>
  )
}
