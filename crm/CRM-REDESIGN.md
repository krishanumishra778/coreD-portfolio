# CRM redesign: route checklist

Branch `crm/shell-nav-2026-12-04`. "Redesigned" means a new layout was built for the screen. "Shared components" means Krayin's own markup, restyled by the shared CoreD system: page header, tables, forms, tabs, badges, dialogs and drawers. That is more than a shared header, but no new layout. "Verified locally" means HTTP 200, no sideways scroll and no page errors at 1440, 768 and 390 px (`tests/ui/shoot.py`), plus the role and workflow checks in `tests/ui/workflows.py`. Staging: deployed 2026-12-04 (65642f8 + audit fix 56b2ab0). `cored:shell-audit` passes there for both active users (both full-permission; restricted roles were checked locally only, as staging has no restricted user). Dashboard and cloud-partner form were checked in a browser; the partner form keeps the server-side reviews editor (merged, see below). The per-row Staging column stays "pending" until each screen is checked at 1440/768/390 there.

**Server-only edit merged:** `admin/partners/form.blade.php` on staging and production includes `cored::admin.partners._reviews` and `_reviews-script` (added on the server on 2026-11-26, not in git). The release package installs a 3-way merge of the redesign onto that server copy; git still holds the pre-reviews form. Bring the two partials and the server form into git before the next release from this repo.

