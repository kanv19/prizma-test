import vue from '@vitejs/plugin-vue'
import { defineConfig, loadEnv } from 'vite'

// Внутри docker-swarm запросы /api маршрутизирует gateway (nginx),
// при запуске без Docker dev-сервер проксирует их на API_PROXY_TARGET.
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const hmrClientPort = Number(env.VITE_HMR_CLIENT_PORT) || undefined

  return {
    plugins: [vue()],
    server: {
      host: '0.0.0.0',
      port: 3000,
      strictPort: true,
      allowedHosts: true,
      hmr: hmrClientPort ? { clientPort: hmrClientPort } : undefined,
      proxy: env.API_PROXY_TARGET ? { '/api': { target: env.API_PROXY_TARGET, changeOrigin: true } } : undefined,
    },
  }
})
