import { useEffect, useRef, useState } from 'react'

/**
 * Short welcome reveal (Hon Tran-style line rise, ~1.1 s in total). Content and the CTA are in the DOM and usable from
 * the first frame; any key, click or the Skip button finishes the animation at once; prefers-reduced-motion skips it.
 */
export function Welcome({ onStart, privacyUrl }: { onStart: () => void; privacyUrl: string }) {
  const reduce = typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
  const [playing, setPlaying] = useState(!reduce)
  const cta = useRef<HTMLButtonElement>(null)
  useEffect(() => {
    if (!playing) return
    const stop = () => setPlaying(false)
    const t = setTimeout(stop, 1400)
    window.addEventListener('keydown', stop, { once: true })
    window.addEventListener('pointerdown', stop, { once: true })
    return () => { clearTimeout(t); window.removeEventListener('keydown', stop); window.removeEventListener('pointerdown', stop) }
  }, [playing])

  const words = ['Welcome to', 'CoreDhristi']
  return (
    <section className={'welcome' + (playing ? ' is-playing' : ' is-done')} aria-labelledby="welcome-title">
      <div className="welcome-inner">
        <p className="eyebrow">Project requirements</p>
        <h1 id="welcome-title" className="display" aria-label="Welcome to CoreDhristi">
          {words.map((w, i) => (
            <span className="line" key={w} aria-hidden="true"><span style={{ animationDelay: `${i * 70}ms` }}>{w}</span></span>
          ))}
        </h1>
        <div className="welcome-body">
          <p className="lede">Tell us what you want to build, automate or secure. We’ll review your brief and come back with questions, a proposed scope and an estimate.</p>
          <ul className="facts">
            <li><strong>5–10 minutes.</strong> Only questions marked required are required.</li>
            <li><strong>No account.</strong> Your answers stay in this tab until you send them.</li>
            <li><strong>No commitment.</strong> Sending a brief doesn’t place an order or charge you.</li>
          </ul>
          <div className="welcome-actions">
            <button ref={cta} type="button" className="btn btn-primary btn-lg" onClick={onStart}>
              Start your brief <span className="arrow" aria-hidden="true">→</span>
            </button>
            {playing && <button type="button" className="btn-text" onClick={() => setPlaying(false)}>Skip intro</button>}
          </div>
          <p className="welcome-note"><a href={privacyUrl}>How we use your details</a></p>
        </div>
      </div>
    </section>
  )
}
