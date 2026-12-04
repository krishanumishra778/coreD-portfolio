import type { Answers, Field } from '../schema/engine'
import { visibleOptions } from '../schema/engine'
import { errorText } from '../lib/copy'

interface Props {
  f: Field; value: unknown; error?: string; eff: Answers; services: string[]
  onChange: (key: string, v: unknown) => void
}

export const fieldId = (key: string) => 'q-' + key.replace(/[^a-z0-9]+/gi, '-')

export function FieldInput({ f, value, error, eff, services, onChange }: Props) {
  const id = fieldId(f.key)
  if (f.type === 'notice') {
    return <div className="notice" role="note"><p>{f.notice}</p></div>
  }
  const helpId = f.help ? id + '-help' : undefined
  const errId = error ? id + '-err' : undefined
  const describedBy = [helpId, errId].filter(Boolean).join(' ') || undefined
  const req = f.required ? <span className="req"> (required)</span> : <span className="opt"> (optional)</span>
  const err = error ? <p className="field-error" id={errId}><span aria-hidden="true">!</span> {errorText(f, error)}</p> : null
  const help = f.help ? <p className="help" id={helpId}>{f.help}</p> : null

  if (f.type === 'single' || f.type === 'multi') {
    const opts = visibleOptions(f, eff, services)
    const multi = f.type === 'multi'
    const cur = multi ? (Array.isArray(value) ? (value as string[]) : []) : value
    return (
      <fieldset className={'field choice' + (error ? ' has-error' : '')} id={id} aria-describedby={describedBy} tabIndex={-1}>
        <legend>{f.label}{req}</legend>
        {help}
        {err}
        <div className={'options' + (opts.length > 4 ? ' options-grid' : '')}>
          {opts.map((o) => {
            const checked = multi ? (cur as string[]).includes(o.v) : cur === o.v
            return (
              <label key={o.v} className={'option' + (checked ? ' is-checked' : '')}>
                <input
                  type={multi ? 'checkbox' : 'radio'}
                  name={id}
                  value={o.v}
                  checked={checked}
                  aria-invalid={error ? true : undefined}
                  onChange={(e) => {
                    if (!multi) return onChange(f.key, o.v)
                    const list = new Set(cur as string[])
                    if (e.target.checked) list.add(o.v); else list.delete(o.v)
                    onChange(f.key, [...list])
                  }}
                />
                <span className="option-box" aria-hidden="true" />
                <span className="option-label">{o.l}</span>
              </label>
            )
          })}
        </div>
      </fieldset>
    )
  }

  if (f.type === 'ack') {
    const text = f.notice ?? f.help
    const noteId = text ? id + '-note' : undefined
    return (
      <div className={'field ack' + (error ? ' has-error' : '')}>
        {text && <div className="notice notice-fee" id={noteId}><p>{text}</p></div>}
        {err}
        <label className={'option' + (value === true ? ' is-checked' : '')}>
          <input id={id} type="checkbox" checked={value === true} aria-describedby={[noteId, errId].filter(Boolean).join(' ') || undefined} aria-invalid={error ? true : undefined}
            onChange={(e) => onChange(f.key, e.target.checked)} />
          <span className="option-box" aria-hidden="true" />
          <span className="option-label">{f.label}{f.required ? <span className="req"> (required)</span> : null}</span>
        </label>
      </div>
    )
  }

  const common = {
    id, 'aria-describedby': describedBy, 'aria-invalid': error ? true : undefined, required: f.required,
  }
  let control
  if (f.type === 'select') {
    control = (
      <select {...common} value={(value as string) ?? ''} onChange={(e) => onChange(f.key, e.target.value)}>
        {!f.default && <option value="">Choose…</option>}
        {visibleOptions(f, eff, services).map((o) => <option key={o.v} value={o.v}>{o.l}</option>)}
      </select>
    )
  } else if (f.type === 'textarea') {
    const n = typeof value === 'string' ? [...value].length : 0
    const max = f.max ?? 2000
    control = (
      <>
        <textarea {...common} rows={4} maxLength={max} value={(value as string) ?? ''} onChange={(e) => onChange(f.key, e.target.value)} />
        <p className={'count' + (n > max * 0.9 ? ' near' : '')} aria-live={n > max * 0.9 ? 'polite' : 'off'}>{n.toLocaleString('en-US')} / {max.toLocaleString('en-US')}</p>
      </>
    )
  } else {
    const t = f.type
    const type = t === 'email' ? 'email' : t === 'tel' ? 'tel' : t === 'url' ? 'url' : t === 'date' ? 'date' : 'text'
    const auto: Record<string, string> = {
      'contact.name': 'name', 'contact.email': 'email', 'contact.phone': 'tel', 'contact.company': 'organization',
      'contact.position': 'organization-title', 'contact.website': 'url', 'contact.region': 'country-name',
    }
    control = (
      <input {...common} type={type} value={value === undefined || value === null ? '' : String(value)}
        inputMode={t === 'number' ? 'decimal' : undefined} maxLength={t === 'number' ? 15 : f.max ?? 200}
        autoComplete={auto[f.key] ?? 'off'} spellCheck={t === 'text' ? undefined : false}
        placeholder={t === 'url' ? 'https://' : undefined}
        onChange={(e) => onChange(f.key, e.target.value)} />
    )
  }
  return (
    <div className={'field' + (error ? ' has-error' : '') + (f.type === 'number' ? ' field-number' : '')}>
      <label htmlFor={id}>{f.label}{req}</label>
      {help}
      {err}
      {control}
    </div>
  )
}
