#!/usr/bin/env python3
"""Generates app/CoreD/Requirements/schema.json — the single versioned contract for the CoreDhristi
requirements portal (UI) and the CRM (server-side validation, CRM display labels).

Edit this file, run `python3 tools/build_requirements_schema.py`, commit both files.
Bump VERSION whenever a key, option value, required rule or visibility rule changes.

Field attributes
  key        stable data key (namespaced by service)          type    text|textarea|email|tel|url|date|number|single|multi|select|ack|notice
  label      client-facing wording                              crm     CRM display label (defaults to label)
  required   true => required whenever the field is visible     tier    essential|estimate  ("later" questions live in the field map doc only)
  when       visibility rule (see below)                        advanced  shown inside "Add more detail" on that screen
  options    [{v, l, when?, hint?}]                             informs  which estimate/delivery decision the answer feeds
  max/min    length limits (text) or numeric bounds (number)    help    short helper text; notice: body text for type=notice / ack

Visibility rules: {"f": key, "in": [...]}, {"f": key, "notIn": [...]}, {"f": key, "has": [...]} (multi contains any),
{"f": key, "set": true} (answered), {"svc": id} (service selected), {"noSvc": id}, {"all": [...]}, {"any": [...]}.
"""
import json, pathlib

VERSION = "2026-12-04.1"
NOTICE_VERSION = "requirements-notice-2026-12-04.2"

NS = {"v": "not_sure", "l": "Not sure"}


def o(*pairs):
    out = []
    for p in pairs:
        if isinstance(p, dict):
            out.append(p)
        else:
            out.append({"v": p[0], "l": p[1], **(p[2] if len(p) > 2 else {})})
    return out


def F(key, label, type_, **kw):
    f = {"key": key, "label": label, "type": type_}
    f.update(kw)
    f.setdefault("tier", "essential" if kw.get("required") else "estimate")
    if type_ in ("text", "tel", "url", "email") and "max" not in f:
        f["max"] = 200
    if type_ == "textarea" and "max" not in f:
        f["max"] = 3000
    return f


def S(id_, title, fields, intro=None, service=None, when=None):
    s = {"id": id_, "title": title, "fields": fields}
    if intro:
        s["intro"] = intro
    if service:
        s["service"] = service
    if when:
        s["when"] = when
    return s


YNN = o(("yes", "Yes"), ("no", "No"), NS)

