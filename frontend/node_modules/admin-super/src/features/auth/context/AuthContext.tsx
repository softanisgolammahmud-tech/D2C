import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
  type ReactNode,
} from 'react'
import { api, clearAuth, getAuthToken, setAuthToken } from '../../../shared/lib/api'
import type { ApiResponse, PlatformUser } from '../../../shared/types/platform'

interface AuthContextValue {
  user: PlatformUser | null
  loading: boolean
  login: (email: string, password: string) => Promise<void>
  logout: () => Promise<void>
}

const AuthContext = createContext<AuthContextValue | null>(null)

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<PlatformUser | null>(null)
  const [loading, setLoading] = useState(true)

  const bootstrap = useCallback(async () => {
    if (!getAuthToken()) {
      setLoading(false)
      return
    }
    try {
      const { data } = await api.get<ApiResponse<PlatformUser>>('/platform/auth/me')
      setUser(data.data)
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
    const { data } = await api.post<ApiResponse<{ token: string; user: PlatformUser }>>(
      '/platform/auth/login',
      { email, password },
    )
    setAuthToken(data.data.token)
    setUser(data.data.user)
  }

  const logout = async () => {
    try {
      await api.post('/platform/auth/logout')
    } finally {
      clearAuth()
      setUser(null)
    }
  }

  const value = useMemo(() => ({ user, loading, login, logout }), [user, loading])

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext)
  if (!ctx) throw new Error('useAuth must be used within AuthProvider')
  return ctx
}
