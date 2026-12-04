# CoreDhristi requirements portal — research and field map

Generated from `crm/krayin-cored-module/app/CoreD/Requirements/schema.json` (schema **2026-12-04.1**, notice **requirements-notice-2026-12-04.2**) by `tools/build_field_map.py`. Don't edit this file by hand: change the builder or the schema, then regenerate.

**How to read a row.** *Shown when* is the visibility rule. The server re-checks it in the same order: an answer to a hidden or unknown field is dropped, never stored. *Tier*: **essential** = required to start an estimate; **estimate** = optional but improves the estimate; **advanced** = behind “Add more detail”; **later** = deliberately not asked in the form (see the last section). *CRM label* is what staff see on the Requirements detail page.

Total asked fields: 200 across 30 screens. A client sees only the screens for the services they pick, plus *About you* and *Budget and timing*.

## Sources

| Id | Source | What it decided |
|---|---|---|
| GOVQ | [GOV.UK Design System — Question pages](https://design-system.service.gov.uk/patterns/question-pages) | One idea per screen, a clear heading, back/continue, and a valid 'Not sure' answer where it is a real answer. |
| GOVCA | [GOV.UK Design System — Check answers](https://design-system.service.gov.uk/patterns/check-answers) | Review screen with grouped answers and a Change link for each group before sending. |
| NHSCA | [NHS service manual — Check answers](https://service-manual.nhs.uk/design-system/patterns/check-answers) | Single check-answers page before confirmation; users must be able to change earlier answers. |
| GOVHELP | [GOV.UK Service Manual — Help text](https://www.gov.uk/service-manual/design/help-text) | Know why every question is asked; hint text only where it helps. |
| WCAG258 | [WCAG 2.2 — Understanding 2.5.8 Target Size (Minimum)](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html) | AA floor is 24×24 CSS px or spacing; the portal uses 44 px as its own stricter target. |
| WCAG337 | [WCAG 2.2 — Understanding 3.3.7 Redundant Entry](https://www.w3.org/WAI/WCAG22/Understanding/redundant-entry.html) | Don't ask for the same information twice in one process; 'Start another project' carries contact answers over. |
| OWASPUP | [OWASP File Upload Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html) | Allow-list extensions, check signatures, limit size, rename, store outside the web root, scan, restrict access. |
| WSTGUP | [OWASP WSTG — Test upload of unexpected file types](https://owasp.org/www-project-web-security-testing-guide/latest/4-Web_Application_Security_Testing/10-Business_Logic_Testing/08-Test_Upload_of_Unexpected_File_Types) | Reject unexpected types quickly; used as the basis of the upload API tests. |
| OWASPLOG | [OWASP Logging Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html) | Exclude personal data, secrets and session ids from logs; the API logs codes and ids only. |
| TURN | [Cloudflare Turnstile — Validate the token](https://developers.cloudflare.com/turnstile/get-started/server-side-validation/) | The widget alone does not protect the form; every token is verified server-side with Siteverify. |
| DPDP | [DPDP Rules 2025 (PIB summary)](https://static.pib.gov.in/WriteReadData/specificdocs/documents/2025/nov/doc20251117695301.pdf) | Notice must be clear, standalone and state the specific purpose; legal text still needs owner/counsel review. |
| WA | [Meta — Get opt-in for WhatsApp](https://developers.facebook.com/documentation/business-messaging/whatsapp/getting-opt-in) | Businesses need opt-in before messaging people on WhatsApp; the portal asks per request, unchecked by default. |
| ICANN | [ICANN — Keeping registration data accurate](https://icann.org/resources/pages/registration-data-accurate-2023-11-02-en) | The registrant must keep accurate contact data; so the client, not CoreDhristi, should be registrant, and the form never buys a domain. |
| SHOPDNS | [Shopify Help — Connecting a third-party domain](https://help.shopify.com/en/manual/domains/add-a-domain/connecting-domains) | Connecting a domain needs access to the provider's DNS; hence the 'who controls DNS' question. |
| NCSC | [NCSC — Penetration testing guidance](https://www.ncsc.gov.uk/guidance/penetration-testing) | A test follows engagement → scoping → testing → reporting; the form only covers the first contact. |
| AWSPT | [AWS — Penetration testing policy](https://aws.amazon.com/security/penetration-testing/) | Cloud providers set their own testing rules; the authority question asks who can approve, not for targets. |
| NISTAI | [NIST AI RMF 1.0 — Core (Govern, Map, Measure, Manage)](https://airc.nist.gov/airmf-resources/airmf/5-sec-core/) | Map the context and actors, decide what is measured, and keep human review; basis for the control questions. |
| AWS7R | [AWS Prescriptive Guidance — Migration strategies (7 Rs)](https://docs.aws.amazon.com/prescriptive-guidance/latest/large-migration-guide/migration-strategies.html) | Rehost/replatform/refactor etc. depend on source, size, downtime and rollback — the migration questions. |
| DORA | [DORA metrics (Atlassian overview)](https://www.atlassian.com/devops/frameworks/dora-metrics) | Deployment frequency, lead time, change failure and recovery time frame the delivery questions. |
| HOST | [Hostinger — Create a subdomain](https://www.hostinger.com/support/1583405-how-to-create-and-delete-subdomains-in-hpanel/) | Hosting plans: subdomain as an independent website or part of an existing one (used for the deploy plan). |

Cross-cutting decisions:
- Flow: one topic per screen, back link, progress that says steps can change with answers, a review screen with Edit links, then a confirmation with a receipt (GOVQ, GOVCA, NHSCA).
- “Not sure” is offered wherever it is an honest answer, so clients don't guess (GOVQ).
- Targets are 44 px (stricter than the 24 px AA floor), checked in the end-to-end tests at six widths (WCAG258).
- Uploads: allow-list, server-side signature checks, private storage, quarantine until released by staff, size and count limits (OWASPUP, WSTGUP).
- Bot protection is verified on the server; raw answers and contact details never go to logs or telemetry (TURN, OWASPLOG).
- Consent: a separate, specific processing notice (required), an unticked marketing option, and a per-request WhatsApp permission (DPDP, WA). The legal text must be approved by the owner.

## Website Development

Business sites, landing pages, online stores and web apps.

### Your website idea (`web_idea`)

Sources: [GOVQ](https://design-system.service.gov.uk/patterns/question-pages), [GOVHELP](https://www.gov.uk/service-manual/design/help-text)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Tell us about your website idea. What should the site help your business achieve? | `web.idea` | long text |  | Always (when its service is chosen) | required; min 10 chars; max 3000 chars | Idea and goal | Scope, page plan, estimate basis | essential |
| Is this a new website or a change to an existing one? | `web.project_type` | one choice | A new website (`new`); Redesign of an existing site (`redesign`); Move an existing site to a new platform (`migration`); Add pages or features to an existing site (`expansion`) | Always (when its service is chosen) | required; must be a listed, visible option | Project type | Discovery effort, migration work | essential |
| Link to the current website | `web.existing_url` | web address |  | `web.project_type` is “Redesign of an existing site” / “Move an existing site to a new platform” / “Add pages or features to an existing site” | required; max 200 chars; https/http web address | Current website | Content audit, redirects | essential |
| What should we keep, and what should improve? | `web.keep_improve` | long text |  | `web.project_type` is “Redesign of an existing site” / “Move an existing site to a new platform” / “Add pages or features to an existing site” | optional; max 2000 chars | Keep / improve |  | estimate |
| Who are your main customers, and in which markets? | `web.audience` | long text |  | Always (when its service is chosen) | optional; max 1000 chars | Audience and markets | Language, content and SEO plan | estimate |
| What is the main thing a visitor should do? | `web.primary_action` | one choice | Send an enquiry (`enquiry`); Book a call or appointment (`booking`); Buy online (`purchase`); Sign up or log in (`signup`); Read and learn (`read`); Something else (`other`) | Always (when its service is chosen) | required; must be a listed, visible option | Primary visitor action | Conversion design, integrations | essential |

### Domain (`web_domain`)

Sources: [ICANN](https://icann.org/resources/pages/registration-data-accurate-2023-11-02-en), [SHOPDNS](https://help.shopify.com/en/manual/domains/add-a-domain/connecting-domains), [GOVQ](https://design-system.service.gov.uk/patterns/question-pages)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Do you already own a domain? | `web.domain_status` | one choice | Yes, I own one (`own`); No, I'll buy it myself (`client_buy`); No, I'd like CoreDhristi to arrange it (`cored_arrange`); Not sure (`not_sure`) | Always (when its service is chosen) | required; must be a listed, visible option | Domain | Domain purchase and DNS tasks | essential |
| Domain name | `web.domain_name` | short text |  | `web.domain_status` is “Yes, I own one” | required; max 253 chars; domain name format (example.com) | Domain name |  | essential |
| Where is it registered, if you know? | `web.registrar` | short text |  | `web.domain_status` is “Yes, I own one” | optional; max 120 chars | Registrar |  | estimate |
| Can you (or your team) change its DNS settings? | `web.dns_control` | one choice | Yes (`yes`); No (`no`); Not sure (`not_sure`) | `web.domain_status` is “Yes, I own one” | optional; must be a listed, visible option | DNS control | Launch dependencies | estimate |
| Preferred domain name and extension | `web.domain_preferred` | short text |  | `web.domain_status` is “No, I'd like CoreDhristi to arrange it” | required; max 253 chars | Preferred domain |  | essential |
| Domain you plan to buy, if decided | `web.domain_preferred_own` | short text |  | `web.domain_status` is “No, I'll buy it myself” | optional; max 253 chars | Planned domain |  | estimate |
| Alternatives if it's taken | `web.domain_alternatives` | short text |  | `web.domain_status` is “No, I'd like CoreDhristi to arrange it” | optional; max 300 chars | Alternative domains |  | estimate |
| I understand domain charges are separate from development — “If CoreDhristi arranges your domain, we'll share the domain purchase and renewal charges for your approval. You'll pay the applicable charges and receive an invoice.” | `web.domain_fee_ack` | checkbox |  | `web.domain_status` is “No, I'd like CoreDhristi to arrange it” | required; must be ticked | Domain fee notice | Separate domain line item in the quote · see ICANN | essential |

### Site type and platform (`web_type`)

Sources: [GOVQ](https://design-system.service.gov.uk/patterns/question-pages)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| What kind of website is it? | `web.site_type` | one choice | Business or company site (`business`); Campaign landing page (`landing`); Online store (`ecommerce`); Portfolio (`portfolio`); Content or publishing site (`content`); Booking site (`booking`); Web app or customer portal (`portal`); Something else (`other`) | Always (when its service is chosen) | required; must be a listed, visible option | Site type | Template, effort band | essential |
| Describe it briefly | `web.site_type_other` | short text |  | `web.site_type` is “Something else” | required; max 200 chars | Site type (other) |  | essential |
| How would you like it built? | `web.platform` | one choice | Recommend what fits (`recommend`); Shopify (`shopify`) — only if `web.site_type` is “Online store”; Custom-coded (`custom`); WordPress (`wordpress`); No-code / low-code builder (`nocode`); Another CMS (`other_cms`); Another ecommerce platform (`other_ecom`) — only if `web.site_type` is “Online store”; Keep our existing platform (`existing`) — only if `web.project_type` is “Redesign of an existing site” / “Add pages or features to an existing site” | Always (when its service is chosen) | required; must be a listed, visible option | Platform preference | Stack, licences, hosting path | essential |
| Which platform? | `web.platform_detail` | short text |  | `web.platform` is “Another CMS” / “Another ecommerce platform” / “Keep our existing platform” | optional; max 120 chars | Platform name |  | estimate |
| Who will update the content after launch? | `web.editors` | one choice | Our team will edit it (`team`); We'd like CoreDhristi to maintain it (`cored`); A mix (`mix`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Content editing | CMS need, training | estimate |

### Pages and features (`web_features`)

Sources: [GOVQ](https://design-system.service.gov.uk/patterns/question-pages), [WCAG258](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Roughly how many pages? | `web.pages` | one choice | One page (`1`); 2–5 (`2_5`); 6–15 (`6_15`); 16–40 (`16_40`); More than 40 (`40_plus`); Not sure (`not_sure`) | Always (when its service is chosen) | required; must be a listed, visible option | Page count | Design and build effort | essential |
| Languages | `web.languages` | short text |  | Always (when its service is chosen) | optional; max 120 chars | Languages |  | estimate |
| Which features do you need? | `web.features` | several choices | Contact or lead forms (`forms`); Appointment booking (`booking`); Blog or news (`blog`); Member or customer accounts (`accounts`); Customer portal (`portal`); Site search (`search`); Send leads to a CRM (`crm`) — only if Agentic CRM is not chosen; WhatsApp chat (`whatsapp`); Email newsletter (`email_mkt`); Analytics (`analytics`); AI chat assistant (`chatbot`) — only if AI Agents & Automation is not chosen; Something else (`other`) | Always (when its service is chosen) | optional; listed, visible options only | Features | Build scope, integrations | estimate |
|  — “You also selected Agentic CRM, so we'll cover lead routing from the website in that section.” | `web.crm_note` | information only |  | Agentic CRM is also chosen | optional |  |  | notice |
| Which tools should the site connect to? | `web.integrations_detail` | long text |  | `web.features` includes “Send leads to a CRM” / “WhatsApp chat” / “Email newsletter” / “Analytics” | optional; max 1000 chars | Integration detail |  | estimate |
| What can people do once they sign in, and what can your admins do? | `web.accounts_detail` | long text |  | `web.features` includes “Member or customer accounts” / “Customer portal” | optional; max 1500 chars | Accounts and permissions | Auth, roles, data model | estimate |
| Which calendar or booking tool do you use, if any? | `web.booking_detail` | short text |  | `web.features` includes “Appointment booking” | optional; max 200 chars | Booking tool |  | estimate |
| Accessibility expectations | `web.accessibility` | one choice | Meet WCAG 2.2 AA (`wcag_aa`); Good basic accessibility (`basic`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Accessibility |  | advanced |

### Online store (`web_store`)

Sources: [SHOPDNS](https://help.shopify.com/en/manual/domains/add-a-domain/connecting-domains), [GOVQ](https://design-system.service.gov.uk/patterns/question-pages)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| How many products? | `web.ecom_catalog` | one choice | Fewer than 50 (`lt50`); 50–500 (`50_500`); 500–5,000 (`500_5000`); More than 5,000 (`gt5000`); Not sure (`not_sure`) | Always (when its service is chosen) | required; must be a listed, visible option | Catalogue size | Import effort, plan tier | essential |
| Do products have variants such as size or colour? | `web.ecom_variants` | one choice | Yes (`yes`); No (`no`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Variants |  | estimate |
| Are product photos and descriptions ready? | `web.ecom_content_ready` | one choice | Ready (`ready`); Partly (`partial`); We need help (`help`) | Always (when its service is chosen) | optional; must be a listed, visible option | Product content readiness |  | estimate |
| Which countries will you sell to? | `web.ecom_countries` | short text |  | Always (when its service is chosen) | required; max 300 chars | Selling countries | Markets, shipping, tax setup | essential |
| Currencies to show | `web.ecom_currencies` | short text |  | Always (when its service is chosen) | optional; max 120 chars | Store currencies |  | estimate |
| How will orders reach customers? | `web.ecom_shipping` | several choices | Our own delivery (`own`); Courier partner (`courier`); Store pickup (`pickup`); Digital products (`digital`); Dropshipping (`dropship`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; listed, visible options only | Fulfilment |  | estimate |
| Payment methods | `web.ecom_payments` | several choices | Cards (`cards`); UPI (`upi`); Wallets (`wallets`); Cash on delivery (`cod`); Buy now, pay later (`bnpl`); Bank transfer (`bank`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; listed, visible options only | Payment methods |  | estimate |
| Customer accounts | `web.ecom_accounts` | one choice | Required to buy (`required`); Optional (`optional`); Guest checkout only (`none`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Customer accounts |  | estimate |
| Taxes | `web.ecom_taxes` | one choice | Our accountant or adviser will confirm the rules (`adviser`); We need help configuring tax settings (`help`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Tax setup |  | estimate |
| Store operations you need | `web.ecom_ops` | several choices | Inventory tracking (`inventory`); Discount codes (`discounts`); Returns and refunds (`returns`); Order tracking (`tracking`); Subscriptions (`subscriptions`); Product reviews (`reviews`) | Always (when its service is chosen) | optional; listed, visible options only | Store operations |  | advanced |
| Apps or tools you already use | `web.ecom_apps` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Store apps |  | advanced |
| What should CoreDhristi set up for you? | `web.ecom_help` | several choices | Product upload (`products`); Payments (`payments`); Shipping (`shipping`); Store policy pages (`policies`); Theme and design (`theme`); Apps (`apps`) | Always (when its service is chosen) | optional; listed, visible options only | Setup help requested | Setup line items | estimate |
| Roughly how many products, customers and orders need to move? | `web.ecom_migration_volume` | short text |  | `web.project_type` is “Move an existing site to a new platform” | optional; max 300 chars | Migration volume |  | estimate |
| Should old links redirect to the new store? | `web.ecom_redirects` | one choice | Yes (`yes`); No (`no`); Not sure (`not_sure`) | `web.project_type` is “Move an existing site to a new platform” / “Redesign of an existing site” | optional; must be a listed, visible option | Redirects |  | estimate |

### Content and launch (`web_content`)

Sources: [GOVHELP](https://www.gov.uk/service-manual/design/help-text)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| What do you already have? | `web.content_assets` | several choices | Logo (`logo`); Brand guide (`brand`); Written copy (`copy`); Images (`images`); Video (`video`); None yet (`none`) | Always (when its service is chosen) | optional; listed, visible options only | Existing content |  | estimate |
| Where do you want help? | `web.content_help` | several choices | Writing copy (`copy`); Images or photography (`images`); SEO basics (`seo`); Translation (`translation`); No help needed (`none`) | Always (when its service is chosen) | optional; listed, visible options only | Content help |  | estimate |
| Websites you like, and why | `web.examples` | long text |  | Always (when its service is chosen) | optional; max 1500 chars | Reference websites |  | estimate |
| Search and analytics setup | `web.seo` | several choices | On-page SEO basics (`basics`); Redirects from old pages (`redirects`); Analytics setup (`analytics`); Structured data (`schema`) | Always (when its service is chosen) | optional; listed, visible options only | SEO / analytics |  | advanced |
| Privacy, terms and other policy pages | `web.legal_pages` | one choice | We have the text (`have`); We need the pages added (`need`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Policy pages |  | estimate |
| Anything the launch depends on? | `web.launch_dependencies` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Launch dependencies |  | advanced |
| Who signs off the website? | `web.signoff` | short text |  | Always (when its service is chosen) | optional; max 120 chars | Sign-off owner |  | advanced |
| Handover after launch | `web.handover` | one choice | Training session (`training`); Written guide (`docs`); Both (`both`); Not needed (`none`) | Always (when its service is chosen) | optional; must be a listed, visible option | Handover |  | estimate |

### Hosting and support (`web_hosting`)

Sources: [HOST](https://www.hostinger.com/support/1583405-how-to-create-and-delete-subdomains-in-hpanel/), [GOVQ](https://design-system.service.gov.uk/patterns/question-pages)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Where should the website be hosted? | `web.hosting` | one choice | Included with the platform (`platform`) — only if `web.platform` is “Shopify” / “No-code / low-code builder” / “Another ecommerce platform”; Our existing hosting (`existing`); New hosting in our own account (`new_client`); CoreDhristi-managed hosting (`cored`); Recommend a provider (`recommend`); Not sure (`not_sure`) | Always (when its service is chosen) | required; must be a listed, visible option | Hosting preference | Hosting line item, deployment path | essential |
| Hosting provider | `web.hosting_provider` | short text |  | `web.hosting` is “Our existing hosting” / “New hosting in our own account” | optional; max 120 chars | Hosting provider |  | estimate |
| Plan or runtime, if known | `web.hosting_plan` | short text |  | `web.hosting` is “Our existing hosting” / “New hosting in our own account” | optional; max 200 chars | Hosting plan |  | advanced |
| Who can give us deployment access? | `web.deploy_contact` | short text |  | `web.hosting` is “Our existing hosting” / “New hosting in our own account” | optional; max 200 chars | Deployment contact |  | estimate |
|  — “You can use your own hosting. If you'd like help choosing a provider, we can suggest options and confirm any available benefits before you decide.” | `web.client_hosting_note` | information only |  | `web.hosting` is “New hosting in our own account” / “Recommend a provider” / “Not sure” | optional |  |  | notice |
| Who will own the platform subscription and store account? | `web.platform_account` | one choice | We will own it (`client`); We need help setting it up in our name (`help`); Not sure (`not_sure`) | `web.hosting` is “Included with the platform” or `web.platform` is “Shopify” / “Another ecommerce platform” / “No-code / low-code builder” | optional; must be a listed, visible option | Platform account owner |  | estimate |
| Expected monthly visits | `web.hosting_traffic` | one choice | Under 10,000 (`lt10k`); 10,000–100,000 (`10k_100k`); Over 100,000 (`gt100k`); Not sure (`not_sure`) | `web.hosting` is “CoreDhristi-managed hosting” | optional; must be a listed, visible option | Expected traffic |  | estimate |
| Support you need with managed hosting | `web.hosting_support` | one choice | Updates and backups (`updates`); Updates, backups and monitoring (`monitoring`); Full support including content changes (`full`); Not sure (`not_sure`) | `web.hosting` is “CoreDhristi-managed hosting” | optional; must be a listed, visible option | Managed support level |  | estimate |
| I understand managed hosting is billed separately — “CoreDhristi-managed hosting is billed separately. We'll include the plan, renewal and applicable usage charges in your quote.” | `web.hosting_fee_ack` | checkbox |  | `web.hosting` is “CoreDhristi-managed hosting” | required; must be ticked | Hosting fee notice | Separate hosting line item · see HOST | essential |

## Agentic CRM

A CRM shaped around your pipeline, with AI help your team controls.

### Your CRM goal (`crm_goal`)

Sources: [GOVQ](https://design-system.service.gov.uk/patterns/question-pages)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| What do you need? | `crm.engagement` | one choice | A new CRM (`new`); Extend our current CRM (`extend`); Replace or migrate our CRM (`replace`); A demo first (`demo`) | Always (when its service is chosen) | required; must be a listed, visible option | Engagement | Discovery and migration effort | essential |
| What do you use today? | `crm.current_tools` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Current tools |  | estimate |
| How many people will use it? | `crm.team_size` | one choice | 1–5 (`1_5`); 6–20 (`6_20`); 21–100 (`21_100`); More than 100 (`100_plus`); Not sure (`not_sure`) | Always (when its service is chosen) | required; must be a listed, visible option | Users | Licences, roles, training | essential |
| What isn't working today? | `crm.pain_points` | long text |  | Always (when its service is chosen) | required; min 5 chars; max 2000 chars | Pain points |  | essential |
| Which results matter most? | `crm.outcomes` | several choices | Faster lead response (`response`); Pipeline visibility (`visibility`); Team adoption (`adoption`); Cleaner data (`data`); Less manual work (`automation`); Better reporting (`reporting`) | Always (when its service is chosen) | optional; listed, visible options only | Desired outcomes |  | estimate |

### Leads and process (`crm_process`)

Sources: [GOVQ](https://design-system.service.gov.uk/patterns/question-pages)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Where do leads come from? | `crm.lead_sources` | several choices | Website (`website`); WhatsApp (`whatsapp`); Email (`email`); Phone (`phone`); Ads (`ads`); Referrals (`referrals`); Marketplaces (`marketplaces`); Events (`events`); Other (`other`) | Always (when its service is chosen) | optional; listed, visible options only | Lead sources |  | estimate |
|  — “Your website lead forms (from the Website section) will be planned as one of these sources.” | `crm.website_note` | information only |  | Website Development is also chosen | optional |  |  | notice |
| New leads per month | `crm.lead_volume` | one choice | Under 100 (`lt100`); 100–1,000 (`100_1000`); 1,000–10,000 (`1000_10000`); Over 10,000 (`gt10000`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Lead volume | Automation sizing | estimate |
| Describe a typical customer journey in your own words | `crm.journey` | long text |  | Always (when its service is chosen) | optional; max 2000 chars | Customer journey |  | estimate |
| Workflows to include | `crm.workflows` | several choices | Assignment and routing (`routing`); Follow-up cadence (`cadence`); Approvals (`approvals`); Quotes (`quotes`); Support tickets (`support`); Dashboards (`dashboards`); Custom fields (`fields`) | Always (when its service is chosen) | optional; listed, visible options only | Workflows |  | advanced |
| Your sales stages, if defined | `crm.stages` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Sales stages |  | advanced |

### Users and controls (`crm_people`)

Sources: [OWASPLOG](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Which teams or roles will use it? | `crm.roles` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Roles |  | estimate |
| Offices or regions | `crm.locations` | short text |  | Always (when its service is chosen) | optional; max 200 chars | Locations |  | advanced |
| Who should not see certain records? | `crm.access_rules` | long text |  | Always (when its service is chosen) | optional; max 1000 chars | Access boundaries |  | advanced |
| Do you need audit history or data retention rules? | `crm.audit` | one choice | Yes (`yes`); No (`no`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Audit / retention |  | advanced |
| Who owns the rollout and sign-off? | `crm.owner` | short text |  | Always (when its service is chosen) | optional; max 120 chars | Rollout owner |  | estimate |

### AI agent help inside the CRM (`crm_agents`)

Sources: [NISTAI](https://airc.nist.gov/airmf-resources/airmf/5-sec-core/)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Where could AI agents help your team? | `crm.agent_functions` | several choices | Lead triage (`triage`); Draft replies (`drafts`); Reminders (`reminders`); Follow-up suggestions (`suggestions`); Workflow updates (`updates`); Summaries (`summaries`); Not now (`none`) | Always (when its service is chosen) | optional; listed, visible options only | Agent functions |  | estimate |
| Which actions must staff review before they happen? | `crm.review_required` | long text |  | `crm.agent_functions` includes “Lead triage” / “Draft replies” / “Reminders” / “Follow-up suggestions” / “Workflow updates” / “Summaries” | optional; max 1500 chars | Staff review required | Human-in-the-loop design | estimate |
| What may an agent read or change? | `crm.agent_data` | long text |  | `crm.agent_functions` includes “Lead triage” / “Draft replies” / “Reminders” / “Follow-up suggestions” / “Workflow updates” / “Summaries” | optional; max 1000 chars | Agent data access |  | advanced |
| When should a person take over? | `crm.handoff` | short text |  | `crm.agent_functions` includes “Lead triage” / “Draft replies” / “Reminders” / “Follow-up suggestions” / “Workflow updates” / “Summaries” | optional; max 300 chars | Human takeover |  | advanced |

### Integrations and data (`crm_data`)

Sources: [AWS7R](https://docs.aws.amazon.com/prescriptive-guidance/latest/large-migration-guide/migration-strategies.html)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Systems to connect | `crm.integrations` | several choices | ERP or accounting (`erp`); Email (`email`); WhatsApp (`whatsapp`); Telephony (`telephony`); Calendar (`calendar`); Forms (`forms`); Billing (`billing`); Website (`website`); Other (`other`) | Always (when its service is chosen) | optional; listed, visible options only | Integrations |  | estimate |
| Does existing data need to move? | `crm.migration` | one choice | Yes (`yes`); No (`no`); Not sure (`not_sure`) | `crm.engagement` is “Extend our current CRM” / “Replace or migrate our CRM” | required; must be a listed, visible option | Data migration |  | essential |
| Where is the data now? | `crm.migration_sources` | short text |  | `crm.migration` is “Yes” | optional; max 300 chars | Migration sources |  | estimate |
| Rough record counts | `crm.migration_volume` | short text |  | `crm.migration` is “Yes” | optional; max 300 chars | Migration volume |  | estimate |
| How much history to bring | `crm.migration_history` | one choice | Everything (`all`); Recent years only (`recent`); Active records only (`active`); Not sure (`not_sure`) | `crm.migration` is “Yes” | optional; must be a listed, visible option | History scope |  | advanced |
| How should duplicates be handled? | `crm.dedupe` | short text |  | `crm.migration` is “Yes” | optional; max 300 chars | Duplicate rules |  | advanced |
| Preferred cut-over window | `crm.cutover` | short text |  | `crm.migration` is “Yes” | optional; max 200 chars | Cut-over window |  | advanced |
|  — “Please don't upload real contact exports. A redacted column list or sample with fake values is enough at this stage.” | `crm.data_note` | information only |  | `crm.migration` is “Yes” | optional |  |  | notice |
| Training and post-launch support | `crm.training` | one choice | Training and support (`both`); Training only (`training`); Support only (`support`); Not needed (`none`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Training / support |  | estimate |

## AI Agents & Automation

Agents and workflows that take repetitive work off your team.

### The task to automate (`ai_task`)

Sources: [NISTAI](https://airc.nist.gov/airmf-resources/airmf/5-sec-core/), [GOVHELP](https://www.gov.uk/service-manual/design/help-text)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| What task do you want to automate? | `ai.task` | long text |  | Always (when its service is chosen) | required; min 10 chars; max 2000 chars | Task | Agent type and effort | essential |
| Which best describes it? | `ai.category` | one choice | Customer support or chatbot (`support`); Document processing (`documents`); Sales operations (`sales`); Back-office workflow (`backoffice`); Voice agent (`voice`); Internal knowledge assistant (`knowledge`); Other (`other`) | Always (when its service is chosen) | required; must be a listed, visible option | Category |  | essential |
| Why now? | `ai.why_now` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Why now |  | estimate |
| Who does it today, and with which tools? | `ai.current_owner` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Current owner and tools |  | estimate |
| What result do you expect? | `ai.outcome` | long text |  | Always (when its service is chosen) | optional; max 1000 chars | Expected outcome |  | estimate |

### How the work flows (`ai_flow`)

Sources: [NISTAI](https://airc.nist.gov/airmf-resources/airmf/5-sec-core/)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| What starts the task? | `ai.trigger` | short text |  | Always (when its service is chosen) | required; max 300 chars | Trigger |  | essential |
| What information does it use? | `ai.inputs` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Inputs |  | estimate |
| Key steps | `ai.steps` | long text |  | Always (when its service is chosen) | optional; max 1500 chars | Steps |  | estimate |
| What should it produce, and where should that go? | `ai.outputs` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Outputs and destination |  | estimate |
| How often does it happen? | `ai.frequency` | one choice | Continuously (`realtime`); Several times a day (`hourly`); Daily (`daily`); Weekly (`weekly`); Occasionally (`adhoc`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Frequency |  | estimate |
| Rough volume and peak times | `ai.volume` | short text |  | Always (when its service is chosen) | optional; max 200 chars | Volume / peaks |  | estimate |
| Important exceptions and what should happen then | `ai.exceptions` | long text |  | Always (when its service is chosen) | optional; max 1000 chars | Exceptions and fallback |  | advanced |
| One anonymised example | `ai.example` | long text |  | Always (when its service is chosen) | optional; max 1500 chars | Example (anonymised) |  | advanced |

### Where it runs (`ai_channels`)

Sources: [WA](https://developers.facebook.com/documentation/business-messaging/whatsapp/getting-opt-in)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Where should it work? | `ai.channels` | several choices | Website (`website`); WhatsApp (`whatsapp`); Phone / voice (`voice`); Email (`email`); Internal app (`internal`); Inside the CRM (`crm`); Other (`other`) | Always (when its service is chosen) | required; listed, visible options only | Channels |  | essential |
| Languages | `ai.languages` | short text |  | Always (when its service is chosen) | optional; max 120 chars | Languages |  | estimate |
| Hours of operation | `ai.hours` | one choice | 24/7 (`247`); Business hours (`business`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Hours |  | estimate |
| Response-time expectation | `ai.response_time` | short text |  | Always (when its service is chosen) | optional; max 120 chars | Response time |  | advanced |

### Data and providers (`ai_data`)

Sources: [NISTAI](https://airc.nist.gov/airmf-resources/airmf/5-sec-core/), [DPDP](https://static.pib.gov.in/WriteReadData/specificdocs/documents/2025/nov/doc20251117695301.pdf)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Where does the information come from? | `ai.data_sources` | long text |  | Always (when its service is chosen) | optional; max 1000 chars | Data sources |  | estimate |
| What kinds of data are involved? | `ai.sensitivity` | several choices | Public information (`public`); Internal business data (`internal`); Personal data (`personal`); Financial data (`financial`); Health data (`health`); Not sure (`not_sure`) | Always (when its service is chosen) | required; listed, visible options only | Data sensitivity | Controls, hosting, review effort | essential |
| Systems it must connect to | `ai.integrations` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Integrations |  | estimate |
| AI provider preference | `ai.provider` | one choice | Recommend (`recommend`); OpenAI (`openai`); Anthropic (`anthropic`); Google (`google`); Microsoft Azure (`azure`); Open-source / self-hosted (`open`); Other (`other`) | Always (when its service is chosen) | optional; must be a listed, visible option | Provider preference |  | estimate |
| Data location or retention requirements | `ai.residency` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Residency / retention |  | advanced |
|  — “Please share categories and redacted examples only — no customer records, credentials or private datasets.” | `ai.data_note` | information only |  | Always (when its service is chosen) | optional |  |  | notice |

### Control and review (`ai_controls`)

Sources: [NISTAI](https://airc.nist.gov/airmf-resources/airmf/5-sec-core/)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Which actions may run automatically? | `ai.auto_actions` | long text |  | Always (when its service is chosen) | optional; max 1000 chars | Automatic actions |  | estimate |
| What must a person review or approve? | `ai.review_actions` | long text |  | Always (when its service is chosen) | required; max 1000 chars | Human review | Approval steps | essential |
| Who should it escalate to? | `ai.escalation` | short text |  | Always (when its service is chosen) | optional; max 200 chars | Escalation |  | estimate |
| Anything it must never do? | `ai.prohibited` | long text |  | Always (when its service is chosen) | optional; max 1000 chars | Prohibited actions |  | advanced |
| How will you judge that it's working? | `ai.evaluation` | long text |  | Always (when its service is chosen) | optional; max 1000 chars | Success measure |  | estimate |
| Rollout | `ai.rollout` | one choice | Start with a pilot (`pilot`); Full rollout (`full`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Rollout |  | estimate |

## AI / Technology Consulting

Clear advice on what to build, buy or fix next.

### What you need help with (`con_goal`)

Sources: [GOVQ](https://design-system.service.gov.uk/patterns/question-pages)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| What decision, opportunity or blocker do you want help with? | `con.question` | long text |  | Always (when its service is chosen) | required; min 10 chars; max 2000 chars | Question / decision |  | essential |
| Which kind of help? | `con.engagement` | several choices | Discovery workshop (`workshop`); Readiness review (`readiness`); Process mapping (`process`); AI roadmap (`roadmap`); Architecture review (`architecture`); Feasibility (`feasibility`); Vendor or platform selection (`vendor`); Governance (`governance`); Team enablement (`enablement`); Not sure (`not_sure`) | Always (when its service is chosen) | required; listed, visible options only | Engagement type |  | essential |
| What have you already tried? | `con.tried` | long text |  | Always (when its service is chosen) | optional; max 1000 chars | Already tried |  | estimate |

### Context and deliverable (`con_context`)

Sources: [NISTAI](https://airc.nist.gov/airmf-resources/airmf/5-sec-core/), [GOVHELP](https://www.gov.uk/service-manual/design/help-text)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Where are you today with AI? | `con.maturity` | one choice | Exploring (`exploring`); Experimenting (`experimenting`); Some use in production (`production`); Scaling across teams (`scaling`) | Always (when its service is chosen) | optional; must be a listed, visible option | Maturity |  | estimate |
| Relevant systems and data | `con.systems` | long text |  | Always (when its service is chosen) | optional; max 1000 chars | Systems and data |  | estimate |
| Constraints we should know about | `con.constraints` | long text |  | Always (when its service is chosen) | optional; max 1000 chars | Constraints |  | estimate |
| What would you like to receive? | `con.deliverable` | several choices | Advisory session (`session`); Audit of the current process (`audit`); Strategy document (`strategy`); Workshop (`workshop`); Pilot plan (`pilot`); Implementation advisory (`advisory`); Ongoing support (`ongoing`) | Always (when its service is chosen) | optional; listed, visible options only | Deliverable |  | estimate |
| Who sponsors this internally? | `con.sponsor` | short text |  | Always (when its service is chosen) | optional; max 120 chars | Sponsor |  | estimate |
| When do you need to decide? | `con.decision_date` | date |  | Always (when its service is chosen) | optional | Decision date |  | estimate |
| How will the recommendation be used? | `con.use` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Use of recommendation |  | advanced |
| Internal policies or industry rules that apply | `con.policies` | long text |  | Always (when its service is chosen) | optional; max 1000 chars | Policies / industry |  | advanced |
| How will you measure business impact? | `con.impact` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Impact measures |  | advanced |

## Cybersecurity

Scoped, authorised security reviews and remediation planning, including AI systems.

### Security need (`sec_need`)

Sources: [NCSC](https://www.ncsc.gov.uk/guidance/penetration-testing)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| What do you need? | `sec.services` | several choices | Security posture review (`posture`); Scoping an authorised VAPT (`vapt`); Cloud security review (`cloud`); AI application security review (`ai_app`); Compliance readiness (`compliance`); Remediation planning (`remediation`); Defensive monitoring advice (`monitoring`); We have an active incident (`incident`) | Always (when its service is chosen) | required; listed, visible options only | Security services | Engagement type | essential |
| What's prompting this? | `sec.reason` | long text |  | Always (when its service is chosen) | required; max 1500 chars | Business reason |  | essential |
|  — “We'll flag this for priority review. This form isn't monitored around the clock, so we can't promise an immediate response. If you need emergency help now, contact your incident response provider or the relevant authority as well.” | `sec.incident_notice` | information only |  | `sec.services` includes “We have an active incident” | optional |  |  | notice |
| Broadly, what is affected? | `sec.incident_impact` | long text |  | `sec.services` includes “We have an active incident” | required; max 800 chars | Incident impact (broad) |  | essential |
| Best number and time to call you back | `sec.callback` | short text |  | `sec.services` includes “We have an active incident” | required; max 120 chars | Callback |  | essential |

### Scope at a high level (`sec_scope`)

Sources: [NCSC](https://www.ncsc.gov.uk/guidance/penetration-testing), [AWSPT](https://aws.amazon.com/security/penetration-testing/)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| What kind of systems are in scope? | `sec.assets` | several choices | Web application (`web`); API (`api`); Mobile app (`mobile`); Cloud environment (`cloud`); Internal network (`network`); Endpoints / devices (`endpoints`); AI system (`ai`); Other (`other`) | Always (when its service is chosen) | required; listed, visible options only | Asset categories | Effort band | essential |
| Approximate count or size | `sec.size` | short text |  | Always (when its service is chosen) | optional; max 200 chars | Approximate size |  | estimate |
| Environment | `sec.environment` | one choice | Staging (`staging`); Production (`production`); Both (`both`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Environment |  | estimate |
| Preferred service windows | `sec.windows` | short text |  | Always (when its service is chosen) | optional; max 200 chars | Service windows |  | advanced |
| How sensitive are these systems to disruption? | `sec.downtime` | one choice | Low (`low`); Medium (`medium`); High (`high`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Downtime sensitivity |  | estimate |
| Reporting you need | `sec.reporting` | several choices | Executive summary (`exec`); Technical report (`technical`); Retest (`retest`); Remediation support (`remediation`) | Always (when its service is chosen) | optional; listed, visible options only | Reporting |  | estimate |
| Standards you need to meet, if known | `sec.compliance` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Compliance expectations |  | estimate |
|  — “Please don't share target lists, IP addresses, credentials, keys, logs, vulnerability details or network diagrams in this form. We'll arrange a secure channel if they're needed later.” | `sec.scope_notice` | information only |  | Always (when its service is chosen) | optional |  | see NCSC | notice |

### Authority (`sec_authority`)

Sources: [NCSC](https://www.ncsc.gov.uk/guidance/penetration-testing), [AWSPT](https://aws.amazon.com/security/penetration-testing/)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Who owns the systems? | `sec.authority` | one choice | We own them (`own`); A third party owns them; I can arrange written sign-off (`signoff`); They're hosted by a provider whose rules apply (`hosted`); Not sure (`not_sure`) | Always (when its service is chosen) | required; must be a listed, visible option | Authority (client-stated) | Authority verification before any assessment | essential |
| Responsible security contact (name or role) | `sec.contact` | short text |  | Always (when its service is chosen) | optional; max 200 chars | Security contact |  | estimate |
|  — “This form only collects requirements. We won't scan, connect to or test any system until a written scope, proof of ownership and rules of engagement are agreed and signed.” | `sec.authority_notice` | information only |  | Always (when its service is chosen) | optional |  | see NCSC, AWSPT | notice |

## Cloud & DevOps

Setup, migration, deployments and reliable day-to-day operations.

### Cloud outcome (`cloud_goal`)

Sources: [GOVQ](https://design-system.service.gov.uk/patterns/question-pages)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| What outcome do you want? | `cloud.outcome` | long text |  | Always (when its service is chosen) | required; min 10 chars; max 1500 chars | Desired outcome |  | essential |
| Which services? | `cloud.services` | several choices | New setup (`setup`); Migration (`migration`); Deployment automation (CI/CD) (`cicd`); Reliability and monitoring (`reliability`); Cost optimisation (`cost`); Backups and recovery (`backup`); Security hardening (`hardening`); Ongoing management (`managed`) | Always (when its service is chosen) | required; listed, visible options only | Service types | Work packages | essential |

### Current setup (`cloud_current`)

Sources: [AWSPT](https://aws.amazon.com/security/penetration-testing/)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Current provider | `cloud.provider` | one choice | AWS (`aws`); Azure (`azure`); Google Cloud (`gcp`); Shared hosting (`shared`); Other VPS (`vps`); On-premises (`onprem`); None yet (`none`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Current provider |  | estimate |
| Who owns the cloud account? | `cloud.account_owner` | one choice | We do (`us`); A vendor or agency (`vendor`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Account ownership |  | estimate |
| Preferred provider | `cloud.preferred` | one choice | Recommend (`recommend`); AWS (`aws`); Azure (`azure`); Google Cloud (`gcp`); Other (`other`) | Always (when its service is chosen) | optional; must be a listed, visible option | Preferred provider |  | estimate |
| Approximate workloads and environments | `cloud.workloads` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Workloads |  | estimate |
| Runtimes and databases | `cloud.stack` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Runtimes / databases |  | advanced |
| Regions and expected traffic | `cloud.regions` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Regions / traffic |  | advanced |

### Deployments (`cloud_delivery`)

Sources: [DORA](https://www.atlassian.com/devops/frameworks/dora-metrics)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| How do you release today? | `cloud.release_method` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Current release method |  | estimate |
| Code repository | `cloud.repo` | one choice | GitHub (`github`); GitLab (`gitlab`); Bitbucket (`bitbucket`); Azure DevOps (`azure`); Other (`other`); None (`none`) | Always (when its service is chosen) | optional; must be a listed, visible option | Repository platform |  | estimate |
| How often do you release? | `cloud.frequency` | one choice | Daily (`daily`); Weekly (`weekly`); Monthly (`monthly`); Rarely (`rarely`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Release frequency |  | estimate |
| Infrastructure as code? | `cloud.iac` | one choice | We use it (`yes`); We'd like it (`want`); No (`no`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Infrastructure as code |  | advanced |
| Containers or Kubernetes? | `cloud.containers` | one choice | Yes (`yes`); No (`no`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Containers |  | advanced |
| Who approves production releases? | `cloud.approver` | short text |  | Always (when its service is chosen) | optional; max 120 chars | Release approver |  | advanced |

### Migration (`cloud_migration`)

Sources: [AWS7R](https://docs.aws.amazon.com/prescriptive-guidance/latest/large-migration-guide/migration-strategies.html)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Moving from | `cloud.mig_source` | short text |  | Always (when its service is chosen) | required; max 200 chars | Migration source |  | essential |
| Moving to | `cloud.mig_destination` | short text |  | Always (when its service is chosen) | optional; max 200 chars | Migration destination |  | estimate |
| Rough workload count and data size | `cloud.mig_size` | short text |  | Always (when its service is chosen) | optional; max 200 chars | Migration size |  | estimate |
| Acceptable downtime | `cloud.mig_downtime` | one choice | None (`none`); Minutes (`minutes`); A few hours (`hours`); A weekend (`weekend`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Downtime tolerance |  | estimate |
| Target cut-over window | `cloud.mig_window` | short text |  | Always (when its service is chosen) | optional; max 200 chars | Cut-over window |  | advanced |
| Testing and rollback expectations | `cloud.mig_rollback` | long text |  | Always (when its service is chosen) | optional; max 1000 chars | Testing / rollback |  | advanced |

### Running it (`cloud_ops`)

Sources: [DORA](https://www.atlassian.com/devops/frameworks/dora-metrics), [OWASPLOG](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| If something fails, how long could you be offline? | `cloud.recovery_time` | one choice | Minutes (`minutes`); Hours (`hours`); About a day (`day`); Longer (`longer`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Acceptable downtime (RTO) |  | estimate |
| How much recent data could you afford to lose? | `cloud.data_loss` | one choice | None (`none`); Minutes (`minutes`); Hours (`hours`); A day (`day`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Acceptable data loss (RPO) |  | estimate |
| Support hours | `cloud.support_hours` | one choice | Business hours (`business`); Extended hours (`extended`); 24/7 (`247`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Support hours |  | estimate |
| Current monthly cloud spend, if known | `cloud.spend` | short text |  | Always (when its service is chosen) | optional; max 120 chars | Current spend |  | estimate |
| After setup | `cloud.handover` | one choice | We'll run it ourselves (`client`); CoreDhristi manages it (`managed`); Shared (`mixed`); Not sure (`not_sure`) | Always (when its service is chosen) | optional; must be a listed, visible option | Operating model | Managed-service line item | estimate |
| Residency or compliance requirements | `cloud.compliance` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Residency / compliance |  | advanced |
| Who receives alerts today? | `cloud.monitoring_owner` | short text |  | Always (when its service is chosen) | optional; max 200 chars | Alert owner |  | advanced |
|  — “Please don't share passwords, cloud keys, repository tokens or other secrets here.” | `cloud.secrets_notice` | information only |  | Always (when its service is chosen) | optional |  | see OWASPLOG | notice |

## Help me choose (exclusive)

Describe your goal and we'll recommend where to start.

### Tell us what you're trying to do (`help_goal`)

Sources: [GOVQ](https://design-system.service.gov.uk/patterns/question-pages)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| What are you trying to achieve? | `help.goal` | long text |  | Always (when its service is chosen) | required; min 10 chars; max 2000 chars | Goal |  | essential |
| What do you use today? | `help.current` | short text |  | Always (when its service is chosen) | optional; max 300 chars | Current tools |  | estimate |
| Anything you're already considering? | `help.areas` | several choices | Website (`website`); CRM (`crm`); AI automation (`automation`); Advice (`advice`); Security (`security`); Cloud (`cloud`) | Always (when its service is chosen) | optional; listed, visible options only | Areas of interest |  | estimate |

## About you (`contact`)

Sources: [WCAG337](https://www.w3.org/WAI/WCAG22/Understanding/redundant-entry.html), [DPDP](https://static.pib.gov.in/WriteReadData/specificdocs/documents/2025/nov/doc20251117695301.pdf)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Full name | `contact.name` | short text |  | Always (when its service is chosen) | required; min 2 chars; max 120 chars | Name |  | essential |
| Work email | `contact.email` | email |  | Always (when its service is chosen) | required; max 254 chars; email format | Email |  | essential |
| Are you contacting us for a company? | `contact.org_type` | one choice | Yes, a company (`company`); I'm an individual or founder, pre-launch (`individual`) | Always (when its service is chosen) | required; must be a listed, visible option | Organisation type |  | essential |
| Company name | `contact.company` | short text |  | `contact.org_type` is “Yes, a company” | required; max 140 chars | Company |  | essential |
| Your role | `contact.position` | short text |  | Always (when its service is chosen) | optional; max 120 chars | Role |  | estimate |
| Phone or WhatsApp number, with country code | `contact.phone` | phone |  | Always (when its service is chosen) | optional; max 20 chars; international number, 8–15 digits | Phone |  | estimate |
| How should we contact you? | `contact.preference` | one choice | Email (`email`); Phone call (`phone`); WhatsApp (`whatsapp`) | Always (when its service is chosen) | optional; must be a listed, visible option | Contact preference |  | estimate |
| You may contact me on WhatsApp about this request | `contact.whatsapp_ok` | checkbox |  | `contact.preference` is “WhatsApp” | optional | WhatsApp permission (this request) | see WA, DPDP | estimate |
| Company website | `contact.website` | web address |  | Always (when its service is chosen) | optional; max 200 chars; https/http web address | Website |  | estimate |
| Industry | `contact.industry` | short text |  | Always (when its service is chosen) | optional; max 120 chars | Industry |  | estimate |
| Country or region | `contact.region` | short text |  | Always (when its service is chosen) | optional; max 120 chars | Region |  | estimate |
| Time zone | `contact.timezone` | short text |  | Always (when its service is chosen) | optional; max 64 chars | Time zone |  | advanced |

## Budget and timing (`budget`)

Sources: [GOVQ](https://design-system.service.gov.uk/patterns/question-pages)

| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |
|---|---|---|---|---|---|---|---|---|
| Currency | `budget.currency` | dropdown | USD (`USD`); AED (`AED`); SAR (`SAR`); OMR (`OMR`); QAR (`QAR`); KWD (`KWD`); BHD (`BHD`); INR (`INR`); EUR (`EUR`); GBP (`GBP`) | Always (when its service is chosen) | required; must be a listed, visible option; default USD | Currency |  | essential |
| Budget for this project | `budget.impl_mode` | one choice | I have a range (`range`); To be discussed (`tbd`) | Always (when its service is chosen) | required; must be a listed, visible option | Project budget |  | essential |
| From | `budget.impl_min` | number |  | `budget.impl_mode` is “I have a range” | required; ≥ 0; ≤ 100000000 | Project budget from |  | essential |
| To | `budget.impl_max` | number |  | `budget.impl_mode` is “I have a range” | required; ≥ 0; ≤ 100000000; must be ≥ `budget.impl_min` | Project budget to |  | essential |
| Monthly running budget (hosting, platforms, AI usage, support) | `budget.rec_mode` | one choice | I have a range (`range`); To be discussed (`tbd`); Not applicable (`na`) | Always (when its service is chosen) | optional; must be a listed, visible option | Monthly running budget |  | estimate |
| From (per month) | `budget.rec_min` | number |  | `budget.rec_mode` is “I have a range” | required; ≥ 0; ≤ 10000000 | Monthly from |  | essential |
| To (per month) | `budget.rec_max` | number |  | `budget.rec_mode` is “I have a range” | required; ≥ 0; ≤ 10000000; must be ≥ `budget.rec_min` | Monthly to |  | essential |
| Target date | `timeline.launch` | date |  | Always (when its service is chosen) | optional | Target date |  | estimate |
| How urgent is it? | `timeline.urgency` | one choice | Flexible (`flexible`); Within 3 months (`quarter`); Within a month (`month`); Urgent (`urgent`) | Always (when its service is chosen) | optional; must be a listed, visible option | Urgency |  | estimate |
| What would make this a success? | `success.criteria` | long text |  | Always (when its service is chosen) | optional; max 1500 chars | Success criteria |  | estimate |
| Who makes the final decision? | `decision.owner` | one choice | I do (`me`); Someone else (`other`); A group or committee (`group`) | Always (when its service is chosen) | optional; must be a listed, visible option | Decision owner |  | estimate |
| Their role | `decision.owner_detail` | short text |  | `decision.owner` is “Someone else” / “A group or committee” | optional; max 120 chars | Decision owner role |  | estimate |
| Anything else we should know? | `notes.extra` | long text |  | Always (when its service is chosen) | optional; max 3000 chars | Additional notes |  | estimate |

## Uploads and links

Sources: [OWASPUP](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html), [WSTGUP](https://owasp.org/www-project-web-security-testing-guide/latest/4-Web_Application_Security_Testing/10-Business_Logic_Testing/08-Test_Upload_of_Unexpected_File_Types)

| Category | Kinds | Extensions | Max size |
|---|---|---|---|
| Logo | image | png, jpg, jpeg, webp | 15 MB |
| Images | image | png, jpg, jpeg, webp | 15 MB |
| Video | video | mp4 | 250 MB |
| Documents (PDF) | pdf | pdf | 20 MB |

Up to 12 files and 400 MB in total, sent in 4 MB chunks; up to 10 https links. The server values in `config/cored.php` are authoritative. Links are stored as text and are never fetched by the server. PDFs with JavaScript or launch actions are rejected; images are decoded and must match their signature. Files stay `pending_review` until a staff member with the files permission releases them (or a configured scanner passes them).

## Later — deliberately not asked in the form

| Information | Service | Why later / how | Source |
|---|---|---|---|
| Admin logins, API keys, cloud credentials, repository tokens | All | Never collected by the portal. Access is granted by the client in their own tools (invite a user, scoped role) after a contract. | [OWASPLOG](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html) |
| Exact target list: IPs, hostnames, URLs, accounts to test | Cybersecurity | Only in the signed scope / rules of engagement, sent through a secure channel. | [NCSC](https://www.ncsc.gov.uk/guidance/penetration-testing) |
| Written testing authorisation and provider notifications | Cybersecurity | Signed after scoping; the form only asks who can authorise. | [AWSPT](https://aws.amazon.com/security/penetration-testing/) |
| Vulnerability details, logs, network diagrams, incident evidence | Cybersecurity | The form tells clients not to share these; arranged securely if needed. | [NCSC](https://www.ncsc.gov.uk/guidance/penetration-testing) |
| Legal entity, billing address, tax ids | All | Needed for a quote or invoice, not for a brief. | [DPDP](https://static.pib.gov.in/WriteReadData/specificdocs/documents/2025/nov/doc20251117695301.pdf) |
| Domain registrant details and payment for a domain | Website | The client registers or approves the domain; nothing is bought from the form. | [ICANN](https://icann.org/resources/pages/registration-data-accurate-2023-11-02-en) |
| Full data export or sample records with personal data | CRM / AI / Cloud | Synthetic or redacted samples are requested later under a data-processing agreement. | [DPDP](https://static.pib.gov.in/WriteReadData/specificdocs/documents/2025/nov/doc20251117695301.pdf) |
| Brand guidelines, full content inventory, page copy | Website | Uploads take a few samples now; the full set comes in discovery. | [GOVHELP](https://www.gov.uk/service-manual/design/help-text) |
| SLA terms, penalties, support response times | All | Commercial terms belong in the proposal, and the portal makes no service promises. | [GOVHELP](https://www.gov.uk/service-manual/design/help-text) |

## CRM statuses

New (`new`), In review (`in_review`), Waiting on client (`waiting`), Quoted (`quoted`), Closed (`closed`)
