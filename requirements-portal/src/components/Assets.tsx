import { useRef, useState } from 'react'
import type { UploadPolicy } from '../lib/api'
import { bytes, uploadReason } from '../lib/copy'
import type { UploadItem } from '../lib/useUploads'
import { isUrl, schema, serviceDef } from '../schema/engine'

export interface LinkItem { url: string; label: string; service: string | null }

interface Props {
  services: string[]; policy: UploadPolicy | null; items: UploadItem[]; links: LinkItem[]
  onAdd: (f: File, category: string, service: string | null) => void
  onRemove: (key: string) => void; onRetry: (key: string) => void
  onLinks: (l: LinkItem[]) => void
  verifyBox: React.ReactNode
}

const accept: Record<string, string> = {
  logo: '.png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp',
  image: '.png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp',
  video: '.mp4,video/mp4',
  document: '.pdf,application/pdf',
}

const addLabel: Record<string, string> = { logo: 'Add logo', image: 'Add images', video: 'Add MP4 video', document: 'Add PDF documents' }

const stateText = (i: UploadItem) => {
  switch (i.state) {
    case 'queued': return 'Waiting…'
    case 'uploading': return `Uploading ${Math.floor((i.sent / Math.max(1, i.size)) * 100)}%`
    case 'checking': return 'Checking the file…'
    case 'pending_review': return 'Received. Our team checks files before opening them.'
    case 'available': return 'Received.'
    case 'failed': return 'Upload stopped. ' + (uploadReason[i.reason ?? ''] ?? 'Try again.')
    case 'rejected': return 'Not accepted. ' + (uploadReason[i.reason ?? ''] ?? 'This file can’t be used.')
  }
}

