import { createContext, useContext, type ReactNode } from 'react'
import { useQuery } from '@tanstack/react-query'
import { api, type ApiResponse } from '../../shared/lib/api'
import type { PaymentMethodCode, StoreBootstrap, StoreInfo } from '../../shared/types/store'

interface StoreContextValue {
  store: StoreInfo | null
  pixel: { pixel_id: string } | null
  paymentMethods: PaymentMethodCode[]
  loading: boolean
  error: boolean
}

const StoreContext = createContext<StoreContextValue | null>(null)

export function StoreProvider({ children }: { children: ReactNode }) {
  const { data, isLoading, isError } = useQuery({
    queryKey: ['store-bootstrap'],
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<StoreBootstrap>>('/store/bootstrap')
      return res.data
    },
    staleTime: 5 * 60 * 1000,
  })

  return (
    <StoreContext.Provider
      value={{
        store: data?.store ?? null,
        pixel: data?.pixel ?? null,
        paymentMethods: data?.payment_methods ?? ['cod', 'bkash_manual'],
        loading: isLoading,
        error: isError,
      }}
    >
      {children}
    </StoreContext.Provider>
  )
}

export function useStore(): StoreContextValue {
  const ctx = useContext(StoreContext)
  if (!ctx) throw new Error('useStore must be used within StoreProvider')
  return ctx
}