#!/usr/bin/env python3
"""Builds the research and field map (Markdown) from app/CoreD/Requirements/schema.json.

Every asked question in the portal is one row: wording, key, type, options, visibility rule,
validation, CRM label, what it informs, tier, and the research sources behind it.
The schema is the source of truth; this file only adds the research notes and the
"later" questions that are deliberately not asked in the form.

    python3 tools/build_field_map.py ../../requirements-portal/docs/RESEARCH-FIELD-MAP.md
"""
import json, pathlib, sys

ROOT = pathlib.Path(__file__).resolve().parents[1]
SCHEMA = json.loads((ROOT / "app/CoreD/Requirements/schema.json").read_text())

# Research sources (checked 2026-12-04). Ids are referenced per section / field below.
SOURCES = {
    "GOVQ": ("GOV.UK Design System — Question pages", "https://design-system.service.gov.uk/patterns/question-pages",
             "One idea per screen, a clear heading, back/continue, and a valid 'Not sure' answer where it is a real answer."),
    "GOVCA": ("GOV.UK Design System — Check answers", "https://design-system.service.gov.uk/patterns/check-answers",
              "Review screen with grouped answers and a Change link for each group before sending."),
    "NHSCA": ("NHS service manual — Check answers", "https://service-manual.nhs.uk/design-system/patterns/check-answers",
              "Single check-answers page before confirmation; users must be able to change earlier answers."),
    "GOVHELP": ("GOV.UK Service Manual — Help text", "https://www.gov.uk/service-manual/design/help-text",
                "Know why every question is asked; hint text only where it helps."),
    "WCAG258": ("WCAG 2.2 — Understanding 2.5.8 Target Size (Minimum)", "https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html",
                "AA floor is 24×24 CSS px or spacing; the portal uses 44 px as its own stricter target."),
    "WCAG337": ("WCAG 2.2 — Understanding 3.3.7 Redundant Entry", "https://www.w3.org/WAI/WCAG22/Understanding/redundant-entry.html",
                "Don't ask for the same information twice in one process; 'Start another project' carries contact answers over."),
    "OWASPUP": ("OWASP File Upload Cheat Sheet", "https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html",
                "Allow-list extensions, check signatures, limit size, rename, store outside the web root, scan, restrict access."),
    "WSTGUP": ("OWASP WSTG — Test upload of unexpected file types", "https://owasp.org/www-project-web-security-testing-guide/latest/4-Web_Application_Security_Testing/10-Business_Logic_Testing/08-Test_Upload_of_Unexpected_File_Types",
               "Reject unexpected types quickly; used as the basis of the upload API tests."),
    "OWASPLOG": ("OWASP Logging Cheat Sheet", "https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html",
                 "Exclude personal data, secrets and session ids from logs; the API logs codes and ids only."),
    "TURN": ("Cloudflare Turnstile — Validate the token", "https://developers.cloudflare.com/turnstile/get-started/server-side-validation/",
             "The widget alone does not protect the form; every token is verified server-side with Siteverify."),
    "DPDP": ("DPDP Rules 2025 (PIB summary)", "https://static.pib.gov.in/WriteReadData/specificdocs/documents/2025/nov/doc20251117695301.pdf",
             "Notice must be clear, standalone and state the specific purpose; legal text still needs owner/counsel review."),
    "WA": ("Meta — Get opt-in for WhatsApp", "https://developers.facebook.com/documentation/business-messaging/whatsapp/getting-opt-in",
           "Businesses need opt-in before messaging people on WhatsApp; the portal asks per request, unchecked by default."),
    "ICANN": ("ICANN — Keeping registration data accurate", "https://icann.org/resources/pages/registration-data-accurate-2023-11-02-en",
              "The registrant must keep accurate contact data; so the client, not CoreDhristi, should be registrant, and the form never buys a domain."),
    "SHOPDNS": ("Shopify Help — Connecting a third-party domain", "https://help.shopify.com/en/manual/domains/add-a-domain/connecting-domains",
                "Connecting a domain needs access to the provider's DNS; hence the 'who controls DNS' question."),
    "NCSC": ("NCSC — Penetration testing guidance", "https://www.ncsc.gov.uk/guidance/penetration-testing",
             "A test follows engagement → scoping → testing → reporting; the form only covers the first contact."),
    "AWSPT": ("AWS — Penetration testing policy", "https://aws.amazon.com/security/penetration-testing/",
              "Cloud providers set their own testing rules; the authority question asks who can approve, not for targets."),
    "NISTAI": ("NIST AI RMF 1.0 — Core (Govern, Map, Measure, Manage)", "https://airc.nist.gov/airmf-resources/airmf/5-sec-core/",
               "Map the context and actors, decide what is measured, and keep human review; basis for the control questions."),
    "AWS7R": ("AWS Prescriptive Guidance — Migration strategies (7 Rs)", "https://docs.aws.amazon.com/prescriptive-guidance/latest/large-migration-guide/migration-strategies.html",
              "Rehost/replatform/refactor etc. depend on source, size, downtime and rollback — the migration questions."),
    "DORA": ("DORA metrics (Atlassian overview)", "https://www.atlassian.com/devops/frameworks/dora-metrics",
             "Deployment frequency, lead time, change failure and recovery time frame the delivery questions."),
    "HOST": ("Hostinger — Create a subdomain", "https://www.hostinger.com/support/1583405-how-to-create-and-delete-subdomains-in-hpanel/",
             "Hosting plans: subdomain as an independent website or part of an existing one (used for the deploy plan)."),
}

