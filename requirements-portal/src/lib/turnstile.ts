/**
 * Cloudflare Turnstile, loaded only when a session is needed (first upload or submit). Without VITE_TURNSTILE_SITE_KEY
 * (local development) a placeholder token is sent; the CRM refuses that in production (CORED_TURNSTILE_MODE cannot be
 * "off" when APP_ENV=production).
 */
declare global {
  interface Window {
    turnstile?: {
      render: (el: HTMLElement, o: Record<string, unknown>) => string
      reset: (id?: string) => void
      remove: (id: string) => void
    }
  }
}

export const SITE_KEY: string = import.meta.env.VITE_TURNSTILE_SITE_KEY ?? ''
let loading: Promise<void> | null = null

function load(): Promise<void> {
  if (window.turnstile) return Promise.resolve()
  loading ??= new Promise((resolve, reject) => {
    const s = document.createElement('script')
    s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit'
    s.async = true
    s.onload = () => resolve()
    s.onerror = () => { loading = null; reject(new Error('turnstile_load')) }
    document.head.appendChild(s)
  })
  return loading
}

/** Renders the widget into `el` and resolves with a single-use token. */
export async function getToken(el: HTMLElement): Promise<string> {
  if (!SITE_KEY) return 'local-development'
  await load()
  return new Promise((resolve, reject) => {
    el.innerHTML = ''
    const id = window.turnstile!.render(el, {
      sitekey: SITE_KEY,
      action: 'requirements',
      theme: 'light',
      'response-field': false,
      callback: (t: string) => resolve(t),
      'error-callback': () => reject(new Error('turnstile_error')),
      'expired-callback': () => window.turnstile?.reset(id),
    })
  })
}
