/**
 * Calls to the CRM requirements API (crm.coredhristi.com/cored/api/requirements/*). In development Vite proxies the
 * same path. Nothing here logs answers or contact details; errors carry codes only.
 */
const BASE = (import.meta.env.VITE_API_BASE ?? '').replace(/\/$/, '') + '/cored/api/requirements'

export class ApiError extends Error {
  constructor(public code: string, public status: number, public body: Record<string, unknown> = {}) {
    super(code)
  }
}

export interface UploadPolicy {
  chunk_bytes: number; max_files: number; max_total_bytes: number; max_bytes: Record<string, number>; max_links: number; enabled: boolean
}
export interface SessionInfo { session: string; expires_at: string; uploads: UploadPolicy; schema_version: string }
export interface ServerFile { id: string; state: string; reason: string | null; bytes: number; name: string; category: string }
export interface SubmitResult { ok: boolean; status: string; receipt?: string; errors?: Record<string, string> }

async function post<T>(path: string, body: unknown, session?: string, signal?: AbortSignal): Promise<T> {
  let res: Response
  try {
    res = await fetch(BASE + path, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', ...(session ? { 'X-Requirement-Session': session } : {}) },
      body: JSON.stringify(body),
      credentials: 'omit',
      cache: 'no-store',
      signal,
    })
  } catch (e) {
    if ((e as Error).name === 'AbortError') throw e
    throw new ApiError('network', 0)
  }
  let data: Record<string, unknown> = {}
  try { data = await res.json() } catch { /* non-JSON error page */ }
  if (!res.ok && !(path === '' && res.status === 422)) throw new ApiError(String(data.error ?? data.status ?? 'http_' + res.status), res.status, data)
  return data as T
}

export const api = {
  session: (turnstileToken: string) => post<SessionInfo & { ok: boolean }>('/session', { turnstile_token: turnstileToken }),
  initUpload: (s: string, b: { category: string; name: string; size: number; type: string; service: string | null }) =>
    post<{ ok: boolean; id: string; chunk_bytes: number; chunks: number }>('/uploads', b, s),
  complete: (s: string, id: string) => post<{ ok: boolean; file: ServerFile }>('/uploads/complete', { id }, s),
  remove: (s: string, id: string) => post<{ ok: boolean }>('/uploads/remove', { id }, s),
  submit: (s: string, body: unknown) => post<SubmitResult>('', body, s),
}

/** One chunk over XHR so the UI gets byte-level progress and a real cancel. */
export function sendChunk(s: string, id: string, index: number, blob: Blob, onProgress: (loaded: number) => void, signal: AbortSignal): Promise<void> {
  return new Promise((resolve, reject) => {
    const x = new XMLHttpRequest()
    x.open('POST', BASE + '/uploads/chunk')
    x.setRequestHeader('Content-Type', 'application/octet-stream')
    x.setRequestHeader('X-Requirement-Session', s)
    x.setRequestHeader('X-Upload-Id', id)
    x.setRequestHeader('X-Chunk-Index', String(index))
    x.upload.onprogress = (e) => onProgress(e.loaded)
    x.onload = () => {
      if (x.status >= 200 && x.status < 300) return resolve()
      let code = 'http_' + x.status
      try { code = JSON.parse(x.responseText).error ?? code } catch { /* ignore */ }
      reject(new ApiError(code, x.status))
    }
    x.onerror = () => reject(new ApiError('network', 0))
    x.onabort = () => reject(new DOMException('Aborted', 'AbortError'))
    signal.addEventListener('abort', () => x.abort(), { once: true })
    x.send(blob)
  })
}

export function newRequestId(): string {
  const b = new Uint8Array(18)
  crypto.getRandomValues(b)
  return btoa(String.fromCharCode(...b)).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '')
}
