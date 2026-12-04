# Design source map: handbook → tokens → implementation

Source: `output/CoreDhristi_COMPLETE_WEBSITE_MASTER_HANDBOOK.md`, chapters 04–12, 27–31 and 35.
These two surfaces implement the handbook's direction:

- the requirements portal (`requirements-portal/src/styles.css`);
- the CRM theme (`crm/krayin-cored-module/app/CoreD/Resources/brand/cored-crm.css`).

**Nothing here is a selected final design.** The handbook (ch. 04) says only the owner can approve a design, and a passing build is not approval.

Not used, per ch. 28–29:

- the pre-redesign root `design.md` / `tokens.css`;
- the Stitch drafts;
- the rejected Phase-1 previews (Inter Tight + 52 px pills).

The homepage A/B/C first-screen concepts are not used or chosen either.

## Decisions and their sources

| Handbook | What it says | Where it lands | Status |
|---|---|---|---|
| ch. 04 Design authority | Pure black canvas, selected white/off-white chapters; exact original logo; KZero (UI), Hon Tran (motion), Frontier (copy) | Portal: black frame and side panel, off-white `#F5F5F3` work surface for questions. CRM: black header/sidebar, off-white canvas, white cards | Follows locked direction |
| ch. 05 References | KZero: square mono buttons, black/white contrast, whitespace. Frontier: problem → capability → next action, short factual sentences | Square CTA with arrow; short headings; copy states what happens next without promises | Reference-inspired, nothing copied |
| ch. 06 Colour | `#000` · `#FFF` · `#111` · `#B8B8B8`/`#363636` · `#F5F5F3` · `#545454`/`#D0D0CC` · focus `#767676` · error `#A12626` / `#FFB4AB`. Logo colours are not for wider UI use | Portal `:root` uses exactly these. CRM uses them, plus derived dark-mode surfaces `#0B0B0B`/`#151515` and a success colour `#1F5F3A`/`#8FD3AA`, marked as derived in the CSS | Tokens match; derived values flagged |
| ch. 06 Logo | Exact `frontend/public/Images/coreD.svg` | Portal `src/assets/coreD.svg` and CRM `logo-dark.svg` are byte-identical to the original (md5 `681ee3d2…`). Favicon is the module's existing mark | Verified by hash |
| ch. 07 Type | Inter is the provisional, self-hosted open font. Display 96/600/-0.055em; H1 72/600/-0.045em; body 18/1.6; label 14/500 | Inter Variable via `@fontsource-variable/inter` (OFL, self-hosted, no font CDN). `.display` fluid 48–132 px at -0.055em. `.h1` 36–68 px at -0.045em. Body 17 px mobile / 18 px desktop at 1.6. Labels 13–14 px | Provisional font, as the handbook says |
| ch. 07 Grid | Mobile 20–24 px margins, desktop 48–80 px; recompose mobile rather than shrink it | `--gutter: clamp(20px, 4vw, 64px)`. At ≥1024 px a 5/7 split: black sticky side with step title and progress, off-white work column. Below that it is one column | Follows |
| ch. 08–09 Buttons | Open conflict: 52 px pill (old) vs KZero square (V2 proposal). 44 px minimum target either way | Square buttons (`--radius: 2px` portal, `--cd-radius: 2px` CRM), black/white inversion, arrow moves 4 px on hover/focus. Heights 44/48/56 px. Labelled **PROPOSAL** in both CSS files; switch by changing one variable | **Proposal, unselected** |
| ch. 10 Hover/focus | Same feedback on focus as on hover; no hover-only information | Arrow movement on `:hover` and `:focus-visible`. 3 px `#767676` focus ring with 3 px offset. Option cards show state by border and tick, not hover | Follows |
| ch. 11 Loading | Don't gate content behind a long artificial wait; reduced motion removes choreography | Welcome reveal: two lines rise (70 ms stagger), auto-ends at 1.4 s. Any key or pointer, or **Skip intro**, ends it at once. `prefers-reduced-motion` skips it | Follows |
| ch. 12 Motion tech | React + Vite + TypeScript. Controls 150–250 ms, reveals 450–750 ms; transform/opacity only | React 19, Vite 7, TS 5.9. `--t-micro: 200ms`, `--t-reveal: 600ms`, one ease curve. No GSAP/Lenis/WebGL: a form doesn't need them | Follows |
| ch. 27 Responsive/a11y | Review widths 360/390/768/1024/1440/1920; 44 px targets; visible focus; labels; reduced motion | E2E test (`tests/e2e/portal_e2e.py`) runs every width. It checks every visible control is ≥44 px, every input has a label, one `h1`, no horizontal scroll, keyboard-only completion and the reduced-motion path | Verified locally (63/63) |
| ch. 29 Prohibited | No rounded-card bento, pills, neon, robots, fabricated metrics | Flat white option cards with hairline borders; no gradients, illustrations or numbers about CoreDhristi | Follows |
| ch. 31 Phase gates | Release only with explicit approval | Nothing published; see `REQUIREMENTS-PORTAL.md` § Release | Held for owner |
| ch. 35 Truth/rights | No invented metrics, partnerships or features; licensed fonts | Copy makes no response-time, guarantee or AI-training claims. Inter is OFL | Follows; legal text pending owner |

## Copy rules applied (Frontier role and handbook truth rules)

- Say what happens, not what we promise. The confirmation page reads "Our team reviews your brief", with no time commitment.
- The full no-commitment line appears on the review screen and the receipt, with a short version on the welcome screen: *Sending this brief doesn't place an order, charge you, buy a domain, set up hosting or infrastructure, or authorise any security testing.*
- The domain and hosting fee notices are acknowledgements with the exact wording from the schema (`web.domain_fee_ack`, `web.hosting_fee_ack`). They say these charges are separate and shared for approval; nothing is bought from the form.
- Cybersecurity questions are scoping only:
  - The form asks who can authorise testing; it never asks for targets.
  - It tells the client not to send IPs, credentials, logs or diagrams.
  - It never scans or contacts their systems.

## Screens to review

Screenshots are in `output/requirements-portal-20261204/screenshots/`:

- **Portal:** welcome, services, a question step, assets, review and receipt, at the six widths.
- **CRM:** Requirements list (desktop and 390 px), detail, lead panel, login and dashboard.

## Open design decisions for the owner

1. Button shape: square (current proposal) or the older pill. One variable in each CSS file.
2. Final typeface: Inter stays until a licensed display face is chosen.
3. Accent colour: none used. Orange `#FF9000` is in the logo only and is not applied to the UI.
4. The header logo links to `https://coredhristi.com/`. If answers are entered, the browser asks before leaving. Decide whether to keep the link.
