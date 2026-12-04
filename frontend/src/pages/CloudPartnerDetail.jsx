import { useEffect, useState } from "react";
import { Link, useParams } from "react-router-dom";
import { crmApiBase } from "../components/lib/crmConfig.js";
import { fetchPartner } from "../components/lib/crmApi.js";
import "../components/cdx/cdx.css";

const arr = (v) => (Array.isArray(v) ? v : []);

export default function CloudPartnerDetail() {
  const { slug } = useParams();
  const [state, setState] = useState({ status: "loading" });
  useEffect(() => {
    const c = new AbortController(); setState({ status: "loading" });
    fetchPartner({ base: crmApiBase, slug, signal: c.signal }).then((partner) => setState({ status: "ok", partner }))
      .catch((e) => { if (!c.signal.aborted) setState({ status: e.message === "not-found" ? "missing" : "error" }); });
    return () => c.abort();
  }, [slug]);
  if (state.status !== "ok") return (
    <div className="cdx-page"><div className="cdx-wrap">
      <p className="cdx-crumbs"><Link to="/cloud-partners">Cloud partners</Link></p>
      <h1>{state.status === "loading" ? "Loading…" : state.status === "missing" ? "Partner not found" : "Could not load this partner"}</h1>
      <Link className="cdx-btn" to="/cloud-partners">Back to all partners</Link></div></div>);
  const p = state.partner, d = p.details ?? {};
  return (
    <div className="cdx-page"><div className="cdx-wrap">
      <nav className="cdx-crumbs" aria-label="Breadcrumb"><Link to="/">Home</Link> / <Link to="/cloud-partners">Cloud partners</Link> / <span aria-current="page">{p.name}</span></nav>
      {p.is_demo && <span className="cdx-eyebrow cdx-demo">Demo data — not an endorsement</span>}
      <header className="cdx-split">
        <div>
          {d.best_for && <span className="cdx-eyebrow">Best for {d.best_for}</span>}
          <div className="cdx-partner-heading">
            {p.logo_url && <img className="cdx-partner-logo" src={p.logo_url} alt="" width="72" height="44" decoding="async" />}
            <h1>{p.name}</h1>
          </div>
          {p.tagline && <p className="cdx-lead" style={{ fontWeight: 600 }}>{p.tagline}</p>}
          {p.summary && <p className="cdx-lead">{p.summary}</p>}
          {arr(p.tags).length > 0 && <div className="cdx-tags">{arr(p.tags).filter((t) => t !== "demo").map((t) => <span className="cdx-tag" key={t}>{t}</span>)}</div>}
          <div style={{ display: "flex", gap: 10, flexWrap: "wrap", margin: "18px 0" }}>
            <Link className="cdx-btn" to="/book-appointment">Discuss this with CoreD</Link>
            {!d.offer && p.affiliate_url && <a className="cdx-btn cdx-btn--ghost" href={p.affiliate_url} target="_blank" rel="sponsored noopener noreferrer">Visit {p.name} (affiliate link)</a>}
            {!p.affiliate_url && p.website_url && <a className="cdx-btn cdx-btn--ghost" href={p.website_url} target="_blank" rel="noopener noreferrer">Visit website</a>}
          </div>
        </div>
        {d.offer?.title && <aside className="cdx-card cdx-offer" aria-label="Verified partner offer">
          <span className="cdx-eyebrow">Verified partner offer</span>
          <h2>{d.offer.title}</h2>
          {d.offer.body && <p>{d.offer.body}</p>}
          {d.offer.code && <p>Code: <code>{d.offer.code}</code></p>}
          {p.affiliate_url && <a className="cdx-btn" href={p.affiliate_url} target="_blank" rel="sponsored noopener noreferrer">{d.offer.cta || `Visit ${p.name}`} <small>(affiliate link)</small></a>}
        </aside>}
      </header>
      {arr(d.metrics).length > 0 && <div className="cdx-metrics" style={{ marginBottom: 24 }}>{arr(d.metrics).map((m) => <div key={m.label}><small>{m.label}</small><strong>{m.value}</strong></div>)}</div>}
      {arr(d.capabilities).length > 0 && <section><h2>Capabilities</h2><div className="cdx-2col">{arr(d.capabilities).map((c) => <div className="cdx-card" key={c.title}><h3 style={{ margin: "0 0 6px" }}>{c.title}</h3><p style={{ margin: 0, color: "#5c5a55" }}>{c.body}</p></div>)}</div></section>}
      {(arr(d.pros).length > 0 || arr(d.cons).length > 0) && <section style={{ marginTop: 28 }}><div className="cdx-2col">
        <div className="cdx-card"><h2>Strengths</h2><ul className="cdx-list">{arr(d.pros).map((x) => <li key={x}>{x}</li>)}</ul></div>
        <div className="cdx-card"><h2>Trade-offs</h2><ul className="cdx-list">{arr(d.cons).map((x) => <li key={x}>{x}</li>)}</ul></div></div></section>}
      {arr(d.reviews).length > 0 && <section style={{ marginTop: 28 }}><h2>Reviews</h2><div className="cdx-2col">{arr(d.reviews).map((r, i) => { const stars = Number.isInteger(r.rating) ? Math.min(5, Math.max(0, r.rating)) : null; return (
        <figure className="cdx-card" key={i} style={{ margin: 0 }}>
          {stars !== null && <div role="img" aria-label={`Rated ${stars} out of 5`} style={{ color: "#c76f00", letterSpacing: 2 }}>{"★".repeat(stars)}{"☆".repeat(5 - stars)}</div>}
          <blockquote style={{ margin: "8px 0" }}>{r.text}</blockquote>
          <figcaption style={{ fontSize: 13, color: "#5c5a55" }}><strong>{r.author}</strong>{r.role ? `, ${r.role}` : ""}</figcaption>
        </figure>); })}</div></section>}
      {d.evidence?.title && <section className="cdx-evidence" aria-labelledby="cp-evidence"><span className="cdx-eyebrow">Evidence</span><h2 id="cp-evidence">{d.evidence.title}</h2>{d.evidence.body && <p>{d.evidence.body}</p>}<p className="cdx-evidence-meta">{d.evidence.checked_on && <>Checked {d.evidence.checked_on}. </>}{/^https:\/\//.test(d.evidence.source_url ?? "") && <a href={d.evidence.source_url} target="_blank" rel="noopener noreferrer">Source</a>}</p></section>}
      {arr(d.steps).length > 0 && <section style={{ marginTop: 28 }}><h2>Getting started</h2><div className="cdx-steps">{arr(d.steps).map((s, i) => <div className="cdx-card cdx-step" key={s}><i>{String(i + 1).padStart(2, "0")}</i><p style={{ margin: 0 }}>{s}</p></div>)}</div></section>}
      <div className="cdx-dark"><div><strong style={{ fontSize: "1.2rem" }}>Want help choosing or setting this up?</strong><p>Book a 30-minute session and we will talk through your workload.</p></div><Link className="cdx-btn" to="/book-appointment">Book a session</Link></div>
      <p className="cdx-note">Affiliate disclosure: links to partners may earn CoreD a commission or credit at no extra cost to you.</p>
    </div></div>
  );
}