# ---------------------------------------------------------------- Website Development
web = [
    S("web_idea", "Your website idea", [
        F("web.idea", "Tell us about your website idea. What should the site help your business achieve?", "textarea", required=True, min=10,
          crm="Idea and goal", informs="Scope, page plan, estimate basis"),
        F("web.project_type", "Is this a new website or a change to an existing one?", "single", required=True, crm="Project type",
          options=o(("new", "A new website"), ("redesign", "Redesign of an existing site"), ("migration", "Move an existing site to a new platform"),
                    ("expansion", "Add pages or features to an existing site")), informs="Discovery effort, migration work"),
        F("web.existing_url", "Link to the current website", "url", required=True, crm="Current website",
          when={"f": "web.project_type", "in": ["redesign", "migration", "expansion"]}, informs="Content audit, redirects"),
        F("web.keep_improve", "What should we keep, and what should improve?", "textarea", max=2000, crm="Keep / improve",
          when={"f": "web.project_type", "in": ["redesign", "migration", "expansion"]}),
        F("web.audience", "Who are your main customers, and in which markets?", "textarea", max=1000, crm="Audience and markets",
          informs="Language, content and SEO plan"),
        F("web.primary_action", "What is the main thing a visitor should do?", "single", required=True, crm="Primary visitor action",
          options=o(("enquiry", "Send an enquiry"), ("booking", "Book a call or appointment"), ("purchase", "Buy online"),
                    ("signup", "Sign up or log in"), ("read", "Read and learn"), ("other", "Something else")), informs="Conversion design, integrations"),
    ], service="web"),
    S("web_domain", "Domain", [
        F("web.domain_status", "Do you already own a domain?", "single", required=True, crm="Domain",
          options=o(("own", "Yes, I own one"), ("client_buy", "No, I'll buy it myself"), ("cored_arrange", "No, I'd like CoreDhristi to arrange it"), NS),
          informs="Domain purchase and DNS tasks"),
        F("web.domain_name", "Domain name", "text", required=True, max=253, pattern="domain", crm="Domain name", when={"f": "web.domain_status", "in": ["own"]},
          help="For example: example.com"),
        F("web.registrar", "Where is it registered, if you know?", "text", max=120, crm="Registrar", when={"f": "web.domain_status", "in": ["own"]},
          help="For example: Hostinger, GoDaddy, Namecheap"),
        F("web.dns_control", "Can you (or your team) change its DNS settings?", "single", crm="DNS control", options=YNN,
          when={"f": "web.domain_status", "in": ["own"]}, informs="Launch dependencies"),
        F("web.domain_preferred", "Preferred domain name and extension", "text", max=253, crm="Preferred domain",
          required=True, when={"f": "web.domain_status", "in": ["cored_arrange"]}, help="For example: yourbrand.com or yourbrand.ae"),
        F("web.domain_preferred_own", "Domain you plan to buy, if decided", "text", max=253, crm="Planned domain",
          when={"f": "web.domain_status", "in": ["client_buy"]}),
        F("web.domain_alternatives", "Alternatives if it's taken", "text", max=300, crm="Alternative domains",
          when={"f": "web.domain_status", "in": ["cored_arrange"]}),
        F("web.domain_fee_ack", "I understand domain charges are separate from development", "ack", required=True, crm="Domain fee notice",
          notice="If CoreDhristi arranges your domain, we'll share the domain purchase and renewal charges for your approval. You'll pay the applicable charges and receive an invoice.",
          when={"f": "web.domain_status", "in": ["cored_arrange"]}, informs="Separate domain line item in the quote"),
    ], service="web"),
    S("web_type", "Site type and platform", [
        F("web.site_type", "What kind of website is it?", "single", required=True, crm="Site type",
          options=o(("business", "Business or company site"), ("landing", "Campaign landing page"), ("ecommerce", "Online store"),
                    ("portfolio", "Portfolio"), ("content", "Content or publishing site"), ("booking", "Booking site"),
                    ("portal", "Web app or customer portal"), ("other", "Something else")), informs="Template, effort band"),
        F("web.site_type_other", "Describe it briefly", "text", required=True, max=200, crm="Site type (other)", when={"f": "web.site_type", "in": ["other"]}),
        F("web.platform", "How would you like it built?", "single", required=True, crm="Platform preference",
          help="Not sure? Choose “Recommend what fits” and we'll suggest an option in the quote.",
          options=o(("recommend", "Recommend what fits"),
                    ("shopify", "Shopify", {"when": {"f": "web.site_type", "in": ["ecommerce"]}, "hint": "Often a good fit for online stores"}),
                    ("custom", "Custom-coded"), ("wordpress", "WordPress"), ("nocode", "No-code / low-code builder"), ("other_cms", "Another CMS"),
                    ("other_ecom", "Another ecommerce platform", {"when": {"f": "web.site_type", "in": ["ecommerce"]}}),
                    ("existing", "Keep our existing platform", {"when": {"f": "web.project_type", "in": ["redesign", "expansion"]}})),
          informs="Stack, licences, hosting path"),
        F("web.platform_detail", "Which platform?", "text", max=120, crm="Platform name", when={"f": "web.platform", "in": ["other_cms", "other_ecom", "existing"]}),
        F("web.editors", "Who will update the content after launch?", "single", crm="Content editing",
          options=o(("team", "Our team will edit it"), ("cored", "We'd like CoreDhristi to maintain it"), ("mix", "A mix"), NS), informs="CMS need, training"),
    ], service="web"),
    S("web_features", "Pages and features", [
        F("web.pages", "Roughly how many pages?", "single", required=True, crm="Page count",
          options=o(("1", "One page"), ("2_5", "2–5"), ("6_15", "6–15"), ("16_40", "16–40"), ("40_plus", "More than 40"), NS), informs="Design and build effort"),
        F("web.languages", "Languages", "text", max=120, crm="Languages", help="Leave blank for English only"),
        F("web.features", "Which features do you need?", "multi", crm="Features", informs="Build scope, integrations",
          options=o(("forms", "Contact or lead forms"), ("booking", "Appointment booking"), ("blog", "Blog or news"), ("accounts", "Member or customer accounts"),
                    ("portal", "Customer portal"), ("search", "Site search"),
                    ("crm", "Send leads to a CRM", {"when": {"noSvc": "crm"}}), ("whatsapp", "WhatsApp chat"), ("email_mkt", "Email newsletter"),
                    ("analytics", "Analytics"), ("chatbot", "AI chat assistant", {"when": {"noSvc": "ai_agents"}}), ("other", "Something else"))),
        F("web.crm_note", "", "notice", notice="You also selected Agentic CRM, so we'll cover lead routing from the website in that section.",
          when={"svc": "crm"}),
        F("web.integrations_detail", "Which tools should the site connect to?", "textarea", max=1000, crm="Integration detail",
          when={"f": "web.features", "has": ["crm", "whatsapp", "email_mkt", "analytics"]}, help="For example: HubSpot, Mailchimp, Google Analytics"),
        F("web.accounts_detail", "What can people do once they sign in, and what can your admins do?", "textarea", max=1500, crm="Accounts and permissions",
          when={"f": "web.features", "has": ["accounts", "portal"]}, informs="Auth, roles, data model"),
        F("web.booking_detail", "Which calendar or booking tool do you use, if any?", "text", max=200, crm="Booking tool",
          when={"f": "web.features", "has": ["booking"]}),
        F("web.accessibility", "Accessibility expectations", "single", advanced=True, crm="Accessibility",
          options=o(("wcag_aa", "Meet WCAG 2.2 AA"), ("basic", "Good basic accessibility"), NS)),
    ], service="web"),
    S("web_store", "Online store", [
        F("web.ecom_catalog", "How many products?", "single", required=True, crm="Catalogue size",
          options=o(("lt50", "Fewer than 50"), ("50_500", "50–500"), ("500_5000", "500–5,000"), ("gt5000", "More than 5,000"), NS), informs="Import effort, plan tier"),
        F("web.ecom_variants", "Do products have variants such as size or colour?", "single", crm="Variants", options=YNN),
        F("web.ecom_content_ready", "Are product photos and descriptions ready?", "single", crm="Product content readiness",
          options=o(("ready", "Ready"), ("partial", "Partly"), ("help", "We need help"))),
        F("web.ecom_countries", "Which countries will you sell to?", "text", required=True, max=300, crm="Selling countries", informs="Markets, shipping, tax setup"),
        F("web.ecom_currencies", "Currencies to show", "text", max=120, crm="Store currencies"),
        F("web.ecom_shipping", "How will orders reach customers?", "multi", crm="Fulfilment",
          options=o(("own", "Our own delivery"), ("courier", "Courier partner"), ("pickup", "Store pickup"), ("digital", "Digital products"), ("dropship", "Dropshipping"), NS)),
        F("web.ecom_payments", "Payment methods", "multi", crm="Payment methods",
          options=o(("cards", "Cards"), ("upi", "UPI"), ("wallets", "Wallets"), ("cod", "Cash on delivery"), ("bnpl", "Buy now, pay later"), ("bank", "Bank transfer"), NS)),
        F("web.ecom_accounts", "Customer accounts", "single", crm="Customer accounts",
          options=o(("required", "Required to buy"), ("optional", "Optional"), ("none", "Guest checkout only"), NS)),
        F("web.ecom_taxes", "Taxes", "single", crm="Tax setup",
          help="Tax rules are your responsibility; we configure the platform to match your adviser's guidance.",
          options=o(("adviser", "Our accountant or adviser will confirm the rules"), ("help", "We need help configuring tax settings"), NS)),
        F("web.ecom_ops", "Store operations you need", "multi", advanced=True, crm="Store operations",
          options=o(("inventory", "Inventory tracking"), ("discounts", "Discount codes"), ("returns", "Returns and refunds"), ("tracking", "Order tracking"),
                    ("subscriptions", "Subscriptions"), ("reviews", "Product reviews"))),
        F("web.ecom_apps", "Apps or tools you already use", "text", max=300, advanced=True, crm="Store apps"),
        F("web.ecom_help", "What should CoreDhristi set up for you?", "multi", crm="Setup help requested",
          options=o(("products", "Product upload"), ("payments", "Payments"), ("shipping", "Shipping"), ("policies", "Store policy pages"),
                    ("theme", "Theme and design"), ("apps", "Apps")), informs="Setup line items"),
        F("web.ecom_migration_volume", "Roughly how many products, customers and orders need to move?", "text", max=300, crm="Migration volume",
          when={"f": "web.project_type", "in": ["migration"]}),
        F("web.ecom_redirects", "Should old links redirect to the new store?", "single", crm="Redirects", options=YNN,
          when={"f": "web.project_type", "in": ["migration", "redesign"]}),
    ], service="web", when={"f": "web.site_type", "in": ["ecommerce"]}),
    S("web_content", "Content and launch", [
        F("web.content_assets", "What do you already have?", "multi", crm="Existing content",
          options=o(("logo", "Logo"), ("brand", "Brand guide"), ("copy", "Written copy"), ("images", "Images"), ("video", "Video"), ("none", "None yet")),
          help="You can upload files in a later step."),
        F("web.content_help", "Where do you want help?", "multi", crm="Content help",
          options=o(("copy", "Writing copy"), ("images", "Images or photography"), ("seo", "SEO basics"), ("translation", "Translation"), ("none", "No help needed"))),
        F("web.examples", "Websites you like, and why", "textarea", max=1500, crm="Reference websites"),
        F("web.seo", "Search and analytics setup", "multi", advanced=True, crm="SEO / analytics",
          options=o(("basics", "On-page SEO basics"), ("redirects", "Redirects from old pages"), ("analytics", "Analytics setup"), ("schema", "Structured data"))),
        F("web.legal_pages", "Privacy, terms and other policy pages", "single", crm="Policy pages",
          help="We add the pages and layout; the policy text should come from you or your legal adviser.",
          options=o(("have", "We have the text"), ("need", "We need the pages added"), NS)),
        F("web.launch_dependencies", "Anything the launch depends on?", "text", max=300, advanced=True, crm="Launch dependencies"),
        F("web.signoff", "Who signs off the website?", "text", max=120, advanced=True, crm="Sign-off owner"),
        F("web.handover", "Handover after launch", "single", crm="Handover",
          options=o(("training", "Training session"), ("docs", "Written guide"), ("both", "Both"), ("none", "Not needed"))),
    ], service="web"),
    S("web_hosting", "Hosting and support", [
        F("web.hosting", "Where should the website be hosted?", "single", required=True, crm="Hosting preference",
          options=o(("platform", "Included with the platform", {"when": {"f": "web.platform", "in": ["shopify", "nocode", "other_ecom"]}}),
                    ("existing", "Our existing hosting"), ("new_client", "New hosting in our own account"), ("cored", "CoreDhristi-managed hosting"),
                    ("recommend", "Recommend a provider"), NS), informs="Hosting line item, deployment path"),
        F("web.hosting_provider", "Hosting provider", "text", max=120, crm="Hosting provider", when={"f": "web.hosting", "in": ["existing", "new_client"]}),
        F("web.hosting_plan", "Plan or runtime, if known", "text", max=200, advanced=True, crm="Hosting plan", when={"f": "web.hosting", "in": ["existing", "new_client"]}),
        F("web.deploy_contact", "Who can give us deployment access?", "text", max=200, crm="Deployment contact",
          help="A name or role only. Please don't send passwords or keys in this form.", when={"f": "web.hosting", "in": ["existing", "new_client"]}),
        F("web.client_hosting_note", "", "notice",
          notice="You can use your own hosting. If you'd like help choosing a provider, we can suggest options and confirm any available benefits before you decide.",
          when={"f": "web.hosting", "in": ["new_client", "recommend", "not_sure"]}),
        F("web.platform_account", "Who will own the platform subscription and store account?", "single", crm="Platform account owner",
          options=o(("client", "We will own it"), ("help", "We need help setting it up in our name"), NS),
          when={"any": [{"f": "web.hosting", "in": ["platform"]}, {"f": "web.platform", "in": ["shopify", "other_ecom", "nocode"]}]},
          help="Platform subscriptions and paid apps are billed by the platform, separately from our work."),
        F("web.hosting_traffic", "Expected monthly visits", "single", crm="Expected traffic", when={"f": "web.hosting", "in": ["cored"]},
          options=o(("lt10k", "Under 10,000"), ("10k_100k", "10,000–100,000"), ("gt100k", "Over 100,000"), NS)),
        F("web.hosting_support", "Support you need with managed hosting", "single", crm="Managed support level", when={"f": "web.hosting", "in": ["cored"]},
          options=o(("updates", "Updates and backups"), ("monitoring", "Updates, backups and monitoring"), ("full", "Full support including content changes"), NS)),
        F("web.hosting_fee_ack", "I understand managed hosting is billed separately", "ack", required=True, crm="Hosting fee notice",
          notice="CoreDhristi-managed hosting is billed separately. We'll include the plan, renewal and applicable usage charges in your quote.",
          when={"f": "web.hosting", "in": ["cored"]}, informs="Separate hosting line item"),
    ], service="web"),
]