SECTION_SOURCES = {
    "web_idea": ["GOVQ", "GOVHELP"], "web_domain": ["ICANN", "SHOPDNS", "GOVQ"], "web_type": ["GOVQ"],
    "web_features": ["GOVQ", "WCAG258"], "web_store": ["SHOPDNS", "GOVQ"], "web_content": ["GOVHELP"],
    "web_hosting": ["HOST", "GOVQ"],
    "crm_goal": ["GOVQ"], "crm_process": ["GOVQ"], "crm_people": ["OWASPLOG"], "crm_agents": ["NISTAI"],
    "crm_data": ["AWS7R"],
    "ai_task": ["NISTAI", "GOVHELP"], "ai_flow": ["NISTAI"], "ai_channels": ["WA"], "ai_data": ["NISTAI", "DPDP"],
    "ai_controls": ["NISTAI"],
    "con_goal": ["GOVQ"], "con_context": ["NISTAI", "GOVHELP"],
    "sec_need": ["NCSC"], "sec_scope": ["NCSC", "AWSPT"], "sec_authority": ["NCSC", "AWSPT"],
    "cloud_goal": ["GOVQ"], "cloud_current": ["AWSPT"], "cloud_delivery": ["DORA"], "cloud_migration": ["AWS7R"],
    "cloud_ops": ["DORA", "OWASPLOG"],
    "help_goal": ["GOVQ"], "contact": ["WCAG337", "DPDP"], "budget": ["GOVQ"],
}
FIELD_SOURCES = {"contact.whatsapp_ok": ["WA", "DPDP"], "web.domain_fee_ack": ["ICANN"], "web.hosting_fee_ack": ["HOST"],
                 "cloud.secrets_notice": ["OWASPLOG"], "sec.scope_notice": ["NCSC"], "sec.authority_notice": ["NCSC", "AWSPT"]}

# Questions intentionally NOT asked in the public form (tier "later"): collected only after scoping, through a
# channel agreed with the client. Listing them here keeps the form short and keeps secrets out of it.
LATER = [
    ("Admin logins, API keys, cloud credentials, repository tokens", "All", "Never collected by the portal. Access is granted by the client in their own tools (invite a user, scoped role) after a contract.", "OWASPLOG"),
    ("Exact target list: IPs, hostnames, URLs, accounts to test", "Cybersecurity", "Only in the signed scope / rules of engagement, sent through a secure channel.", "NCSC"),
    ("Written testing authorisation and provider notifications", "Cybersecurity", "Signed after scoping; the form only asks who can authorise.", "AWSPT"),
    ("Vulnerability details, logs, network diagrams, incident evidence", "Cybersecurity", "The form tells clients not to share these; arranged securely if needed.", "NCSC"),
    ("Legal entity, billing address, tax ids", "All", "Needed for a quote or invoice, not for a brief.", "DPDP"),
    ("Domain registrant details and payment for a domain", "Website", "The client registers or approves the domain; nothing is bought from the form.", "ICANN"),
    ("Full data export or sample records with personal data", "CRM / AI / Cloud", "Synthetic or redacted samples are requested later under a data-processing agreement.", "DPDP"),
    ("Brand guidelines, full content inventory, page copy", "Website", "Uploads take a few samples now; the full set comes in discovery.", "GOVHELP"),
    ("SLA terms, penalties, support response times", "All", "Commercial terms belong in the proposal, and the portal makes no service promises.", "GOVHELP"),
]

