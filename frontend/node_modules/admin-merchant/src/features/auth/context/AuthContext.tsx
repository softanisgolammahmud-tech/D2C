import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
  type ReactNode,
} from 'react'
import { api, clearAuth, getAuthToken, setAuthToken, setMerchantId } from '../../../shared/lib/api'
import type { ApiResponse, User } from '../../../shared/types/catalog'

interface AuthContextValue {
  user: User | null
  merchantId: number | null
  loading: boolean
  login: (email: string, password: string) => Promise<void>
  logout: () => Promise<void>
}

const AuthContext = createContext<AuthContextValue | null>(null)

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null)
  const [merchantId, setMerchantIdState] = useState<number | null>(null)
  const [loading, setLoading] = useState(true)

  const bootstrap = useCallback(async () => {
    if (!getAuthToken()) {
      setLoading(false)
      return
    }
    try {
      const { data } = await api.get<ApiResponse<User>>('/merchant/auth/me')
      setUser(data.data)
      const firstMerchant = data.data.merchants?.[0]
      if (firstMerchant) {
        setMerchantId(firstMerchant.id)
        setMerchantIdState(firstMerchant.id)
      }
    } catch {
      clearAuth()
      setUser(null)
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    void bootstrap()
  }, [bootstrap])

  const login = async (email: string, password: string) => {
    const { data } = await api.post<ApiResponse<{ token: string; user: User }>>(
      '/merchant/auth/login',
      { email, password },
    )
    setAuthToken(data.data.token)
    setUser(data.data.user)
    const firstMerchant = data.data.user.merchants?.[0]
    if (firstMerchant) {
      setMerchantId(firstMerchant.id)
      setMerchantIdState(firstMerchant.id)
    }
  }

  const logout = async () => {
    try {
      await api.post('/merchant/auth/logout')
    } finally {
      clearAuth()
      setUser(null)
      setMerchantIdState(null)
    }
  }

  const value = useMemo(
    () => ({ user, merchantId, loading, login, logout }),
    [user, merchantId, loading],
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext)
  if (!ctx) throw new Error('useAuth must be used within AuthProvider')
  return ctx
}