# ---------------------------------------------------------------- Agentic CRM
crm = [
    S("crm_goal", "Your CRM goal", [
        F("crm.engagement", "What do you need?", "single", required=True, crm="Engagement",
          options=o(("new", "A new CRM"), ("extend", "Extend our current CRM"), ("replace", "Replace or migrate our CRM"), ("demo", "A demo first")), informs="Discovery and migration effort"),
        F("crm.current_tools", "What do you use today?", "text", max=300, crm="Current tools", help="For example: spreadsheets, HubSpot, Zoho"),
        F("crm.team_size", "How many people will use it?", "single", required=True, crm="Users",
          options=o(("1_5", "1–5"), ("6_20", "6–20"), ("21_100", "21–100"), ("100_plus", "More than 100"), NS), informs="Licences, roles, training"),
        F("crm.pain_points", "What isn't working today?", "textarea", required=True, max=2000, min=5, crm="Pain points"),
        F("crm.outcomes", "Which results matter most?", "multi", crm="Desired outcomes",
          options=o(("response", "Faster lead response"), ("visibility", "Pipeline visibility"), ("adoption", "Team adoption"), ("data", "Cleaner data"),
                    ("automation", "Less manual work"), ("reporting", "Better reporting"))),
    ], service="crm"),
    S("crm_process", "Leads and process", [
        F("crm.lead_sources", "Where do leads come from?", "multi", crm="Lead sources",
          options=o(("website", "Website"), ("whatsapp", "WhatsApp"), ("email", "Email"), ("phone", "Phone"), ("ads", "Ads"), ("referrals", "Referrals"),
                    ("marketplaces", "Marketplaces"), ("events", "Events"), ("other", "Other"))),
        F("crm.website_note", "", "notice", notice="Your website lead forms (from the Website section) will be planned as one of these sources.",
          when={"svc": "web"}),
        F("crm.lead_volume", "New leads per month", "single", crm="Lead volume",
          options=o(("lt100", "Under 100"), ("100_1000", "100–1,000"), ("1000_10000", "1,000–10,000"), ("gt10000", "Over 10,000"), NS), informs="Automation sizing"),
        F("crm.journey", "Describe a typical customer journey in your own words", "textarea", max=2000, crm="Customer journey"),
        F("crm.workflows", "Workflows to include", "multi", advanced=True, crm="Workflows",
          options=o(("routing", "Assignment and routing"), ("cadence", "Follow-up cadence"), ("approvals", "Approvals"), ("quotes", "Quotes"),
                    ("support", "Support tickets"), ("dashboards", "Dashboards"), ("fields", "Custom fields"))),
        F("crm.stages", "Your sales stages, if defined", "text", max=300, advanced=True, crm="Sales stages"),
    ], service="crm"),
    S("crm_people", "Users and controls", [
        F("crm.roles", "Which teams or roles will use it?", "text", max=300, crm="Roles"),
        F("crm.locations", "Offices or regions", "text", max=200, advanced=True, crm="Locations"),
        F("crm.access_rules", "Who should not see certain records?", "textarea", max=1000, advanced=True, crm="Access boundaries"),
        F("crm.audit", "Do you need audit history or data retention rules?", "single", advanced=True, crm="Audit / retention", options=YNN),
        F("crm.owner", "Who owns the rollout and sign-off?", "text", max=120, crm="Rollout owner"),
    ], service="crm", when={"f": "crm.engagement", "notIn": ["demo"]}),
    S("crm_agents", "AI agent help inside the CRM", [
        F("crm.agent_functions", "Where could AI agents help your team?", "multi", crm="Agent functions",
          options=o(("triage", "Lead triage"), ("drafts", "Draft replies"), ("reminders", "Reminders"), ("suggestions", "Follow-up suggestions"),
                    ("updates", "Workflow updates"), ("summaries", "Summaries"), ("none", "Not now"))),
        F("crm.review_required", "Which actions must staff review before they happen?", "textarea", max=1500, crm="Staff review required",
          when={"f": "crm.agent_functions", "has": ["triage", "drafts", "reminders", "suggestions", "updates", "summaries"]}, informs="Human-in-the-loop design"),
        F("crm.agent_data", "What may an agent read or change?", "textarea", max=1000, advanced=True, crm="Agent data access",
          when={"f": "crm.agent_functions", "has": ["triage", "drafts", "reminders", "suggestions", "updates", "summaries"]}),
        F("crm.handoff", "When should a person take over?", "text", max=300, advanced=True, crm="Human takeover",
          when={"f": "crm.agent_functions", "has": ["triage", "drafts", "reminders", "suggestions", "updates", "summaries"]}),
    ], service="crm"),
    S("crm_data", "Integrations and data", [
        F("crm.integrations", "Systems to connect", "multi", crm="Integrations",
          options=o(("erp", "ERP or accounting"), ("email", "Email"), ("whatsapp", "WhatsApp"), ("telephony", "Telephony"), ("calendar", "Calendar"),
                    ("forms", "Forms"), ("billing", "Billing"), ("website", "Website"), ("other", "Other"))),
        F("crm.migration", "Does existing data need to move?", "single", required=True, crm="Data migration", options=YNN,
          when={"f": "crm.engagement", "in": ["extend", "replace"]}),
        F("crm.migration_sources", "Where is the data now?", "text", max=300, crm="Migration sources", when={"f": "crm.migration", "in": ["yes"]}),
        F("crm.migration_volume", "Rough record counts", "text", max=300, crm="Migration volume", when={"f": "crm.migration", "in": ["yes"]},
          help="For example: 12,000 contacts, 3,000 deals"),
        F("crm.migration_history", "How much history to bring", "single", advanced=True, crm="History scope", when={"f": "crm.migration", "in": ["yes"]},
          options=o(("all", "Everything"), ("recent", "Recent years only"), ("active", "Active records only"), NS)),
        F("crm.dedupe", "How should duplicates be handled?", "text", max=300, advanced=True, crm="Duplicate rules", when={"f": "crm.migration", "in": ["yes"]}),
        F("crm.cutover", "Preferred cut-over window", "text", max=200, advanced=True, crm="Cut-over window", when={"f": "crm.migration", "in": ["yes"]}),
        F("crm.data_note", "", "notice", notice="Please don't upload real contact exports. A redacted column list or sample with fake values is enough at this stage.",
          when={"f": "crm.migration", "in": ["yes"]}),
        F("crm.training", "Training and post-launch support", "single", crm="Training / support",
          options=o(("both", "Training and support"), ("training", "Training only"), ("support", "Support only"), ("none", "Not needed"), NS)),
    ], service="crm", when={"f": "crm.engagement", "notIn": ["demo"]}),
]

