#!/usr/bin/env python3
"""HTTP-level acceptance tests for the requirements API against a running Krayin with the CoreD module.

usage: BASE=http://127.0.0.1:8088 MYSQL="mysql -ukrayin -p... krayin" python3 tests/requirements_api_test.py
Synthetic data only. Needs CORED_TURNSTILE_MODE=off (non-production) and, to exercise multi-chunk uploads,
CORED_REQ_CHUNK_BYTES=65536. Fixtures are generated into a temp folder.
"""
import json, os, secrets, subprocess, sys, tempfile, time, pathlib
import requests

BASE = os.environ.get("BASE", "http://127.0.0.1:8088").rstrip("/")
API = BASE + "/cored/api/requirements"
MYSQL = os.environ.get("MYSQL", "mysql -ukrayin -pkrayinpw krayin")
SCHEMA = json.loads((pathlib.Path(__file__).resolve().parent.parent / "app/CoreD/Requirements/schema.json").read_text())
ORIGIN = os.environ.get("ORIGIN", "https://requirements.coredhristi.com")
H = {"Origin": ORIGIN}
passed = failed = 0


def t(name, cond, extra=""):
    global passed, failed
    if cond:
        passed += 1
        print("PASS", name)
    else:
        failed += 1
        print("FAIL", name, extra)


def sql(q):
    out = subprocess.run(MYSQL.split() + ["-N", "-B", "-e", q], capture_output=True, text=True)
    return out.stdout.strip()


def rid():
    return "t_" + secrets.token_hex(12)


def session():
    r = requests.post(API + "/session", json={"turnstile_token": "x"}, headers=H)
    return r.json()["session"], r.json()["uploads"]


def upload(sess, path, category, service=None, mime=None):
    data = pathlib.Path(path).read_bytes()
    hs = {**H, "X-Requirement-Session": sess}
    r = requests.post(API + "/uploads", json={"category": category, "name": pathlib.Path(path).name, "size": len(data),
                                             "type": mime or "", "service": service}, headers=hs)
    if r.status_code != 200:
        return r.json()
    j = r.json()
    cb = j["chunk_bytes"]
    for i in range(j["chunks"]):
        c = requests.post(API + "/uploads/chunk", data=data[i * cb:(i + 1) * cb],
                          headers={**hs, "Content-Type": "application/octet-stream", "X-Upload-Id": j["id"], "X-Chunk-Index": str(i)})
        assert c.status_code == 200, c.text
    return requests.post(API + "/uploads/complete", json={"id": j["id"]}, headers=hs).json()["file"]


def submit(sess, body):
    return requests.post(API, json=body, headers={**H, "X-Requirement-Session": sess})


def base_answers(email):
    return {
        "contact.name": "Test Client", "contact.email": email, "contact.org_type": "company", "contact.company": "Synthetic Test Co",
        "contact.phone": "+971 50 123 4567", "contact.preference": "whatsapp", "contact.whatsapp_ok": True,
        "budget.currency": "USD", "budget.impl_mode": "range", "budget.impl_min": 5000, "budget.impl_max": 12000,
        "budget.rec_mode": "tbd", "timeline.launch": "2027-03-01", "timeline.urgency": "quarter",
    }


def body(services, answers, **kw):
    b = {"request_id": rid(), "schema_version": SCHEMA["version"], "notice_version": SCHEMA["noticeVersion"], "services": services,
         "answers": answers, "consent": {"processing_notice": True, "marketing": False}, "attachments": [], "links": []}
    b.update(kw)
    return b


