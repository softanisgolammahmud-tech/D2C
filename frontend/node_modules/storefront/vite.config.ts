import { defineConfig, loadEnv } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'

// The backend resolves the store from the request Host header
// (ResolveStoreFromDomain). In dev the proxy rewrites Host to the store
// domain configured in VITE_STORE_DOMAIN (defaults to the seeded demo store).
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const storeDomain = env.VITE_STORE_DOMAIN ?? 'demo-store.localhost'

  return {
    plugins: [react(), tailwindcss()],
    server: {
      port: 5175,
      proxy: {
        '/api': {
          target: 'http://localhost:8000',
          changeOrigin: false,
          headers: { host: storeDomain },
        },
      },
    },
  }
})