# ---------------------------------------------------------------- AI Agents & Automation
ai = [
    S("ai_task", "The task to automate", [
        F("ai.task", "What task do you want to automate?", "textarea", required=True, min=10, max=2000, crm="Task", informs="Agent type and effort"),
        F("ai.category", "Which best describes it?", "single", required=True, crm="Category",
          options=o(("support", "Customer support or chatbot"), ("documents", "Document processing"), ("sales", "Sales operations"), ("backoffice", "Back-office workflow"),
                    ("voice", "Voice agent"), ("knowledge", "Internal knowledge assistant"), ("other", "Other"))),
        F("ai.why_now", "Why now?", "text", max=300, crm="Why now"),
        F("ai.current_owner", "Who does it today, and with which tools?", "text", max=300, crm="Current owner and tools"),
        F("ai.outcome", "What result do you expect?", "textarea", max=1000, crm="Expected outcome"),
    ], service="ai_agents"),
    S("ai_flow", "How the work flows", [
        F("ai.trigger", "What starts the task?", "text", required=True, max=300, crm="Trigger", help="For example: a new email, a form submission, a missed call"),
        F("ai.inputs", "What information does it use?", "text", max=300, crm="Inputs"),
        F("ai.steps", "Key steps", "textarea", max=1500, crm="Steps"),
        F("ai.outputs", "What should it produce, and where should that go?", "text", max=300, crm="Outputs and destination"),
        F("ai.frequency", "How often does it happen?", "single", crm="Frequency",
          options=o(("realtime", "Continuously"), ("hourly", "Several times a day"), ("daily", "Daily"), ("weekly", "Weekly"), ("adhoc", "Occasionally"), NS)),
        F("ai.volume", "Rough volume and peak times", "text", max=200, crm="Volume / peaks"),
        F("ai.exceptions", "Important exceptions and what should happen then", "textarea", max=1000, advanced=True, crm="Exceptions and fallback"),
        F("ai.example", "One anonymised example", "textarea", max=1500, advanced=True, crm="Example (anonymised)",
          help="Replace names, numbers and other personal details with placeholders."),
    ], service="ai_agents"),
    S("ai_channels", "Where it runs", [
        F("ai.channels", "Where should it work?", "multi", required=True, crm="Channels",
          options=o(("website", "Website"), ("whatsapp", "WhatsApp"), ("voice", "Phone / voice"), ("email", "Email"), ("internal", "Internal app"), ("crm", "Inside the CRM"), ("other", "Other"))),
        F("ai.languages", "Languages", "text", max=120, crm="Languages"),
        F("ai.hours", "Hours of operation", "single", crm="Hours", options=o(("247", "24/7"), ("business", "Business hours"), NS)),
        F("ai.response_time", "Response-time expectation", "text", max=120, advanced=True, crm="Response time"),
    ], service="ai_agents"),
    S("ai_data", "Data and providers", [
        F("ai.data_sources", "Where does the information come from?", "textarea", max=1000, crm="Data sources"),
        F("ai.sensitivity", "What kinds of data are involved?", "multi", required=True, crm="Data sensitivity",
          options=o(("public", "Public information"), ("internal", "Internal business data"), ("personal", "Personal data"), ("financial", "Financial data"),
                    ("health", "Health data"), NS), informs="Controls, hosting, review effort"),
        F("ai.integrations", "Systems it must connect to", "text", max=300, crm="Integrations"),
        F("ai.provider", "AI provider preference", "single", crm="Provider preference",
          options=o(("recommend", "Recommend"), ("openai", "OpenAI"), ("anthropic", "Anthropic"), ("google", "Google"), ("azure", "Microsoft Azure"), ("open", "Open-source / self-hosted"), ("other", "Other"))),
        F("ai.residency", "Data location or retention requirements", "text", max=300, advanced=True, crm="Residency / retention"),
        F("ai.data_note", "", "notice", notice="Please share categories and redacted examples only — no customer records, credentials or private datasets."),
    ], service="ai_agents"),
    S("ai_controls", "Control and review", [
        F("ai.auto_actions", "Which actions may run automatically?", "textarea", max=1000, crm="Automatic actions"),
        F("ai.review_actions", "What must a person review or approve?", "textarea", required=True, max=1000, crm="Human review", informs="Approval steps"),
        F("ai.escalation", "Who should it escalate to?", "text", max=200, crm="Escalation"),
        F("ai.prohibited", "Anything it must never do?", "textarea", max=1000, advanced=True, crm="Prohibited actions"),
        F("ai.evaluation", "How will you judge that it's working?", "textarea", max=1000, crm="Success measure"),
        F("ai.rollout", "Rollout", "single", crm="Rollout", options=o(("pilot", "Start with a pilot"), ("full", "Full rollout"), NS)),
    ], service="ai_agents"),
]

