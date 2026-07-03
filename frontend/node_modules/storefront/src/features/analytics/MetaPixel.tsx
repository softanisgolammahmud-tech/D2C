import { useEffect } from 'react'
import { useLocation } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { api, type ApiResponse } from '../../shared/lib/api'
import type { StoreBootstrap } from '../../shared/types/store'

declare global {
  interface Window {
    fbq?: (...args: unknown[]) => void
    _fbq?: unknown
  }
}

function loadPixel(pixelId: string): void {
  if (window.fbq) {
    window.fbq('init', pixelId)
    return
  }

  const script = document.createElement('script')
  script.async = true
  script.src = 'https://connect.facebook.net/en_US/fbevents.js'
  document.head.appendChild(script)

  const n = (window.fbq = function (...args: unknown[]) {
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    ;(n as any).callMethod ? (n as any).callMethod(...args) : (n as any).queue.push(args)
  }) as unknown as typeof window.fbq
  if (!window._fbq) window._fbq = n
  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  ;(n as any).push = (n as any)
  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  ;(n as any).loaded = true
  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  ;(n as any).version = '2.0'
  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  ;(n as any).queue = []
  window.fbq?.('init', pixelId)
}

export function MetaPixel() {
  const location = useLocation()

  const { data } = useQuery({
    queryKey: ['store-bootstrap'],
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<StoreBootstrap>>('/store/bootstrap')
      return res.data
    },
    staleTime: 5 * 60 * 1000,
  })

  const pixelId = data?.pixel?.pixel_id

  useEffect(() => {
    if (pixelId) loadPixel(pixelId)
  }, [pixelId])

  useEffect(() => {
    if (pixelId && window.fbq) {
      window.fbq('track', 'PageView')
    }
  }, [location.pathname, pixelId])

  return null
}

export function trackPurchase(valueMinor: number, currency = 'BDT'): void {
  if (window.fbq) {
    window.fbq('track', 'Purchase', { value: valueMinor / 100, currency })
  }
}