TYPE_NOTES = {"single": "one choice", "multi": "several choices", "select": "dropdown", "ack": "checkbox",
              "notice": "information only", "textarea": "long text", "text": "short text", "email": "email",
              "tel": "phone", "url": "web address", "date": "date", "number": "number"}


def esc(v):
    return str(v).replace("|", "\\|").replace("\n", " ")


def label_of(key):
    for sec in SCHEMA["sections"].values():
        for f in sec["fields"]:
            if f["key"] == key:
                return f
    return None


def opt_label(key, v):
    f = label_of(key)
    if not f:
        return v
    for o in f.get("options", []):
        if o["v"] == v:
            return o["l"]
    return v


SVC = {s["id"]: s["label"] for s in SCHEMA["services"]}


def rule(w):
    if not w:
        return "Always (when its service is chosen)"
    if "all" in w:
        return " and ".join(rule(x) for x in w["all"])
    if "any" in w:
        return " or ".join(rule(x) for x in w["any"])
    if "svc" in w:
        return f"{SVC.get(w['svc'], w['svc'])} is also chosen"
    if "noSvc" in w:
        return f"{SVC.get(w['noSvc'], w['noSvc'])} is not chosen"
    k = w["f"]
    if "in" in w:
        return f"`{k}` is " + " / ".join(f"“{opt_label(k, v)}”" for v in w["in"])
    if "notIn" in w:
        return f"`{k}` is not " + " / ".join(f"“{opt_label(k, v)}”" for v in w["notIn"])
    if "has" in w:
        return f"`{k}` includes " + " / ".join(f"“{opt_label(k, v)}”" for v in w["has"])
    if "set" in w:
        return f"`{k}` is answered"
    if "gte" in w:
        return f"`{k}` ≥ {w['gte']}"
    return json.dumps(w)


def validation(f):
    out = ["required" if f.get("required") else "optional"]
    t = f["type"]
    if t in ("text", "textarea", "email", "url", "tel"):
        if f.get("min"): out.append(f"min {f['min']} chars")
        if f.get("max"): out.append(f"max {f['max']} chars")
    if t == "number":
        if "min" in f: out.append(f"≥ {f['min']}")
        if "max" in f: out.append(f"≤ {f['max']}")
    if t == "email": out.append("email format")
    if t == "url": out.append("https/http web address")
    if f.get("pattern") == "e164": out.append("international number, 8–15 digits")
    if f.get("pattern") == "domain": out.append("domain name format (example.com)")
    if t in ("single", "select"): out.append("must be a listed, visible option")
    if t == "multi": out.append("listed, visible options only" + (f"; max {f['maxItems']}" if f.get("maxItems") else ""))
    if t == "ack" and f.get("required"): out.append("must be ticked")
    if f.get("gte"): out.append(f"must be ≥ `{f['gte']}`")
    if f.get("default"): out.append(f"default {f['default']}")
    return "; ".join(out)


def options(f):
    if not f.get("options"):
        return ""
    parts = []
    for o in f["options"]:
        s = f"{o['l']} (`{o['v']}`)"
        if o.get("when"):
            s += f" — only if {rule(o['when'])}"
        parts.append(s)
    return "; ".join(parts)