| Area | Screen | Route | Treatment | What changed | Local (1440/768/390) | Workflow checks | Staging |
|---|---|---|---|---|---|---|---|
| 1 Dashboard | Dashboard | `/admin/dashboard` | redesigned | New KPI strip, lead chart with series switch, stage/source/type bars, top products and people, date filter, PDF export, empty/error/retry states | verified | KPIs, export, roles | pending |
| 2 Requirements & Leads | Requirements list | `/admin/cored/requirements` | redesigned | Status tabs with counts, filters, stacked table on mobile | verified | admin + intake roles; denied for ops | pending |
| 2 Requirements & Leads | Requirement detail | `/admin/cored/requirements/{req}` | redesigned | Fact strip (status, owner, client, lead, files to review), workflow card first | verified | — | pending |
| 2 Requirements & Leads | Leads pipeline (kanban) | `/admin/leads` | shared | Flat columns, neutral cards, ink progress bar | verified | kanban render | pending |
| 2 Requirements & Leads | Leads list (table) | `/admin/leads?view_type=table` | shared | Column widths re-templated; narrow ID column only where the first column is the ID | verified | search filter | pending |
| 2 Requirements & Leads | Lead detail + activity timeline | `/admin/leads/view/{lead}` | redesigned | Record header: stage, owner, value, expected close, next action, last touch; actions beside title; stepper; timeline main column | verified | note, file upload, permissions by role | pending |
| 2 Requirements & Leads | Create lead | `/admin/leads/create` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 2 Requirements & Leads | Edit lead | `/admin/leads/edit/{lead}` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 3 Sales & Workspace | Quotes list | `/admin/quotes` | shared | Even column widths | verified | denied for sales | pending |
| 3 Sales & Workspace | Create quote | `/admin/quotes/create` | shared | Line-item table scrolls in its card on tablet (page used to scroll sideways) | verified | — | pending |
| 3 Sales & Workspace | Edit quote | `/admin/quotes/edit/{quote}` | shared | Same line-item fix as create | verified | — | pending |
| 3 Sales & Workspace | Persons list | `/admin/contacts/persons` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | create + search, CSV export | pending |
| 3 Sales & Workspace | Person detail | `/admin/contacts/persons/view/{person}` | redesigned | Record header: organisation, owner, email, phone, open leads, last touch (page was blank before: Krayin phone bug fixed) | verified | renders | pending |
| 3 Sales & Workspace | Create person | `/admin/contacts/persons/create` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | create person | pending |
| 3 Sales & Workspace | Edit person | `/admin/contacts/persons/edit/{person}` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 3 Sales & Workspace | Organizations list | `/admin/contacts/organizations` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 3 Sales & Workspace | Create organization | `/admin/contacts/organizations/create` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 3 Sales & Workspace | Edit organization | `/admin/contacts/organizations/edit/{org}` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 3 Sales & Workspace | Products list | `/admin/products` | shared | Even column widths | verified | — | pending |
| 3 Sales & Workspace | Product detail | `/admin/products/view/{product}` | redesigned | Record header: SKU, price, stock or quantity, warehouses; inventory tab kept | verified | — | pending |
| 3 Sales & Workspace | Create product | `/admin/products/create` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 3 Sales & Workspace | Edit product | `/admin/products/edit/{product}` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 3 Sales & Workspace | Activities list | `/admin/activities` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 3 Sales & Workspace | Edit activity | `/admin/activities/edit/{activity}` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 3 Sales & Workspace | Mail inbox | `/admin/mail/inbox` | shared | Sender column fixed so subjects line up | verified | compose | pending |
| 3 Sales & Workspace | Mail sent | `/admin/mail/sent` | shared | Sender column fixed so subjects line up | verified | — | pending |
| 3 Sales & Workspace | Mail reading | `/admin/mail/inbox/{email}` | redesigned | Subject as title, sender and thread size, keyboard-usable Reply/Reply all/Forward, linked-records panel; SendGrid reply prefill fixed | verified | reply prefill | pending |
| 4 Admin | Settings home | `/admin/settings/settings` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | denied for sales | pending |
| 4 Admin | Users | `/admin/settings/users` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Groups | `/admin/settings/groups` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Roles | `/admin/settings/roles` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Create role | `/admin/settings/roles/create` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Edit role | `/admin/settings/roles/edit/{role}` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Pipelines | `/admin/settings/pipelines` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Create pipeline | `/admin/settings/pipelines/create` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Edit pipeline | `/admin/settings/pipelines/edit/{pipeline}` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Sources | `/admin/settings/sources` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Types | `/admin/settings/types` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Attributes | `/admin/settings/attributes` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Create attribute | `/admin/settings/attributes/create` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Edit attribute | `/admin/settings/attributes/edit/{attribute}` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Warehouses | `/admin/settings/warehouses` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Create warehouse | `/admin/settings/warehouses/create` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Warehouse detail | `/admin/settings/warehouses/view/{warehouse}` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Edit warehouse | `/admin/settings/warehouses/edit/{warehouse}` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Warehouse products | `/admin/settings/warehouses/{warehouse}/products` | n/a | Not a screen: data endpoint for the warehouse page. Opening it directly returns 500 in Krayin itself (before and after) | n/a | — | pending |
| 4 Admin | Email templates | `/admin/settings/email-templates` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Create email template | `/admin/settings/email-templates/create` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Edit email template | `/admin/settings/email-templates/edit/{template}` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Workflows | `/admin/settings/workflows` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Create workflow | `/admin/settings/workflows/create` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Edit workflow | `/admin/settings/workflows/edit/{workflow}` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Webhooks | `/admin/settings/webhooks` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Create webhook | `/admin/settings/webhooks/create` | shared | Code editor library loads from a CDN that the test sandbox blocks: check on staging | pending | — | pending |
| 4 Admin | Web forms | `/admin/settings/web-forms` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Create web form | `/admin/settings/web-forms/create` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Tags | `/admin/settings/tags` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Marketing events | `/admin/settings/marketing/events` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Marketing campaigns | `/admin/settings/marketing/campaigns` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Data imports | `/admin/settings/data-transfer/imports` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Create import | `/admin/settings/data-transfer/imports/create` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Google contacts | `/admin/settings/google-contacts` | shared | Flat header band; connect button sized to its label | verified | — | pending |
| 4 Admin | Configuration | `/admin/configuration` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
| 4 Admin | Configuration: general | `/admin/configuration/general/general` | shared | Krayin page without breadcrumbs; restyled only | verified | — | pending |
| 4 Admin | Security | `/admin/cored/security` | redesigned | CoreD page system (built in the portal release), shared tokens | verified | — | pending |
| 4 Admin | CoreD follow-ups | `/admin/cored/follow-ups` | redesigned | Page header with totals, status badges, overdue marker, stacked table on mobile, failed-alert table | verified | — | pending |
| 4 Admin | CoreD cloud partners | `/admin/cored/partners` | redesigned | Status and demo badges, row actions as buttons, empty state | verified | — | pending |
| 4 Admin | Create cloud partner | `/admin/cored/partners/create` | redesigned | Shared form controls, header, fieldset | verified | — | pending |
| 4 Admin | Edit cloud partner | `/admin/cored/partners/{partner}/edit` | redesigned | Shared form controls, header, fieldset | verified | — | pending |
| 4 Admin | Help & Resources | `/admin/help` | redesigned | CoreD help page (built with the shell), shared tokens | verified | — | pending |
| 4 Admin | My account | `/admin/account` | shared | Shared header, tables, forms, tabs, badges, dialogs | verified | — | pending |