# ---------------------------------------------------------------- AI / Technology Consulting
con = [
    S("con_goal", "What you need help with", [
        F("con.question", "What decision, opportunity or blocker do you want help with?", "textarea", required=True, min=10, max=2000, crm="Question / decision"),
        F("con.engagement", "Which kind of help?", "multi", required=True, crm="Engagement type",
          options=o(("workshop", "Discovery workshop"), ("readiness", "Readiness review"), ("process", "Process mapping"), ("roadmap", "AI roadmap"),
                    ("architecture", "Architecture review"), ("feasibility", "Feasibility"), ("vendor", "Vendor or platform selection"), ("governance", "Governance"),
                    ("enablement", "Team enablement"), NS)),
        F("con.tried", "What have you already tried?", "textarea", max=1000, crm="Already tried"),
    ], service="consulting"),
    S("con_context", "Context and deliverable", [
        F("con.maturity", "Where are you today with AI?", "single", crm="Maturity",
          options=o(("exploring", "Exploring"), ("experimenting", "Experimenting"), ("production", "Some use in production"), ("scaling", "Scaling across teams"))),
        F("con.systems", "Relevant systems and data", "textarea", max=1000, crm="Systems and data"),
        F("con.constraints", "Constraints we should know about", "textarea", max=1000, crm="Constraints"),
        F("con.deliverable", "What would you like to receive?", "multi", crm="Deliverable",
          options=o(("session", "Advisory session"), ("audit", "Audit of the current process"), ("strategy", "Strategy document"), ("workshop", "Workshop"),
                    ("pilot", "Pilot plan"), ("advisory", "Implementation advisory"), ("ongoing", "Ongoing support"))),
        F("con.sponsor", "Who sponsors this internally?", "text", max=120, crm="Sponsor"),
        F("con.decision_date", "When do you need to decide?", "date", crm="Decision date"),
        F("con.use", "How will the recommendation be used?", "text", max=300, advanced=True, crm="Use of recommendation"),
        F("con.policies", "Internal policies or industry rules that apply", "textarea", max=1000, advanced=True, crm="Policies / industry"),
        F("con.impact", "How will you measure business impact?", "text", max=300, advanced=True, crm="Impact measures"),
    ], service="consulting"),
]

