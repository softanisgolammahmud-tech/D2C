import { api } from './api'

const SESSION_KEY = 'd2c_store_session'

export function getSessionId(): string {
  let id = sessionStorage.getItem(SESSION_KEY)
  if (!id) {
    id = crypto.randomUUID()
    sessionStorage.setItem(SESSION_KEY, id)
  }
  return id
}

export async function recordStoreEvent(
  eventType: 'page_view' | 'add_to_cart' | 'initiate_checkout' | 'purchase',
  extra?: { page_slug?: string; product_id?: number; metadata?: Record<string, unknown> },
): Promise<void> {
  try {
    await api.post('/store/events', {
      event_type: eventType,
      session_id: getSessionId(),
      page_slug: extra?.page_slug ?? window.location.pathname,
      product_id: extra?.product_id,
      metadata: extra?.metadata,
    })
  } catch {
    // Analytics must not break checkout UX
  }
}

/** @deprecated use recordStoreEvent */
export const trackStoreEvent = recordStoreEvent

declare global {
  interface Window {
    fbq?: (...args: unknown[]) => void
    _fbq?: unknown
  }
}

export function initMetaPixel(pixelId: string): void {
  if (window.fbq) return

  const n = (window.fbq = function (...args: unknown[]) {
    if (n.callMethod) {
      n.callMethod(...args)
    } else {
      n.queue.push(args)
    }
  }) as typeof window.fbq & {
    callMethod?: (...args: unknown[]) => void
    queue: unknown[]
    loaded?: boolean
    version?: string
  }

  if (!window._fbq) window._fbq = n
  n.queue = []
  n.loaded = true
  n.version = '2.0'

  const script = document.createElement('script')
  script.async = true
  script.src = 'https://connect.facebook.net/en_US/fbevents.js'
  document.head.appendChild(script)

  window.fbq('init', pixelId)
}

export function trackMetaPageView(): void {
  window.fbq?.('track', 'PageView')
}

export function trackMetaPurchase(valueMinor: number, orderId: number): void {
  window.fbq?.('track', 'Purchase', {
    value: valueMinor / 100,
    currency: 'BDT',
    content_ids: [String(orderId)],
  })
}