export function Assets({ services, policy, items, links, onAdd, onRemove, onRetry, onLinks, verifyBox }: Props) {
  const inputs = useRef<Record<string, HTMLInputElement | null>>({})
  const [svc, setSvc] = useState<string>('')
  const [url, setUrl] = useState('')
  const [label, setLabel] = useState('')
  const [linkErr, setLinkErr] = useState<string | null>(null)
  const maxLinks = policy?.max_links ?? schema.uploads.maxLinks
  const mb = (k: string) => bytes(policy?.max_bytes?.[k] ?? schema.uploads.kinds[k].maxBytes)
  const multi = services.length > 1
  const total = items.filter((i) => i.state !== 'rejected').reduce((n, i) => n + i.size, 0)
  const uploadsOff = policy && !policy.enabled

  const addLink = () => {
    const u = url.trim()
    if (!/^https:\/\//i.test(u) || !isUrl(u) || u.length > 500) return setLinkErr('Enter a full https:// link, for example a shared Google Drive or Dropbox folder.')
    if (links.some((l) => l.url === u)) return setLinkErr('You’ve already added this link.')
    if (links.length >= maxLinks) return setLinkErr(`You can add up to ${maxLinks} links.`)
    onLinks([...links, { url: u, label: label.trim().slice(0, 120), service: svc || null }])
    setUrl(''); setLabel(''); setLinkErr(null)
  }

  return (
    <div className="assets">
      {multi && (
        <div className="field">
          <label htmlFor="asset-svc">These files and links relate to</label>
          <select id="asset-svc" value={svc} onChange={(e) => setSvc(e.target.value)}>
            <option value="">The whole brief</option>
            {services.map((s) => <option key={s} value={s}>{serviceDef(s)?.label}</option>)}
          </select>
        </div>
      )}

      <section aria-labelledby="files-h" className="block">
        <h3 id="files-h" className="h3">Files</h3>
        <p className="help">Logos and images: PNG, JPEG or WebP up to {mb('image')}. Video: MP4 up to {mb('video')}. Documents: PDF up to {mb('pdf')}.
          Up to {policy?.max_files ?? schema.uploads.maxFiles} files, {bytes(policy?.max_total_bytes ?? schema.uploads.maxTotalBytes)} in total.</p>
        <div className="notice" role="note"><p>Please remove personal, financial or confidential details from documents before uploading, and don’t upload passwords, keys or security logs.</p></div>
        {uploadsOff ? (
          <p className="notice">File uploads are switched off right now. You can add links below instead.</p>
        ) : (
          <>
            {verifyBox}
            <div className="upload-buttons">
              {schema.uploads.categories.map((c) => (
                <span key={c.id}>
                  <input ref={(el) => { inputs.current[c.id] = el }} id={'file-' + c.id} className="sr-only" type="file" tabIndex={-1} aria-hidden="true"
                    accept={accept[c.id]} multiple={c.id !== 'logo'}
                    onChange={(e) => { [...(e.target.files ?? [])].forEach((f) => onAdd(f, c.id, svc || null)); e.target.value = '' }} />
                  <button type="button" className="btn btn-secondary" onClick={() => inputs.current[c.id]?.click()}>
                    <span aria-hidden="true">+</span> {addLabel[c.id] ?? 'Add ' + c.label}
                  </button>
                </span>
              ))}
            </div>
          </>
        )}
        {items.length > 0 && (
          <ul className="files" aria-label="Your files">
            {items.map((i) => {
              const pct = Math.floor((i.sent / Math.max(1, i.size)) * 100)
              const busy = i.state === 'uploading' || i.state === 'queued' || i.state === 'checking'
              return (
                <li key={i.key} className={'file file-' + i.state}>
                  <div className="file-main">
                    <p className="file-name">{i.name}</p>
                    <p className="file-meta">{schema.uploads.categories.find((c) => c.id === i.category)?.label} · {bytes(i.size)}
                      {i.service ? ' · ' + serviceDef(i.service)?.label : ''}</p>
                    {i.state === 'uploading' && <progress max={100} value={pct} aria-label={`Uploading ${i.name}`}>{pct}%</progress>}
                    <p className="file-state" role="status">{stateText(i)}</p>
                  </div>
                  <div className="file-actions">
                    {i.state === 'failed' && <button type="button" className="btn btn-secondary btn-sm" onClick={() => onRetry(i.key)}>Retry<span className="sr-only"> {i.name}</span></button>}
                    <button type="button" className="btn btn-ghost btn-sm" onClick={() => onRemove(i.key)}>
                      {busy ? 'Cancel' : 'Remove'}<span className="sr-only"> {i.name}</span>
                    </button>
                  </div>
                </li>
              )
            })}
          </ul>
        )}
        {total > 0 && <p className="help">{bytes(total)} of {bytes(policy?.max_total_bytes ?? schema.uploads.maxTotalBytes)} used.</p>}
      </section>

      <section aria-labelledby="links-h" className="block">
        <h3 id="links-h" className="h3">Links</h3>
        <p className="help">For large videos, folders or reference sites. Our team opens links manually; nothing is downloaded automatically.</p>
        <div className="link-row">
          <div className={'field' + (linkErr ? ' has-error' : '')}>
            <label htmlFor="link-url">Link <span className="opt">(https only)</span></label>
            {linkErr && <p className="field-error" id="link-err"><span aria-hidden="true">!</span> {linkErr}</p>}
            <input id="link-url" type="url" inputMode="url" placeholder="https://" value={url} maxLength={500}
              aria-invalid={linkErr ? true : undefined} aria-describedby={linkErr ? 'link-err' : undefined}
              onChange={(e) => setUrl(e.target.value)} onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addLink() } }} />
          </div>
          <div className="field">
            <label htmlFor="link-label">What is it? <span className="opt">(optional)</span></label>
            <input id="link-label" type="text" value={label} maxLength={120} onChange={(e) => setLabel(e.target.value)}
              onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addLink() } }} />
          </div>
          <button type="button" className="btn btn-secondary" onClick={addLink}>Add link</button>
        </div>
        {links.length > 0 && (
          <ul className="links" aria-label="Your links">
            {links.map((l) => (
              <li key={l.url}>
                <span className="link-text">{l.label ? <strong>{l.label}: </strong> : null}{l.url}{l.service ? ` · ${serviceDef(l.service)?.label}` : ''}</span>
                <button type="button" className="btn btn-ghost btn-sm" onClick={() => onLinks(links.filter((x) => x.url !== l.url))}>Remove<span className="sr-only"> {l.url}</span></button>
              </li>
            ))}
          </ul>
        )}
      </section>
    </div>
  )
}
