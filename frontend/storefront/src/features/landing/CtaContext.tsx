import { createContext, useContext } from 'react'
import type { CtaAction } from '@d2c/builder-schema'

export interface CtaContextValue {
  /** Fire a CTA action defined in the page schema. */
  fire: (action: CtaAction, targetUrl?: string) => void
}

export const CtaContext = createContext<CtaContextValue>({
  fire: () => undefined,
})

export function useCta(): CtaContextValue {
  return useContext(CtaContext)
}

export function scrollToOrderForm(): void {
  const el = document.querySelector('[data-order-form]')
  if (el) {
    el.scrollIntoView({ behavior: 'smooth', block: 'center' })
    const input = el.querySelector<HTMLInputElement>('input')
    if (input) setTimeout(() => input.focus({ preventScroll: true }), 500)
  }
}
