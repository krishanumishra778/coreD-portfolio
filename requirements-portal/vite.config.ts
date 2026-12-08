import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// Local development proxies the CRM API so the browser stays same-origin. The proxy presents the production portal
// origin, because the CRM's CORS allowlist only accepts exact https origins. Production builds call VITE_API_BASE directly.
const crm = process.env.CORED_CRM_DEV ?? 'http://127.0.0.1:8088'

export default defineConfig({
  plugins: [react()],
  server: {
    port: 5173,
    proxy: {
      '/cored/api/requirements': { target: crm, changeOrigin: true, headers: { Origin: 'https://requirements.coredhristi.com' } },
    },
  },
  preview: {
    port: 4173,
    // same CSP as public/.htaccess (connect-src 'self' because preview proxies the API)
    headers: { 'Content-Security-Policy': "default-src 'self'; script-src 'self' https://challenges.cloudflare.com; frame-src https://challenges.cloudflare.com; connect-src 'self'; img-src 'self' data: blob:; style-src 'self'; font-src 'self'; object-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'" },
    proxy: {
      '/cored/api/requirements': { target: crm, changeOrigin: true, headers: { Origin: 'https://requirements.coredhristi.com' } },
    },
  },
  // two pages: the form (index.html) and the static privacy notice (privacy.html, no JavaScript)
  build: { sourcemap: false, target: 'es2020', rollupOptions: { input: { main: 'index.html', privacy: 'privacy.html' } } },
  test: { environment: 'node', include: ['tests/**/*.test.ts'] },
} as never)