def main():
    fx = pathlib.Path(tempfile.mkdtemp())
    from PIL import Image
    Image.new("RGBA", (400, 200), (255, 144, 0, 255)).save(fx / "logo.png")
    Image.effect_noise((900, 700), 80).convert("RGB").save(fx / "photo.jpg", quality=95)          # > 64 KB -> several chunks
    (fx / "doc.pdf").write_bytes(b"%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n")
    (fx / "evil.pdf").write_bytes(b"%PDF-1.4\n1 0 obj<</Type/Catalog/OpenAction<</S/JavaScript/JS(app.alert(1))>>>>endobj\n%%EOF\n")
    (fx / "fake.png").write_bytes(b"<?php echo 1; ?>" + b"A" * 300)
    (fx / "notes.exe").write_bytes(b"MZ" + b"\0" * 100)
    subprocess.run(["ffmpeg", "-y", "-loglevel", "error", "-f", "lavfi", "-i", "color=c=black:s=320x240:d=1", "-c:v", "libx264",
                    "-pix_fmt", "yuv420p", str(fx / "clip.mp4")], check=True)

    # --- CORS / origin
    r = requests.options(API + "/session", headers={"Origin": ORIGIN, "Access-Control-Request-Method": "POST"})
    t("preflight allowed origin 204", r.status_code == 204 and r.headers.get("Access-Control-Allow-Origin") == ORIGIN)
    r = requests.post(API + "/session", json={}, headers={"Origin": "https://evil.example"})
    t("foreign origin POST 403", r.status_code == 403)
    t("GET submit not routed", requests.get(API, headers=H).status_code in (404, 405))

    # --- session / auth
    t("upload without session 401", requests.post(API + "/uploads", json={}, headers=H).status_code == 401)
    t("submit with bogus session 401", submit("x" * 43, {}).status_code == 401)
    s1, pol = session()
    t("session issued with policy", len(s1) == 43 and pol["max_files"] >= 1)

    # --- uploads
    logo = upload(s1, fx / "logo.png", "logo", "web", "image/png")
    t("logo upload -> pending_review (no scanner)", logo.get("state") == "pending_review", logo)
    photo = upload(s1, fx / "photo.jpg", "image", None, "image/jpeg")
    t("multi-chunk jpeg assembled", photo.get("state") == "pending_review" and photo.get("bytes") == (fx / "photo.jpg").stat().st_size, photo)
    vid = upload(s1, fx / "clip.mp4", "video", "web", "video/mp4")
    t("mp4 accepted", vid.get("state") == "pending_review", vid)
    pdf = upload(s1, fx / "doc.pdf", "document", None, "application/pdf")
    t("pdf accepted", pdf.get("state") == "pending_review", pdf)
    evil = upload(s1, fx / "evil.pdf", "document", None, "application/pdf")
    t("pdf with JavaScript rejected", evil.get("state") == "rejected" and evil.get("reason") == "pdf_active_content", evil)
    fake = upload(s1, fx / "fake.png", "image", None, "image/png")
    t("renamed non-image rejected by signature", fake.get("state") == "rejected", fake)
    exe = upload(s1, fx / "notes.exe", "document", None, "application/octet-stream")
    t("exe refused at init", exe.get("error") == "file_type", exe)
    big = requests.post(API + "/uploads", json={"category": "image", "name": "huge.png", "size": 10 ** 9, "type": "image/png"},
                        headers={**H, "X-Requirement-Session": s1}).json()
    t("oversize refused at init", big.get("error") == "file_size", big)
    svg = requests.post(API + "/uploads", json={"category": "logo", "name": "logo.svg", "size": 100, "type": "image/svg+xml"},
                        headers={**H, "X-Requirement-Session": s1}).json()
    t("svg refused (not enabled)", svg.get("error") == "file_type", svg)
    # chunk to someone else's upload id from another session
    s_other, _ = session()
    r = requests.post(API + "/uploads/chunk", data=b"x", headers={**H, "X-Requirement-Session": s_other, "Content-Type": "application/octet-stream",
                                                                   "X-Upload-Id": logo["id"], "X-Chunk-Index": "0"})
    t("cannot touch another session's upload", r.status_code == 404)
    removable = upload(s1, fx / "logo.png", "logo")
    requests.post(API + "/uploads/remove", json={"id": removable["id"]}, headers={**H, "X-Requirement-Session": s1})
    t("removed upload state", sql(f"select state from cored_requirement_attachments where public_id='{removable['id']}'") == "removed")

    # --- validation
    email = f"client+{secrets.token_hex(4)}@example.test"
    a = base_answers(email)
    r = submit(s1, body(["web"], {**a}))
    j = r.json()
    t("missing required web answers -> 422 with keys", r.status_code == 422 and "web.idea" in j.get("errors", {}), j)
    r = submit(s1, body(["web", "help"], a))
    t("help is exclusive", r.status_code == 422 and "services" in r.json().get("errors", {}))
    r = submit(s1, body(["web"], a, schema_version="1999-01-01.0"))
    t("old schema version -> 409", r.status_code == 409)
    bad = {**a, "budget.impl_min": 9000, "budget.impl_max": 100}
    r = submit(s1, body(["help"], {**bad, "help.goal": "Grow our online sales in the GCC"}))
    t("budget max < min rejected", r.status_code == 422 and r.json()["errors"].get("budget.impl_max") == "lt_min", r.text)
    r = submit(s1, body(["help"], {**a, "help.goal": "Grow our online sales in the GCC", "contact.phone": "12345"}))
    t("phone without country code rejected", r.status_code == 422 and "contact.phone" in r.json()["errors"])

    # --- full Website (ecommerce + Shopify + CoreDhristi domain + managed hosting) + CRM brief
    web = {
        "web.idea": "An online store for handmade home goods, selling across the UAE and Saudi Arabia.",
        "web.project_type": "new", "web.primary_action": "purchase",
        "web.domain_status": "cored_arrange", "web.domain_preferred": "synthetic-home.ae", "web.domain_fee_ack": True,
        "web.site_type": "ecommerce", "web.platform": "shopify", "web.pages": "6_15", "web.features": ["analytics", "forms", "whatsapp"],
        "web.ecom_catalog": "50_500", "web.ecom_countries": "United Arab Emirates, Saudi Arabia", "web.ecom_payments": ["cards", "cod"],
        "web.hosting": "platform", "web.platform_account": "client",
        # inactive branch answers that must be dropped:
        "web.existing_url": "https://old.example.test", "web.hosting_fee_ack": True, "web.domain_name": "ignored.example",
        "not.a.field": "x",
    }
    crm = {"crm.engagement": "replace", "crm.team_size": "6_20", "crm.pain_points": "Leads from the website get lost in email.",
           "crm.migration": "yes", "crm.migration_sources": "Spreadsheets", "crm.agent_functions": ["triage", "drafts"],
           "crm.review_required": "Any message sent to a client."}
    b = body(["web", "crm"], {**a, **web, **crm}, primary_service="crm",
             attachments=[{"id": logo["id"], "service": "web"}, {"id": photo["id"]}, {"id": vid["id"]}, {"id": pdf["id"]}],
             links=[{"url": "https://drive.example.test/folder", "label": "Large video", "service": "web"}])
    rx = submit(s1, {**b, "request_id": rid(), "answers": {**b["answers"], "web.features": ["forms", "crm"]}})
    t("web 'send leads to CRM' option hidden when CRM selected", rx.status_code == 422 and rx.json()["errors"].get("web.features") == "invalid_option", rx.text)
    r = submit(s1, b)
    j = r.json()
    t("combined web+crm brief recorded", r.status_code == 200 and j.get("status") == "recorded" and j.get("receipt", "").startswith("CDR-"), r.text)
    receipt = j.get("receipt")
    row = sql(f"select id,lead_id,person_id,primary_service,attachment_count from cored_requirements where public_ref='{receipt}'").split("\t")
    t("requirement row with lead+person", len(row) == 5 and row[1] != "NULL" and row[2] != "NULL" and row[3] == "crm" and row[4] == "4", row)
    req_id = row[0]
    ans = json.loads(sql(f"select answers from cored_requirements where id={req_id}"))
    t("inactive branch answers dropped", "web.existing_url" not in ans and "web.hosting_fee_ack" not in ans and "web.domain_name" not in ans and "not.a.field" not in ans)
    t("active answers kept + normalised", ans.get("contact.phone") == "+971501234567" and ans.get("web.features") == ["forms", "whatsapp", "analytics"])
    t("services rows (primary flagged)", sql(f"select group_concat(concat(service,':',is_primary) order by service) from cored_requirement_services where requirement_id={req_id}") == "crm:1,web:0")
    t("attachments bound to requirement", sql(f"select count(*) from cored_requirement_attachments where requirement_id={req_id}") == "4")
    t("lead created with requirements source", "Requirements: Test Client" in sql(f"select title from leads where id={row[1]}"))
    t("follow-up task created", sql(f"select count(*) from cored_follow_ups where lead_id={row[1]}") == "1")
    t("submitted event logged", sql(f"select count(*) from cored_requirement_events where requirement_id={req_id} and type='submitted'") == "1")

    # --- idempotency
    r2 = submit(s1, b)
    t("same request replayed -> same receipt", r2.status_code == 200 and r2.json().get("status") == "replayed" and r2.json().get("receipt") == receipt)
    t("still one requirement for request_id", sql(f"select count(*) from cored_requirements where request_id='{b['request_id']}'") == "1")
    r3 = submit(s_other, b)
    t("same request_id from another session -> 409, no receipt", r3.status_code == 409 and "receipt" not in r3.json())
    # attachment reuse in another brief
    r4 = submit(s1, body(["help"], {**a, "help.goal": "Something else entirely here"}, attachments=[{"id": logo["id"]}]))
    t("attachment cannot be reused", r4.status_code == 422 and r4.json()["errors"].get("attachments") == "attachment_not_ready")

    # --- second project from the same contact
    r5 = submit(s1, body(["cybersecurity"], {**a, "sec.services": ["vapt"], "sec.reason": "Annual assurance before a tender.",
                                              "sec.assets": ["web", "api"], "sec.authority": "own"}))
    j5 = r5.json()
    t("second project gets its own receipt", r5.status_code == 200 and j5.get("receipt") not in (None, receipt))
    t("same person reused, new lead", sql(f"select count(distinct person_id), count(distinct lead_id) from cored_requirements where contact_email='{email}'") == "1\t2")

    # --- each remaining service
    cases = {
        "ai_agents": {"ai.task": "Answer delivery-status questions on WhatsApp.", "ai.category": "support", "ai.trigger": "Inbound WhatsApp message",
                      "ai.channels": ["whatsapp"], "ai.sensitivity": ["personal"], "ai.review_actions": "Refunds and complaints."},
        "consulting": {"con.question": "Should we build or buy an AI support assistant?", "con.engagement": ["roadmap", "vendor"]},
        "cloud_devops": {"cloud.outcome": "Move two apps off shared hosting with CI/CD.", "cloud.services": ["migration", "cicd"],
                         "cloud.mig_source": "Shared hosting"},
        "help": {"help.goal": "We want to stop losing enquiries and are not sure where to start."},
    }
    for svc, extra in cases.items():
        e2 = f"svc+{svc}+{secrets.token_hex(3)}@example.test"
        rr = submit(s1, body([svc], {**base_answers(e2), **extra}))
        t(f"{svc} brief recorded", rr.status_code == 200 and rr.json().get("status") == "recorded", rr.text)
    # landing page: ecommerce answers dropped
    e3 = f"landing+{secrets.token_hex(3)}@example.test"
    land = {"web.idea": "A campaign landing page for a product launch.", "web.project_type": "new", "web.primary_action": "enquiry",
            "web.domain_status": "own", "web.domain_name": "Example-Synthetic.com", "web.site_type": "landing", "web.platform": "recommend",
            "web.pages": "1", "web.hosting": "existing", "web.hosting_provider": "Hostinger", "web.ecom_catalog": "lt50", "web.platform_account": "client"}
    rr = submit(s1, body(["web"], {**base_answers(e3), **land}))
    t("landing page recorded", rr.status_code == 200, rr.text)
    if rr.status_code == 200:
        la = json.loads(sql(f"select answers from cored_requirements where public_ref='{rr.json()['receipt']}'"))
        t("landing: ecommerce + platform-account answers dropped", "web.ecom_catalog" not in la and "web.platform_account" not in la)
        t("landing: domain normalised to lowercase", la.get("web.domain_name") == "example-synthetic.com")
    rr = submit(s1, body(["web"], {**base_answers(e3), **land, "web.platform": "shopify"}))
    t("shopify option hidden for landing page -> invalid_option", rr.status_code == 422 and rr.json()["errors"].get("web.platform") == "invalid_option")

    # --- honeypot
    hp = body(["help"], {**a, "help.goal": "bot bot bot bot"}, website="spam")
    n0 = sql("select count(*) from cored_requirements")
    rh = submit(s1, hp)
    t("honeypot -> 200, receipt-shaped, nothing stored", rh.status_code == 200 and sql("select count(*) from cored_requirements") == n0
      and __import__("re").fullmatch(r"CDR-[2-9A-HJKMNP-TV-Z]{4}-[2-9A-HJKMNP-TV-Z]{4}", rh.json().get("receipt", "")) is not None)

    print(f"\n{passed} passed, {failed} failed")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
