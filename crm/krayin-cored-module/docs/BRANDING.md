# CoreDhristi branding of the CRM admin

What changes (all in `app/CoreD`, applied by `scripts/apply.sh`, removed by `scripts/rollback.sh`):

| Where | How |
|---|---|
| Login, password reset, header, mobile sidebar logo | `Resources/brand/cored-crm.css` replaces every upstream `<img alt="CoreDhristi">` logo (alt text = `config('app.name')`, forced to `cored.brand.name`) with the existing CoreD logo (light, dark and mark-only variants derived from `frontend/public/Images/coreD.svg`) |
| Browser title | `branding/head.blade.php` appends ` | CoreDhristi` |
| Favicon | same template: SVG + PNG + ICO served from `/cored/brand/*`; upstream icon links are removed at load |
| Colours / buttons / links / active menu / focus | `cored-crm.css`, 2026-12-04 refresh to the website handbook (ch. 04–12): black `#000` header and sidebar, off-white `#F5F5F3` canvas, white cards, ink `#000`/`#363636`, muted `#545454`, rule `#D0D0CC`, on-black text `#FFF`/`#B8B8B8`, error `#A12626` (dark mode `#FFB4AB`). Square 2px controls are a **proposal** (handbook ch. 08–09 button question is open). Replaces the earlier amber values from the pre-redesign `frontend/tokens.css` |
| Header logo | `logo-dark.svg` (byte-identical to `frontend/public/Images/coreD.svg`) on the black header; the sidebar corner-clip SVGs are hidden |
| Requirements screens | `.cd-*` classes in the same file (Krayin's compiled Tailwind is purged, so new views can't rely on its utilities) |
| Footer bar | default label patched in `config('core_config')` at boot (an admin can still change it in Configuration) |
| "Powered by" on login / forgot / reset, Help page copy | `Resources/lang-override/en/app.php`, installed to `lang/vendor/admin/en/app.php` (Laravel merges it over the package strings) |
| Help & Resources page cards and links | `Config/support.php` replaces `config('support')` |

Hooks used: `admin.layout.head.after` (admin layout) and `admin.layout.head` (login / reset layout).

Not changed on purpose: upstream `LICENSE`, copyright headers, source files, the `Webkul\...` namespaces, e-mail template
structure (it reads `config('app.name')`, so e-mails say CoreDhristi). Other UI languages keep the upstream strings
(only `en` is enabled).

Upgrade note: after upgrading Krayin, re-run `scripts/apply.sh` and re-check login, dashboard and Help page.