def main(out):
    lines = []
    w = lines.append
    w("# CoreDhristi requirements portal — research and field map")
    w("")
    w(f"Generated from `crm/krayin-cored-module/app/CoreD/Requirements/schema.json` (schema **{SCHEMA['version']}**, notice **{SCHEMA['noticeVersion']}**) "
      "by `tools/build_field_map.py`. Don't edit this file by hand: change the builder or the schema, then regenerate.")
    w("")
    w("**How to read a row.** *Shown when* is the visibility rule. The server re-checks it in the same order: an answer to a hidden or unknown field is dropped, never stored. "
      "*Tier*: **essential** = required to start an estimate; **estimate** = optional but improves the estimate; **advanced** = behind “Add more detail”; "
      "**later** = deliberately not asked in the form (see the last section). *CRM label* is what staff see on the Requirements detail page.")
    w("")
    w("Total asked fields: " + str(sum(len(s["fields"]) for s in SCHEMA["sections"].values())) +
      f" across {len(SCHEMA['sections'])} screens. A client sees only the screens for the services they pick, plus *About you* and *Budget and timing*.")
    w("")
    w("## Sources")
    w("")
    w("| Id | Source | What it decided |")
    w("|---|---|---|")
    for k, (t, u, why) in SOURCES.items():
        w(f"| {k} | [{t}]({u}) | {esc(why)} |")
    w("")
    w("Cross-cutting decisions:")
    w("- Flow: one topic per screen, back link, progress that says steps can change with answers, a review screen with Edit links, then a confirmation with a receipt (GOVQ, GOVCA, NHSCA).")
    w("- “Not sure” is offered wherever it is an honest answer, so clients don't guess (GOVQ).")
    w("- Targets are 44 px (stricter than the 24 px AA floor), checked in the end-to-end tests at six widths (WCAG258).")
    w("- Uploads: allow-list, server-side signature checks, private storage, quarantine until released by staff, size and count limits (OWASPUP, WSTGUP).")
    w("- Bot protection is verified on the server; raw answers and contact details never go to logs or telemetry (TURN, OWASPLOG).")
    w("- Consent: a separate, specific processing notice (required), an unticked marketing option, and a per-request WhatsApp permission (DPDP, WA). The legal text must be approved by the owner.")
    w("")

    for sid in list(SCHEMA["serviceOrder"]) + ["help"] + list(SCHEMA["shared"]):
        if sid == "help":
            svc = SCHEMA["help"]; secs = svc["sections"]; title = svc["label"] + " (exclusive)"
        elif sid in SCHEMA["shared"]:
            secs = [sid]; title = None
        else:
            svc = next(s for s in SCHEMA["services"] if s["id"] == sid); secs = svc["sections"]; title = svc["label"]
        if title:
            w(f"## {title}")
            w("")
            if sid != "help" or True:
                w(esc(svc.get("summary", "")))
                w("")
        for sec_id in secs:
            sec = SCHEMA["sections"][sec_id]
            hdr = "##" if sid in SCHEMA["shared"] else "###"
            w(f"{hdr} {sec['title']} (`{sec_id}`)")
            w("")
            w("Sources: " + ", ".join(f"[{s}]({SOURCES[s][1]})" for s in SECTION_SOURCES.get(sec_id, [])))
            w("")
            w("| Wording | Key | Type | Options | Shown when | Validation | CRM label | Informs | Tier |")
            w("|---|---|---|---|---|---|---|---|---|")
            for f in sec["fields"]:
                tier = "advanced" if f.get("advanced") else f.get("tier", "estimate")
                if f["type"] == "notice":
                    tier = "notice"
                extra = FIELD_SOURCES.get(f["key"])
                informs = f.get("informs", "")
                if extra:
                    informs = (informs + " · " if informs else "") + "see " + ", ".join(extra)
                wording = f["label"]
                if f.get("notice") and f["type"] in ("ack", "notice"):
                    wording += f" — “{f['notice']}”"
                w("| " + " | ".join(esc(x) for x in [
                    wording, f"`{f['key']}`", TYPE_NOTES.get(f["type"], f["type"]), options(f), rule(f.get("when")),
                    validation(f), f.get("crm", f["label"]), informs, tier]) + " |")
            w("")

    up = SCHEMA["uploads"]
    w("## Uploads and links")
    w("")
    w("Sources: " + ", ".join(f"[{s}]({SOURCES[s][1]})" for s in ["OWASPUP", "WSTGUP"]))
    w("")
    w("| Category | Kinds | Extensions | Max size |")
    w("|---|---|---|---|")
    for c in up["categories"]:
        for k in c["kinds"]:
            kd = up["kinds"][k]
            w(f"| {c['label']} | {k} | {', '.join(kd['ext'])} | {kd['maxBytes'] // 1048576} MB |")
    w("")
    w(f"Up to {up['maxFiles']} files and {up['maxTotalBytes'] // 1048576} MB in total, sent in {up['chunkBytes'] // 1048576} MB chunks; up to {up['maxLinks']} https links. "
      "The server values in `config/cored.php` are authoritative. Links are stored as text and are never fetched by the server. PDFs with JavaScript or launch actions are rejected; "
      "images are decoded and must match their signature. Files stay `pending_review` until a staff member with the files permission releases them (or a configured scanner passes them).")
    w("")
    w("## Later — deliberately not asked in the form")
    w("")
    w("| Information | Service | Why later / how | Source |")
    w("|---|---|---|---|")
    for a, b, c, s in LATER:
        w(f"| {esc(a)} | {b} | {esc(c)} | [{s}]({SOURCES[s][1]}) |")
    w("")
    w("## CRM statuses")
    w("")
    w(", ".join(f"{s['l']} (`{s['v']}`)" for s in SCHEMA["statuses"]))
    w("")
    pathlib.Path(out).write_text("\n".join(lines))
    print("wrote", out, len(lines), "lines")


if __name__ == "__main__":
    main(sys.argv[1] if len(sys.argv) > 1 else "RESEARCH-FIELD-MAP.md")
