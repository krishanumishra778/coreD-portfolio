import { useCallback, useRef, useState } from 'react'
import { ApiError, api, sendChunk, type UploadPolicy } from './api'
import { schema } from '../schema/engine'

export type UploadState = 'queued' | 'uploading' | 'checking' | 'pending_review' | 'available' | 'failed' | 'rejected'
export interface UploadItem {
  key: string; file: File; name: string; size: number; category: string; service: string | null
  state: UploadState; sent: number; reason: string | null; id: string | null; chunks: number; nextChunk: number; chunkBytes: number
}

const kindFor = (category: string) => schema.uploads.categories.find((c) => c.id === category)?.kinds[0] ?? 'image'

/** Client-side pre-checks only; the server re-checks type by signature, size, count and total. */
export function precheck(file: File, category: string, items: UploadItem[], policy: UploadPolicy | null): string | null {
  const kind = kindFor(category)
  const k = schema.uploads.kinds[kind]
  const ext = file.name.split('.').pop()?.toLowerCase() ?? ''
  if (!k.ext.includes(ext)) return 'file_type'
  if (file.type && !k.mime.includes(file.type)) return 'file_type'
  const max = policy?.max_bytes?.[kind] ?? k.maxBytes
  if (file.size <= 0 || file.size > max) return 'file_size'
  const live = items.filter((i) => i.state !== 'rejected')
  if (live.length >= (policy?.max_files ?? schema.uploads.maxFiles)) return 'session_limit'
  if (live.reduce((n, i) => n + i.size, 0) + file.size > (policy?.max_total_bytes ?? schema.uploads.maxTotalBytes)) return 'session_limit'
  return null
}

const transient = (e: unknown) => e instanceof ApiError && (e.status === 0 || e.status >= 500 || e.status === 429)
const wait = (ms: number) => new Promise((r) => setTimeout(r, ms))

export function useUploads(ensureSession: () => Promise<string>) {
  const [items, setItems] = useState<UploadItem[]>([])
  const aborts = useRef(new Map<string, AbortController>())
  const itemsRef = useRef(items)
  itemsRef.current = items

  const patch = useCallback((key: string, p: Partial<UploadItem>) => {
    setItems((list) => list.map((i) => (i.key === key ? { ...i, ...p } : i)))
  }, [])

  const run = useCallback(async (key: string) => {
    let it = itemsRef.current.find((i) => i.key === key)
    if (!it) return
    const ctl = new AbortController()
    aborts.current.set(key, ctl)
    try {
      const s = await ensureSession()
      if (!it.id) {
        patch(key, { state: 'uploading', reason: null, sent: 0 })
        const r = await api.initUpload(s, { category: it.category, name: it.name, size: it.size, type: it.file.type, service: it.service })
        it = { ...it, id: r.id, chunks: r.chunks, chunkBytes: r.chunk_bytes, nextChunk: 0 }
        patch(key, { id: r.id, chunks: r.chunks, chunkBytes: r.chunk_bytes, nextChunk: 0 })
      } else {
        patch(key, { state: 'uploading', reason: null })
      }
      for (let i = it.nextChunk; i < it.chunks; i++) {
        const start = i * it.chunkBytes
        const blob = it.file.slice(start, Math.min(it.size, start + it.chunkBytes))
        for (let attempt = 0; ; attempt++) {
          try {
            await sendChunk(s, it.id!, i, blob, (loaded) => patch(key, { sent: start + loaded }), ctl.signal)
            break
          } catch (e) {
            if ((e as Error).name === 'AbortError' || !transient(e) || attempt >= 3) throw e
            await wait(800 * 2 ** attempt)
          }
        }
        patch(key, { nextChunk: i + 1, sent: Math.min(it.size, start + it.chunkBytes) })
      }
      patch(key, { state: 'checking' })
      const done = await api.complete(s, it.id!)
      const f = done.file
      patch(key, { state: f.state === 'rejected' ? 'rejected' : (f.state as UploadState), reason: f.reason })
    } catch (e) {
      if ((e as Error).name === 'AbortError') return
      const code = e instanceof ApiError ? e.code : 'network'
      const hard = e instanceof ApiError && e.status === 422 && !it?.id
      patch(key, { state: hard ? 'rejected' : 'failed', reason: code })
    } finally {
      aborts.current.delete(key)
    }
  }, [ensureSession, patch])

  const add = useCallback((file: File, category: string, service: string | null, policy: UploadPolicy | null) => {
    const err = precheck(file, category, itemsRef.current, policy)
    const key = crypto.randomUUID ? crypto.randomUUID() : String(Math.random()).slice(2)
    const item: UploadItem = { key, file, name: file.name, size: file.size, category, service, state: err ? 'rejected' : 'queued',
      sent: 0, reason: err, id: null, chunks: 0, nextChunk: 0, chunkBytes: 0 }
    itemsRef.current = [...itemsRef.current, item]
    setItems(itemsRef.current)
    if (!err) void run(key)
  }, [run])

  /** Cancel an upload in progress, or remove a finished one. The server copy is deleted too. */
  const remove = useCallback(async (key: string) => {
    aborts.current.get(key)?.abort()
    const it = itemsRef.current.find((i) => i.key === key)
    setItems((list) => list.filter((i) => i.key !== key))
    if (it?.id) {
      try { await api.remove(await ensureSession(), it.id) } catch { /* draft files also expire on the server */ }
    }
  }, [ensureSession])

  const retry = useCallback((key: string) => { void run(key) }, [run])
  const reset = useCallback(() => { aborts.current.forEach((a) => a.abort()); setItems([]) }, [])

  return { items, add, remove, retry, reset }
}