# ---------------------------------------------------------------- Cybersecurity
SEC_SCOPED = ["posture", "vapt", "cloud", "ai_app", "compliance", "remediation", "monitoring"]
sec = [
    S("sec_need", "Security need", [
        F("sec.services", "What do you need?", "multi", required=True, crm="Security services",
          options=o(("posture", "Security posture review"), ("vapt", "Scoping an authorised VAPT"), ("cloud", "Cloud security review"),
                    ("ai_app", "AI application security review"), ("compliance", "Compliance readiness"), ("remediation", "Remediation planning"),
                    ("monitoring", "Defensive monitoring advice"), ("incident", "We have an active incident")), informs="Engagement type"),
        F("sec.reason", "What's prompting this?", "textarea", required=True, max=1500, crm="Business reason"),
        F("sec.incident_notice", "", "notice",
          notice="We'll flag this for priority review. This form isn't monitored around the clock, so we can't promise an immediate response. If you need emergency help now, contact your incident response provider or the relevant authority as well.",
          when={"f": "sec.services", "has": ["incident"]}),
        F("sec.incident_impact", "Broadly, what is affected?", "textarea", required=True, max=800, crm="Incident impact (broad)",
          help="A short description only — no logs, indicators or system details here.", when={"f": "sec.services", "has": ["incident"]}),
        F("sec.callback", "Best number and time to call you back", "text", required=True, max=120, crm="Callback", when={"f": "sec.services", "has": ["incident"]}),
    ], service="cybersecurity"),
    S("sec_scope", "Scope at a high level", [
        F("sec.assets", "What kind of systems are in scope?", "multi", required=True, crm="Asset categories",
          options=o(("web", "Web application"), ("api", "API"), ("mobile", "Mobile app"), ("cloud", "Cloud environment"), ("network", "Internal network"),
                    ("endpoints", "Endpoints / devices"), ("ai", "AI system"), ("other", "Other")), informs="Effort band"),
        F("sec.size", "Approximate count or size", "text", max=200, crm="Approximate size", help="For example: 2 web apps, about 40 API endpoints"),
        F("sec.environment", "Environment", "single", crm="Environment", options=o(("staging", "Staging"), ("production", "Production"), ("both", "Both"), NS)),
        F("sec.windows", "Preferred service windows", "text", max=200, advanced=True, crm="Service windows"),
        F("sec.downtime", "How sensitive are these systems to disruption?", "single", crm="Downtime sensitivity",
          options=o(("low", "Low"), ("medium", "Medium"), ("high", "High"), NS)),
        F("sec.reporting", "Reporting you need", "multi", crm="Reporting",
          options=o(("exec", "Executive summary"), ("technical", "Technical report"), ("retest", "Retest"), ("remediation", "Remediation support"))),
        F("sec.compliance", "Standards you need to meet, if known", "text", max=300, crm="Compliance expectations"),
        F("sec.scope_notice", "", "notice",
          notice="Please don't share target lists, IP addresses, credentials, keys, logs, vulnerability details or network diagrams in this form. We'll arrange a secure channel if they're needed later."),
    ], service="cybersecurity", when={"f": "sec.services", "has": SEC_SCOPED}),
    S("sec_authority", "Authority", [
        F("sec.authority", "Who owns the systems?", "single", required=True, crm="Authority (client-stated)",
          options=o(("own", "We own them"), ("signoff", "A third party owns them; I can arrange written sign-off"), ("hosted", "They're hosted by a provider whose rules apply"), NS),
          informs="Authority verification before any assessment"),
        F("sec.contact", "Responsible security contact (name or role)", "text", max=200, crm="Security contact"),
        F("sec.authority_notice", "", "notice",
          notice="This form only collects requirements. We won't scan, connect to or test any system until a written scope, proof of ownership and rules of engagement are agreed and signed."),
    ], service="cybersecurity", when={"f": "sec.services", "has": SEC_SCOPED}),
]

