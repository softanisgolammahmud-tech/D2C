import { useEffect } from 'react'
import { useLocation } from 'react-router-dom'
import { trackMetaPageView, trackStoreEvent } from '../../shared/lib/analytics'

export default function StoreAnalytics() {
  const location = useLocation()

  useEffect(() => {
    const pageSlug = location.pathname.startsWith('/p/')
      ? location.pathname.replace('/p/', '')
      : location.pathname

    trackStoreEvent('page_view', { page_slug: pageSlug })
    trackMetaPageView()
  }, [location.pathname])

  return null
}
