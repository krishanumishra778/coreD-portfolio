import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import logo from './assets/coreD.svg'
import { Assets, type LinkItem } from './components/Assets'
import { Confirm, type ConfirmRequest } from './components/Confirm'
import { FieldInput, fieldId } from './components/FieldInput'
import { Welcome } from './components/Welcome'
import { ApiError, api, newRequestId, type SessionInfo } from './lib/api'
import { errorText } from './lib/copy'
import { getToken, SITE_KEY } from './lib/turnstile'
import { useUploads } from './lib/useUploads'
import { normaliseServices, schema, serviceDef, validate, type Answers, type Errors, type Field } from './schema/engine'

const PRIVACY_URL: string = import.meta.env.VITE_PRIVACY_URL ?? '/privacy'
const NO_COMMITMENT = 'Sending this brief doesn’t place an order, charge you, buy a domain, set up hosting or infrastructure, or authorise any security testing.'

type Step = 'welcome' | 'services' | `sec:${string}` | 'assets' | 'review' | 'done'
interface Done { receipt: string; at: Date; services: string[] }

export default function App() {
  const [step, setStep] = useState<Step>('welcome')
  const [services, setServices] = useState<string[]>([])
  const [primary, setPrimary] = useState<string | null>(null)
  const [answers, setAnswers] = useState<Answers>({})
  const [shownErrors, setShownErrors] = useState<Errors>({})
  const [summary, setSummary] = useState<string | null>(null)
  const [links, setLinks] = useState<LinkItem[]>([])
  const [consent, setConsent] = useState({ notice: false, marketing: false })
  const [honeypot, setHoneypot] = useState('')
  const [requestId, setRequestId] = useState(newRequestId)
  const [fromReview, setFromReview] = useState(false)
  const [submitting, setSubmitting] = useState(false)
  const [done, setDone] = useState<Done | null>(null)
  const [confirm, setConfirm] = useState<ConfirmRequest | null>(null)
  const [session, setSession] = useState<SessionInfo | null>(null)
  const [verifyState, setVerifyState] = useState<'idle' | 'working' | 'error'>('idle')
  const verifyEl = useRef<HTMLDivElement>(null)
  const sessionPromise = useRef<Promise<string> | null>(null)
  const heading = useRef<HTMLHeadingElement>(null)
  const summaryRef = useRef<HTMLDivElement>(null)

  /** One verification per brief (Turnstile → session token held in memory only). */
  const ensureSession = useCallback((): Promise<string> => {
    if (session && new Date(session.expires_at).getTime() - Date.now() > 60_000) return Promise.resolve(session.session)
    sessionPromise.current ??= (async () => {
      setVerifyState('working')
      try {
        const token = await getToken(verifyEl.current ?? document.body)
        const s = await api.session(token)
        setSession(s)
        setVerifyState('idle')
        return s.session
      } catch (e) {
        setVerifyState('error')
        throw e instanceof ApiError ? e : new ApiError('verification_failed', 0)
      } finally {
        sessionPromise.current = null
      }
    })()
    return sessionPromise.current
  }, [session])
  const uploads = useUploads(ensureSession)

  const [walk, prim] = useMemo(() => {
    const [w, p, err] = normaliseServices(services, primary)
    return err ? [[], null] : [w, p]
  }, [services, primary])
  const v = useMemo(() => validate(walk, answers), [walk, answers])
  const steps: Step[] = useMemo(() => ['services', ...v.sections.map((s) => `sec:${s}` as Step), 'assets', 'review'], [v.sections])
  const idx = steps.indexOf(step)
  const dirty = services.length > 0 || Object.keys(answers).length > 0

  // Keep the user on a valid step if an earlier answer hides the section they're on.
  useEffect(() => {
    if (step.startsWith('sec:') && !steps.includes(step)) setStep('review')
  }, [step, steps])

  // Warn before closing the tab with an unsent brief (no browser storage is used, so it would be lost).
  useEffect(() => {
    if (!dirty || step === 'done') return
    const h = (e: BeforeUnloadEvent) => { e.preventDefault(); e.returnValue = '' }
    window.addEventListener('beforeunload', h)
    return () => window.removeEventListener('beforeunload', h)
  }, [dirty, step])

  // Move focus to the new screen's heading so keyboard and screen-reader users start at the top.
  useEffect(() => {
    if (step === 'welcome') return
    heading.current?.focus({ preventScroll: true })
    window.scrollTo({ top: 0, behavior: 'instant' as ScrollBehavior })
  }, [step])

  // Apply schema defaults (e.g. currency) when a section is first shown.
  useEffect(() => {
    if (!step.startsWith('sec:')) return
    const fs = v.fieldsBySection[step.slice(4)] ?? []
    const add: Answers = {}
    for (const f of fs) if (f.default && answers[f.key] === undefined) add[f.key] = f.default
    if (Object.keys(add).length) setAnswers((a) => ({ ...add, ...a }))
  }, [step, v.fieldsBySection, answers])

  const go = (s: Step) => { setShownErrors({}); setSummary(null); setStep(s) }
  const setAnswer = (key: string, val: unknown) => {
    setAnswers((a) => ({ ...a, [key]: val }))
    if (shownErrors[key]) setShownErrors((e) => { const n = { ...e }; delete n[key]; return n })
  }

  const showErrors = (errs: Errors, msg: string) => {
    setShownErrors(errs)
    setSummary(msg)
    requestAnimationFrame(() => summaryRef.current?.focus())
  }

  const next = () => {
    if (step === 'services') {
      if (!walk.length) return showErrors({ services: 'required' }, 'Choose at least one service, or “Help me choose”.')
    }
    if (step.startsWith('sec:')) {
      const keys = new Set((v.fieldsBySection[step.slice(4)] ?? []).map((f) => f.key))
      const errs = Object.fromEntries(Object.entries(v.errors).filter(([k]) => keys.has(k)))
      if (Object.keys(errs).length) return showErrors(errs, `There ${Object.keys(errs).length === 1 ? 'is 1 answer' : `are ${Object.keys(errs).length} answers`} to fix on this page.`)
    }
    if (fromReview && step !== 'services') { setFromReview(false); return go('review') }
    const after = idx >= 0 ? steps[idx + 1] : steps[0]
    go(after ?? 'review')
  }
  const back = () => {
    if (fromReview) { setFromReview(false); return go('review') }
    go(idx > 0 ? steps[idx - 1] : 'welcome')
  }

  const toggleService = (id: string) => {
    if (id === 'help') return setServices((s) => (s.includes('help') ? [] : ['help']))
    const on = services.includes(id)
    const nextList = on ? services.filter((s) => s !== id) : [...services.filter((s) => s !== 'help'), id]
    const removed = on ? [id] : services.includes('help') ? ['help'] : []
    const lose = removed.flatMap((sid) => (serviceDef(sid)?.sections ?? []).flatMap((sec) => schema.sections[sec].fields.map((f) => f.key)))
      .filter((k) => answers[k] !== undefined && answers[k] !== '' && !(Array.isArray(answers[k]) && (answers[k] as unknown[]).length === 0))
    const apply = () => {
      setServices(nextList)
      if (primary && !nextList.includes(primary)) setPrimary(null)
      if (lose.length) setAnswers((a) => { const n = { ...a }; for (const k of lose) delete n[k]; return n })
      setShownErrors({}); setSummary(null)
    }
    if (lose.length) {
      setConfirm({ title: `Remove ${removed.map((r) => serviceDef(r)?.label).join(', ')}?`,
        body: `You’ve answered ${lose.length} question${lose.length === 1 ? '' : 's'} for this service. Removing it discards those answers.`,
        confirm: 'Remove and discard', onConfirm: apply })
    } else apply()
  }

  const startOver = () => setConfirm({
    title: 'Start over?', body: 'This clears every answer, file and link in this brief. It can’t be undone.', confirm: 'Clear and start over',
    onConfirm: () => {
      uploads.items.forEach((i) => void uploads.remove(i.key))
      setServices([]); setPrimary(null); setAnswers({}); setLinks([]); setConsent({ notice: false, marketing: false })
      setRequestId(newRequestId()); setDone(null); setFromReview(false); go('welcome')
    },
  })

  const busyUploads = uploads.items.some((i) => ['queued', 'uploading', 'checking'].includes(i.state))
  const goodFiles = uploads.items.filter((i) => i.state === 'pending_review' || i.state === 'available')

  const submit = async () => {
    if (!consent.notice) return showErrors({ 'consent.notice': 'required' }, 'Confirm you’ve read how we use your details.')
    if (Object.keys(v.errors).length) {
      const first = v.sections.find((s) => (v.fieldsBySection[s] ?? []).some((f) => v.errors[f.key]))
      return showErrors({ ...v.errors }, `Some answers need attention${first ? ` in “${schema.sections[first].title}”` : ''}. Use Edit to fix them.`)
    }
    if (busyUploads) return showErrors({}, 'Wait for your files to finish uploading, or cancel them.')
    setSubmitting(true); setSummary(null)
    const body = {
      request_id: requestId, schema_version: schema.version, notice_version: schema.noticeVersion,
      services: walk, primary_service: prim, answers: v.answers,
      consent: { processing_notice: true, marketing: consent.marketing },
      attachments: goodFiles.map((i) => ({ id: i.id, service: i.service })),
      links: links.map((l) => ({ url: l.url, label: l.label || null, service: l.service })),
      website: honeypot,
    }
    try {
      let s = await ensureSession()
      let r
      try { r = await api.submit(s, body) } catch (e) {
        if (!(e instanceof ApiError && e.status === 401) || goodFiles.length) throw e
        setSession(null); s = await ensureSession(); r = await api.submit(s, body)
      }
      if (r.ok && r.receipt) {
        setDone({ receipt: r.receipt, at: new Date(), services: walk })
        go('done')
      } else if (r.errors) {
        const errs = r.errors
        const msg = errs.attachments ? 'One of your files can’t be attached any more. Remove it and upload it again.'
          : errs.links ? 'One of your links isn’t valid. Links must start with https://.'
          : 'Some answers need attention. Use Edit to fix them.'
        showErrors(errs, msg)
      } else showErrors({}, 'We couldn’t send your brief. Please try again.')
    } catch (e) {
      const code = e instanceof ApiError ? e.code : 'network'
      const msg: Record<string, string> = {
        schema_version: 'This form was updated while you were filling it in. Copy anything long you’ve written, then refresh the page.',
        rate_limited: 'Too many attempts. Wait a few minutes, then press Send again. Your answers are still here.',
        verification_failed: 'We couldn’t confirm you’re human. Try the check again, then press Send.',
        session: 'Your session ended. Refresh the page to start again.',
        conflict: 'This brief was already sent from another window.',
        network: 'The connection dropped before we got your brief. Your answers are still here; press Send again.',
      }
      showErrors({}, msg[code] ?? (e instanceof ApiError && e.status === 409 ? msg.conflict : 'We couldn’t send your brief. Your answers are still here; please try again.'))
    } finally {
      setSubmitting(false)
    }
  }

  const anotherProject = () => {
    uploads.reset()
    setServices([]); setPrimary(null); setLinks([]); setConsent({ notice: false, marketing: false }); setRequestId(newRequestId())
    // keep contact details for a second project from the same person; drop everything else
    setAnswers((a) => Object.fromEntries(Object.entries(a).filter(([k]) => k.startsWith('contact.'))))
    setDone(null); go('services')
  }

  // ------------------------------------------------------------------ render helpers
  const errorList = Object.entries(shownErrors)
  const fieldOf = (key: string): Field | undefined => Object.values(schema.sections).flatMap((s) => s.fields).find((f) => f.key === key)
  const Summary = summary ? (
    <div className="error-summary" role="alert" tabIndex={-1} ref={summaryRef} aria-labelledby="err-sum-h">
      <h2 id="err-sum-h" className="h3">{summary}</h2>
      {errorList.length > 0 && step !== 'review' && (
        <ul>
          {errorList.map(([k, code]) => {
            const f = fieldOf(k)
            return <li key={k}><a href={'#' + fieldId(k)} onClick={(e) => { e.preventDefault(); const el = document.getElementById(fieldId(k)); el?.focus(); el?.scrollIntoView({ block: 'center' }) }}>
              {f ? `${f.label}: ` : ''}{errorText(f, code)}</a></li>
          })}
        </ul>
      )}
    </div>
  ) : null

  const progress = idx >= 0 && step !== 'done' ? (
    <div className="progress" aria-label="Progress">
      <p className="progress-text">Step {idx + 1} of {steps.length}<span className="progress-note"> · steps can change with your answers</span></p>
      <div className="bar" aria-hidden="true"><span style={{ width: `${((idx + 1) / steps.length) * 100}%` }} /></div>
    </div>
  ) : null

  const section = step.startsWith('sec:') ? schema.sections[step.slice(4)] : null
  const svcOfSection = section?.service ? serviceDef(section.service)?.label : section ? 'Contact and budget' : null
  const verifyBox = (
    <div className="verify" aria-live="polite">
      <div ref={verifyEl} className="turnstile" />
      {verifyState === 'working' && SITE_KEY && <p className="help">Checking you’re human before we accept files…</p>}
      {verifyState === 'error' && <p className="field-error">We couldn’t complete the check. <button type="button" className="btn-text" onClick={() => void ensureSession().catch(() => undefined)}>Try again</button></p>}
    </div>
  )

  let title = ''
  let kicker = ''
  let lede: React.ReactNode = null
  let content: React.ReactNode = null
  let nav: React.ReactNode = null
  const navButtons = (nextLabel = 'Continue') => (
    <div className="nav">
      <button type="button" className="btn btn-secondary" onClick={back}><span className="arrow back" aria-hidden="true">←</span> {fromReview ? 'Back to review' : 'Back'}</button>
      <button type="button" className="btn btn-primary" onClick={next}>{fromReview && step !== 'services' ? 'Save and return to review' : nextLabel} <span className="arrow" aria-hidden="true">→</span></button>
    </div>
  )

  if (step === 'services') {
    kicker = 'Start'
    title = 'What can we help with?'
    lede = 'Choose one or more services. We’ll ask a few questions for each.'
    const multi = walk.length > 1 && !walk.includes('help')
    content = (
      <>
        <fieldset className={'field services' + (shownErrors.services ? ' has-error' : '')} id={fieldId('services')} tabIndex={-1}>
          <legend className="sr-only">Services</legend>
          <div className="service-grid">
            {schema.services.map((s) => (
              <label key={s.id} className={'service' + (services.includes(s.id) ? ' is-checked' : '')}>
                <input type="checkbox" checked={services.includes(s.id)} onChange={() => toggleService(s.id)} />
                <span className="option-box" aria-hidden="true" />
                <span className="service-text"><span className="service-name">{s.label}</span><span className="service-sum">{s.summary}</span></span>
              </label>
            ))}
          </div>
          <p className="or"><span>or</span></p>
          <label className={'service service-help' + (services.includes('help') ? ' is-checked' : '')}>
            <input type="checkbox" checked={services.includes('help')} onChange={() => toggleService('help')} aria-describedby="help-note" />
            <span className="option-box" aria-hidden="true" />
            <span className="service-text"><span className="service-name">{schema.help.label}</span><span className="service-sum" id="help-note">{schema.help.summary} This replaces any services selected above.</span></span>
          </label>
        </fieldset>
        {multi && (
          <fieldset className="field choice">
            <legend>Which matters most right now? <span className="opt">(optional)</span></legend>
            <p className="help">We’ll ask about it first.</p>
            <div className="options options-grid">
              {[...walk].sort((a, b) => schema.serviceOrder.indexOf(a) - schema.serviceOrder.indexOf(b)).map((s) => (
                <label key={s} className={'option' + (prim === s ? ' is-checked' : '')}>
                  <input type="radio" name="primary" checked={prim === s} onChange={() => setPrimary(s)} />
                  <span className="option-box" aria-hidden="true" />
                  <span className="option-label">{serviceDef(s)?.label}</span>
                </label>
              ))}
              <label className={'option' + (!prim ? ' is-checked' : '')}>
                <input type="radio" name="primary" checked={!prim} onChange={() => setPrimary(null)} />
                <span className="option-box" aria-hidden="true" />
                <span className="option-label">They’re equally important</span>
              </label>
            </div>
          </fieldset>
        )}
      </>
    )
    nav = navButtons()
  } else if (section) {
    kicker = svcOfSection ?? ''
    title = section.title
    lede = section.intro ?? null
    const fs = v.fieldsBySection[section.id] ?? []
    const currency = (answers['budget.currency'] as string) || 'USD'
    const render = (f: Field) => (
      <FieldInput key={f.key} f={f.type === 'number' && f.key.startsWith('budget.') ? { ...f, label: `${f.label} (${currency})` } : f}
        value={answers[f.key]} error={shownErrors[f.key]} eff={v.answers} services={walk} onChange={setAnswer} />
    )
    const basic = fs.filter((f) => !f.advanced)
    const adv = fs.filter((f) => f.advanced)
    content = (
      <>
        <div className="fields">{basic.map(render)}</div>
        {adv.length > 0 && (
          <details className="more" open={adv.some((f) => answers[f.key] !== undefined && answers[f.key] !== '' || shownErrors[f.key])}>
            <summary>More detail <span className="opt">(optional)</span></summary>
            <div className="fields">{adv.map(render)}</div>
          </details>
        )}
      </>
    )
    nav = navButtons()
  } else if (step === 'assets') {
    kicker = 'Optional'
    title = 'Files and links'
    lede = 'Share a logo, images, a short video, documents or links that help us understand the project. You can skip this step.'
    content = (
      <Assets services={walk.filter((s) => s !== 'help')} policy={session?.uploads ?? null} items={uploads.items} links={links}
        onAdd={(f, c, s) => uploads.add(f, c, s, session?.uploads ?? null)} onRemove={(k) => void uploads.remove(k)} onRetry={uploads.retry}
        onLinks={setLinks} verifyBox={verifyBox} />
    )
    nav = (
      <div className="nav">
        <button type="button" className="btn btn-secondary" onClick={back}><span className="arrow back" aria-hidden="true">←</span> Back</button>
        <button type="button" className="btn btn-primary" onClick={next} disabled={busyUploads} aria-describedby={busyUploads ? 'wait-note' : undefined}>
          {uploads.items.length || links.length ? 'Continue' : 'Skip this step'} <span className="arrow" aria-hidden="true">→</span></button>
        {busyUploads && <p id="wait-note" className="help nav-note">Waiting for uploads to finish.</p>}
      </div>
    )
  } else if (step === 'review') {
    kicker = 'Last step'
    title = 'Check and send'
    lede = 'Review your answers. Use Edit to change anything.'
    const bySvc = [...walk, '_shared'].map((s) => ({ s, secs: v.display.filter((d) => (d.service ?? '_shared') === s) }))
    const secErr = (sid: string) => (v.fieldsBySection[sid] ?? []).some((f) => v.errors[f.key])
    content = (
      <>
        <section className="review-block" aria-labelledby="rv-svc">
          <div className="review-head"><h2 id="rv-svc" className="h3">Services</h2>
            <button type="button" className="btn-text" onClick={() => { setFromReview(true); go('services') }}>Edit<span className="sr-only"> services</span></button></div>
          <p>{walk.map((s) => serviceDef(s)?.label + (s === prim ? ' (most important)' : '')).join(', ')}</p>
        </section>
        {bySvc.map(({ s, secs }) => secs.length > 0 || v.sections.some((sid) => secErr(sid) && (schema.sections[sid].service ?? '_shared') === s) ? (
          <section key={s} className="review-block" aria-labelledby={'rv-' + s}>
            <h2 id={'rv-' + s} className="h3">{s === '_shared' ? 'About you, budget and timing' : serviceDef(s)?.label}</h2>
            {v.sections.filter((sid) => (schema.sections[sid].service ?? '_shared') === s).map((sid) => {
              const d = v.display.find((x) => x.id === sid)
              const bad = secErr(sid)
              if (!d && !bad) return null
              return (
                <div key={sid} className={'review-sec' + (bad ? ' has-error' : '')}>
                  <div className="review-head"><h3 className="h4">{schema.sections[sid].title}</h3>
                    <button type="button" className="btn-text" onClick={() => { setFromReview(true); go(`sec:${sid}`) }}>Edit<span className="sr-only"> {schema.sections[sid].title}</span></button></div>
                  {bad && <p className="field-error"><span aria-hidden="true">!</span> Some answers here need attention.</p>}
                  {d && <dl>{d.items.map((it) => <div key={it.key}><dt>{it.label}</dt><dd>{it.value}</dd></div>)}</dl>}
                </div>
              )
            })}
          </section>
        ) : null)}
        <section className="review-block" aria-labelledby="rv-files">
          <div className="review-head"><h2 id="rv-files" className="h3">Files and links</h2>
            <button type="button" className="btn-text" onClick={() => { setFromReview(true); go('assets') }}>Edit<span className="sr-only"> files and links</span></button></div>
          {goodFiles.length + links.length === 0 ? <p className="muted">None added.</p> : (
            <ul className="plain">{goodFiles.map((i) => <li key={i.key}>{i.name}</li>)}{links.map((l) => <li key={l.url}>{l.label || l.url}</li>)}</ul>
          )}
        </section>
        <section className="review-block consent" aria-labelledby="rv-consent">
          <h2 id="rv-consent" className="h3">Your details</h2>
          <p>We use what you send only to review this request, contact you about it and prepare a proposal. It’s stored in our CRM, where only authorised CoreDhristi staff can see it, and it’s deleted 2 years after you send it. Read the <a href={PRIVACY_URL} target="_blank" rel="noopener">privacy notice<span className="sr-only"> (opens in a new tab)</span></a> for the details, including the service providers we use and how to ask us to delete your details.</p>
          <div className={'field ack' + (shownErrors['consent.notice'] ? ' has-error' : '')}>
            {shownErrors['consent.notice'] && <p className="field-error" id="consent-err"><span aria-hidden="true">!</span> Tick this box to send your brief.</p>}
            <label className={'option' + (consent.notice ? ' is-checked' : '')}>
              <input id={fieldId('consent.notice')} type="checkbox" checked={consent.notice} aria-invalid={shownErrors['consent.notice'] ? true : undefined}
                aria-describedby={shownErrors['consent.notice'] ? 'consent-err' : undefined}
                onChange={(e) => { setConsent((c) => ({ ...c, notice: e.target.checked })); setShownErrors((x) => { const n = { ...x }; delete n['consent.notice']; return n }) }} />
              <span className="option-box" aria-hidden="true" />
              <span className="option-label">I’ve read how CoreDhristi will use these details <span className="req">(required)</span></span>
            </label>
          </div>
          <label className={'option' + (consent.marketing ? ' is-checked' : '')}>
            <input type="checkbox" checked={consent.marketing} onChange={(e) => setConsent((c) => ({ ...c, marketing: e.target.checked }))} />
            <span className="option-box" aria-hidden="true" />
            <span className="option-label">Send me occasional CoreDhristi news and offers <span className="opt">(optional — you can unsubscribe at any time)</span></span>
          </label>
          <div className="hp" aria-hidden="true">
            <label htmlFor="website">Leave this empty</label>
            <input id="website" name="website" type="text" tabIndex={-1} autoComplete="off" value={honeypot} onChange={(e) => setHoneypot(e.target.value)} />
          </div>
          <p className="notice" role="note">{NO_COMMITMENT}</p>
          {verifyBox}
        </section>
      </>
    )
    nav = (
      <div className="nav">
        <button type="button" className="btn btn-secondary" onClick={back}><span className="arrow back" aria-hidden="true">←</span> Back</button>
        <button type="button" className="btn btn-primary" onClick={() => void submit()} disabled={submitting} aria-busy={submitting}>
          {submitting ? 'Sending…' : 'Send my brief'} {!submitting && <span className="arrow" aria-hidden="true">→</span>}</button>
      </div>
    )
  }

  // ------------------------------------------------------------------ layout
  const header = (
    <header className="top">
      <a className="brand" href="https://coredhristi.com/" aria-label="CoreDhristi home"><img src={logo} alt="CoreDhristi" width={1544} height={495} /></a>
      <p className="top-label">Requirements brief</p>
      {dirty && step !== 'done' && step !== 'welcome' && <button type="button" className="btn-text on-dark" onClick={startOver}>Start over</button>}
    </header>
  )

  return (
    <>
      <a className="skip" href="#main">Skip to content</a>
      {header}
      <main id="main" tabIndex={-1}>
        {step === 'welcome' && <Welcome onStart={() => go('services')} privacyUrl={PRIVACY_URL} />}
        {step === 'done' && done && (
          <section className="done" aria-labelledby="done-h">
            <div className="done-inner">
              <p className="eyebrow">Brief received</p>
              <h1 id="done-h" ref={heading} tabIndex={-1} className="h1">Thank you. We have your brief.</h1>
              <div className="receipt" aria-label="Your receipt">
                <p className="receipt-label">Receipt number</p>
                <p className="receipt-ref">{done.receipt}</p>
                <dl>
                  <div><dt>Received</dt><dd>{done.at.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' })}</dd></div>
                  <div><dt>Services</dt><dd>{done.services.map((s) => serviceDef(s)?.label).join(', ')}</dd></div>
                  <div><dt>Files</dt><dd>{goodFiles.length} file{goodFiles.length === 1 ? '' : 's'}, {links.length} link{links.length === 1 ? '' : 's'}</dd></div>
                </dl>
              </div>
              <h2 className="h3">What happens next</h2>
              <ol className="next-steps">
                <li>Our team reviews your brief.</li>
                <li>We contact you to clarify anything open and agree next steps.</li>
                <li>You receive a proposed scope and estimate to approve, change or decline.</li>
              </ol>
              <p className="muted">Quote the receipt number if you contact us about this brief. {NO_COMMITMENT}</p>
              <div className="done-actions">
                <button type="button" className="btn btn-primary" onClick={() => window.print()}>Print or save receipt</button>
                <button type="button" className="btn btn-secondary on-dark" onClick={anotherProject}>Start another project</button>
              </div>
            </div>
          </section>
        )}
        {step !== 'welcome' && step !== 'done' && (
          <div className="stage">
            <aside className="stage-side">
              {progress}
              <p className="eyebrow">{kicker}</p>
              <h1 ref={heading} tabIndex={-1} className="h1">{title}</h1>
              {lede && <p className="lede">{lede}</p>}
            </aside>
            <div className="work">
              {Summary}
              <form onSubmit={(e) => { e.preventDefault(); if (step === 'review') void submit(); else next() }} noValidate>
                {content}
                {nav}
              </form>
            </div>
          </div>
        )}
      </main>
      <Confirm req={confirm} onClose={() => setConfirm(null)} />
    </>
  )
}
