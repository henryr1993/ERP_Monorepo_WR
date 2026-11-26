import { defineConfig, loadEnv } from 'vite'
import vue from '@vitejs/plugin-vue'
import { fileURLToPath, URL } from 'node:url'

/**
 * Content-Security-Policy del login (equivalente a la <meta> del diseño original).
 * Solo se inyecta en el build de produccion: en desarrollo Vite necesita estilos en linea y HMR.
 * connect-src permite unicamente el origen de la API configurada en VITE_API_URL.
 */
function cspPlugin(apiOrigin) {
  const csp = [
    "default-src 'self'",
    "script-src 'self'",
    "style-src 'self'",
    "img-src 'self' data:",
    "font-src 'self'",
    `connect-src 'self' ${apiOrigin}`.trim(),
    "object-src 'none'",
    "base-uri 'self'",
    "form-action 'self'",
  ].join('; ')
  return {
    name: 'erp-csp',
    apply: 'build',
    transformIndexHtml: () => [
      { tag: 'meta', attrs: { 'http-equiv': 'Content-Security-Policy', content: csp }, injectTo: 'head-prepend' },
    ],
  }
}

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  let apiOrigin = ''
  try {
    apiOrigin = new URL(env.VITE_API_URL || 'http://localhost:8000/api').origin
  } catch {
    apiOrigin = ''
  }
  return {
    plugins: [vue(), cspPlugin(apiOrigin)],
    resolve: {
      alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) },
    },
    // La imagen del logo (<4 KB no aplica) se mantiene como archivo: CSP img-src 'self'.
    build: { assetsInlineLimit: 0 },
    server: {
      port: 5173,
      headers: {
        'X-Content-Type-Options': 'nosniff',
        'Referrer-Policy': 'no-referrer',
      },
    },
  }
})