# ---------------------------------------------------------------- Cloud & DevOps
cloud = [
    S("cloud_goal", "Cloud outcome", [
        F("cloud.outcome", "What outcome do you want?", "textarea", required=True, min=10, max=1500, crm="Desired outcome"),
        F("cloud.services", "Which services?", "multi", required=True, crm="Service types",
          options=o(("setup", "New setup"), ("migration", "Migration"), ("cicd", "Deployment automation (CI/CD)"), ("reliability", "Reliability and monitoring"),
                    ("cost", "Cost optimisation"), ("backup", "Backups and recovery"), ("hardening", "Security hardening"), ("managed", "Ongoing management")),
          informs="Work packages"),
    ], service="cloud_devops"),
    S("cloud_current", "Current setup", [
        F("cloud.provider", "Current provider", "single", crm="Current provider",
          options=o(("aws", "AWS"), ("azure", "Azure"), ("gcp", "Google Cloud"), ("shared", "Shared hosting"), ("vps", "Other VPS"), ("onprem", "On-premises"), ("none", "None yet"), NS)),
        F("cloud.account_owner", "Who owns the cloud account?", "single", crm="Account ownership",
          options=o(("us", "We do"), ("vendor", "A vendor or agency"), NS)),
        F("cloud.preferred", "Preferred provider", "single", crm="Preferred provider",
          options=o(("recommend", "Recommend"), ("aws", "AWS"), ("azure", "Azure"), ("gcp", "Google Cloud"), ("other", "Other"))),
        F("cloud.workloads", "Approximate workloads and environments", "text", max=300, crm="Workloads", help="For example: 3 web apps and 1 database across staging and production"),
        F("cloud.stack", "Runtimes and databases", "text", max=300, advanced=True, crm="Runtimes / databases"),
        F("cloud.regions", "Regions and expected traffic", "text", max=300, advanced=True, crm="Regions / traffic"),
    ], service="cloud_devops"),
    S("cloud_delivery", "Deployments", [
        F("cloud.release_method", "How do you release today?", "text", max=300, crm="Current release method"),
        F("cloud.repo", "Code repository", "single", crm="Repository platform",
          options=o(("github", "GitHub"), ("gitlab", "GitLab"), ("bitbucket", "Bitbucket"), ("azure", "Azure DevOps"), ("other", "Other"), ("none", "None"))),
        F("cloud.frequency", "How often do you release?", "single", crm="Release frequency",
          options=o(("daily", "Daily"), ("weekly", "Weekly"), ("monthly", "Monthly"), ("rarely", "Rarely"), NS)),
        F("cloud.iac", "Infrastructure as code?", "single", advanced=True, crm="Infrastructure as code", options=o(("yes", "We use it"), ("want", "We'd like it"), ("no", "No"), NS)),
        F("cloud.containers", "Containers or Kubernetes?", "single", advanced=True, crm="Containers", options=YNN),
        F("cloud.approver", "Who approves production releases?", "text", max=120, advanced=True, crm="Release approver"),
    ], service="cloud_devops", when={"f": "cloud.services", "has": ["cicd"]}),
    S("cloud_migration", "Migration", [
        F("cloud.mig_source", "Moving from", "text", required=True, max=200, crm="Migration source"),
        F("cloud.mig_destination", "Moving to", "text", max=200, crm="Migration destination"),
        F("cloud.mig_size", "Rough workload count and data size", "text", max=200, crm="Migration size"),
        F("cloud.mig_downtime", "Acceptable downtime", "single", crm="Downtime tolerance",
          options=o(("none", "None"), ("minutes", "Minutes"), ("hours", "A few hours"), ("weekend", "A weekend"), NS)),
        F("cloud.mig_window", "Target cut-over window", "text", max=200, advanced=True, crm="Cut-over window"),
        F("cloud.mig_rollback", "Testing and rollback expectations", "textarea", max=1000, advanced=True, crm="Testing / rollback"),
    ], service="cloud_devops", when={"f": "cloud.services", "has": ["migration"]}),
    S("cloud_ops", "Running it", [
        F("cloud.recovery_time", "If something fails, how long could you be offline?", "single", crm="Acceptable downtime (RTO)",
          options=o(("minutes", "Minutes"), ("hours", "Hours"), ("day", "About a day"), ("longer", "Longer"), NS)),
        F("cloud.data_loss", "How much recent data could you afford to lose?", "single", crm="Acceptable data loss (RPO)",
          options=o(("none", "None"), ("minutes", "Minutes"), ("hours", "Hours"), ("day", "A day"), NS)),
        F("cloud.support_hours", "Support hours", "single", crm="Support hours", options=o(("business", "Business hours"), ("extended", "Extended hours"), ("247", "24/7"), NS)),
        F("cloud.spend", "Current monthly cloud spend, if known", "text", max=120, crm="Current spend"),
        F("cloud.handover", "After setup", "single", crm="Operating model",
          options=o(("client", "We'll run it ourselves"), ("managed", "CoreDhristi manages it"), ("mixed", "Shared"), NS), informs="Managed-service line item"),
        F("cloud.compliance", "Residency or compliance requirements", "text", max=300, advanced=True, crm="Residency / compliance"),
        F("cloud.monitoring_owner", "Who receives alerts today?", "text", max=200, advanced=True, crm="Alert owner"),
        F("cloud.secrets_notice", "", "notice", notice="Please don't share passwords, cloud keys, repository tokens or other secrets here."),
    ], service="cloud_devops"),
]

helpme = [
    S("help_goal", "Tell us what you're trying to do", [
        F("help.goal", "What are you trying to achieve?", "textarea", required=True, min=10, max=2000, crm="Goal"),
        F("help.current", "What do you use today?", "text", max=300, crm="Current tools"),
        F("help.areas", "Anything you're already considering?", "multi", crm="Areas of interest",
          options=o(("website", "Website"), ("crm", "CRM"), ("automation", "AI automation"), ("advice", "Advice"), ("security", "Security"), ("cloud", "Cloud"))),
    ], service="help"),
]

CURRENCIES = ["USD", "AED", "SAR", "OMR", "QAR", "KWD", "BHD", "INR", "EUR", "GBP"]
shared = [
    S("contact", "About you", [
        F("contact.name", "Full name", "text", required=True, min=2, max=120, crm="Name"),
        F("contact.email", "Work email", "email", required=True, max=254, crm="Email"),
        F("contact.org_type", "Are you contacting us for a company?", "single", required=True, crm="Organisation type",
          options=o(("company", "Yes, a company"), ("individual", "I'm an individual or founder, pre-launch"))),
        F("contact.company", "Company name", "text", required=True, max=140, crm="Company", when={"f": "contact.org_type", "in": ["company"]}),
        F("contact.position", "Your role", "text", max=120, crm="Role"),
        F("contact.phone", "Phone or WhatsApp number, with country code", "tel", max=20, pattern="e164", crm="Phone", help="For example: +971 50 123 4567"),
        F("contact.preference", "How should we contact you?", "single", crm="Contact preference",
          options=o(("email", "Email"), ("phone", "Phone call"), ("whatsapp", "WhatsApp"))),
        F("contact.whatsapp_ok", "You may contact me on WhatsApp about this request", "ack", crm="WhatsApp permission (this request)",
          when={"f": "contact.preference", "in": ["whatsapp"]}),
        F("contact.website", "Company website", "url", max=200, crm="Website"),
        F("contact.industry", "Industry", "text", max=120, crm="Industry"),
        F("contact.region", "Country or region", "text", max=120, crm="Region"),
        F("contact.timezone", "Time zone", "text", max=64, advanced=True, crm="Time zone"),
    ]),
    S("budget", "Budget and timing", [
        F("budget.currency", "Currency", "select", required=True, crm="Currency", options=[{"v": c, "l": c} for c in CURRENCIES], default="USD"),
        F("budget.impl_mode", "Budget for this project", "single", required=True, crm="Project budget",
          options=o(("range", "I have a range"), ("tbd", "To be discussed"))),
        F("budget.impl_min", "From", "number", min=0, max=100000000, crm="Project budget from", when={"f": "budget.impl_mode", "in": ["range"]}, required=True),
        F("budget.impl_max", "To", "number", min=0, max=100000000, crm="Project budget to", when={"f": "budget.impl_mode", "in": ["range"]}, required=True, gte="budget.impl_min"),
        F("budget.rec_mode", "Monthly running budget (hosting, platforms, AI usage, support)", "single", crm="Monthly running budget",
          options=o(("range", "I have a range"), ("tbd", "To be discussed"), ("na", "Not applicable"))),
        F("budget.rec_min", "From (per month)", "number", min=0, max=10000000, crm="Monthly from", when={"f": "budget.rec_mode", "in": ["range"]}, required=True),
        F("budget.rec_max", "To (per month)", "number", min=0, max=10000000, crm="Monthly to", when={"f": "budget.rec_mode", "in": ["range"]}, required=True, gte="budget.rec_min"),
        F("timeline.launch", "Target date", "date", crm="Target date"),
        F("timeline.urgency", "How urgent is it?", "single", crm="Urgency",
          options=o(("flexible", "Flexible"), ("quarter", "Within 3 months"), ("month", "Within a month"), ("urgent", "Urgent"))),
        F("success.criteria", "What would make this a success?", "textarea", max=1500, crm="Success criteria"),
        F("decision.owner", "Who makes the final decision?", "single", crm="Decision owner",
          options=o(("me", "I do"), ("other", "Someone else"), ("group", "A group or committee"))),
        F("decision.owner_detail", "Their role", "text", max=120, crm="Decision owner role", when={"f": "decision.owner", "in": ["other", "group"]}),
        F("notes.extra", "Anything else we should know?", "textarea", max=3000, crm="Additional notes"),
    ]),
]

SERVICES = [
    {"id": "web", "label": "Website Development", "summary": "Business sites, landing pages, online stores and web apps."},
    {"id": "crm", "label": "Agentic CRM", "summary": "A CRM shaped around your pipeline, with AI help your team controls."},
    {"id": "ai_agents", "label": "AI Agents & Automation", "summary": "Agents and workflows that take repetitive work off your team."},
    {"id": "consulting", "label": "AI / Technology Consulting", "summary": "Clear advice on what to build, buy or fix next."},
    {"id": "cybersecurity", "label": "Cybersecurity", "summary": "Scoped, authorised security reviews and remediation planning, including AI systems."},
    {"id": "cloud_devops", "label": "Cloud & DevOps", "summary": "Setup, migration, deployments and reliable day-to-day operations."},
]
HELP = {"id": "help", "label": "Help me choose", "summary": "Describe your goal and we'll recommend where to start.", "exclusive": True}

SECTIONS = web + crm + ai + con + sec + cloud + helpme
by_service = {}
for s in SECTIONS:
    by_service.setdefault(s["service"], []).append(s["id"])
for svc in SERVICES + [HELP]:
    svc["sections"] = by_service[svc["id"]]

UPLOADS = {
    "categories": [
        {"id": "logo", "label": "Logo", "kinds": ["image"]},
        {"id": "image", "label": "Images", "kinds": ["image"]},
        {"id": "video", "label": "Video", "kinds": ["video"]},
        {"id": "document", "label": "Documents (PDF)", "kinds": ["pdf"]},
    ],
    "kinds": {
        "image": {"ext": ["png", "jpg", "jpeg", "webp"], "mime": ["image/png", "image/jpeg", "image/webp"], "maxBytes": 15 * 1024 * 1024},
        "video": {"ext": ["mp4"], "mime": ["video/mp4"], "maxBytes": 250 * 1024 * 1024},
        "pdf": {"ext": ["pdf"], "mime": ["application/pdf"], "maxBytes": 20 * 1024 * 1024},
    },
    "maxFiles": 12, "maxTotalBytes": 400 * 1024 * 1024, "chunkBytes": 4 * 1024 * 1024, "maxLinks": 10,
    "note": "Server values in config/cored.php (requirements.uploads) are authoritative; these mirror the defaults for the UI.",
}

schema = {
    "version": VERSION,
    "noticeVersion": NOTICE_VERSION,
    "services": SERVICES,
    "help": HELP,
    "serviceOrder": [s["id"] for s in SERVICES],
    "shared": [s["id"] for s in shared],
    "sections": {s["id"]: s for s in SECTIONS + shared},
    "uploads": UPLOADS,
    "statuses": [
        {"v": "new", "l": "New"}, {"v": "in_review", "l": "In review"}, {"v": "waiting", "l": "Waiting on client"},
        {"v": "quoted", "l": "Quoted"}, {"v": "closed", "l": "Closed"},
    ],
}

# integrity checks
keys = set()
for s in schema["sections"].values():
    for f in s["fields"]:
        assert f["key"] not in keys, f["key"]
        keys.add(f["key"])
        assert f["type"] in {"text", "textarea", "email", "tel", "url", "date", "number", "single", "multi", "select", "ack", "notice"}, f
        if f["type"] in ("single", "multi", "select"):
            vals = [x["v"] for x in f["options"]]
            assert len(vals) == len(set(vals)), f["key"]


def refs(rule):
    if not rule:
        return []
    if "all" in rule or "any" in rule:
        return sum((refs(r) for r in rule.get("all", []) + rule.get("any", [])), [])
    return [rule["f"]] if "f" in rule else []


for s in schema["sections"].values():
    for r in refs(s.get("when")):
        assert r in keys, (s["id"], r)
    for f in s["fields"]:
        for r in refs(f.get("when")) + ([f["gte"]] if "gte" in f else []):
            assert r in keys, (f["key"], r)
        for opt in f.get("options", []):
            for r in refs(opt.get("when")):
                assert r in keys, (f["key"], r)

# Every rule may only reference a field that comes earlier in the walk order (services in serviceOrder, then shared).
# The UI and the server evaluate visibility in one forward pass, so a forward reference would make them disagree.
seen = set()
walk = [sid for svc in SERVICES + [HELP] for sid in svc["sections"]] + [s["id"] for s in shared]
for sid in walk:
    sec = schema["sections"][sid]
    for r in refs(sec.get("when")):
        assert r in seen, ("section forward ref", sid, r)
    for f in sec["fields"]:
        for r in refs(f.get("when")) + ([f["gte"]] if "gte" in f else []):
            assert r in seen, ("forward ref", f["key"], r)
        for opt in f.get("options", []):
            for r in refs(opt.get("when")):
                assert r in seen, ("option forward ref", f["key"], r)
        seen.add(f["key"])

out = pathlib.Path(__file__).resolve().parent.parent / "app/CoreD/Requirements/schema.json"
out.parent.mkdir(parents=True, exist_ok=True)
out.write_text(json.dumps(schema, indent=1, ensure_ascii=False) + "\n")
n = sum(len(s["fields"]) for s in schema["sections"].values())
print(f"wrote {out} — {len(schema['sections'])} sections, {n} fields, version {VERSION}")
