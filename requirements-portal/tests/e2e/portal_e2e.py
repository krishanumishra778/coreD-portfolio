#!/usr/bin/env python3
"""Browser acceptance run of the requirements portal against a local CRM (synthetic data only).

  PORTAL=http://127.0.0.1:5173 MYSQL="mysql -ukrayin -p... krayin" SHOTS=./shots python3 tests/e2e/portal_e2e.py

Scenario 1: Website (ecommerce/Shopify/CoreDhristi-arranged domain) + Agentic CRM (primary), uploads, link, review edit,
            submit, receipt, CRM record check, "start another project" keeps contact only.
Scenario 2: Help me choose, keyboard-only, error summary, discard confirmation.
Scenario 3: Cybersecurity incident path shows the callback questions and never asks for targets/credentials.
Screenshots at 360/390/768/1024/1440/1920 plus axe-core-free structural checks (labels, target size, focus).
"""
import os, re, subprocess, sys, tempfile, pathlib
from playwright.sync_api import sync_playwright, expect

PORTAL = os.environ.get("PORTAL", "http://127.0.0.1:5173")
MYSQL = os.environ.get("MYSQL", "mysql -ukrayin -pkrayinpw krayin")
SHOTS = pathlib.Path(os.environ.get("SHOTS", "shots"))
SHOTS.mkdir(parents=True, exist_ok=True)
passed = failed = 0


def t(name, cond, extra=""):
    global passed, failed
    passed, failed = (passed + 1, failed) if cond else (passed, failed + 1)
    print("PASS" if cond else "FAIL", name, "" if cond else extra)


def sql(q):
    return subprocess.run(MYSQL.split() + ["-N", "-B", "-e", q], capture_output=True, text=True).stdout.strip()


def fixtures():
    from PIL import Image
    d = pathlib.Path(tempfile.mkdtemp())
    Image.new("RGBA", (400, 200), (255, 144, 0, 255)).save(d / "logo.png")
    Image.effect_noise((900, 700), 80).convert("RGB").save(d / "photo.jpg", quality=95)
    (d / "brief.pdf").write_bytes(b"%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n")
    (d / "evil.pdf").write_bytes(b"%PDF-1.4\n1 0 obj<</Type/Catalog/OpenAction<</S/JavaScript/JS(app.alert(1))>>>>endobj\n%%EOF\n")
    return d


def cont(p):
    p.get_by_role("button", name=re.compile(r"^(Continue|Skip this step|Save and return to review)")).click()


def choose(p, group, option):
    p.get_by_role("group", name=re.compile(re.escape(group))).get_by_text(option, exact=True).click()


def a11y_checks(p, label):
    """Every visible control has an accessible name and a >=44px target (WCAG 2.5.8 needs 24; the brief asks for 44)."""
    bad = p.evaluate("""() => {
      const out = [];
      for (const el of document.querySelectorAll('button, a[href], input:not([type=hidden]), select, textarea, summary, label.option, label.service')) {
        const r = el.getBoundingClientRect(); const cs = getComputedStyle(el);
        if (cs.visibility === 'hidden' || cs.display === 'none' || r.width === 0) continue;
        if (el.closest('.hp, .sr-only') || el.classList.contains('sr-only') || (el.tagName === 'INPUT' && el.closest('label.option, label.service'))) continue;
        if (el.tagName === 'A' && el.closest('p, li, dd, .help')) continue;                 // inline text links are exempt
        if (r.height < 44 || r.width < 44) out.push((el.tagName + ' ' + (el.textContent || el.getAttribute('aria-label') || el.id).trim()).slice(0, 60) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height));
        if (['INPUT','SELECT','TEXTAREA'].includes(el.tagName) && !el.labels?.length && !el.getAttribute('aria-label')) out.push('unlabelled ' + el.id);
      }
      return out;
    }""")
    t(f"{label}: targets >=44px and labelled", not bad, bad[:6])
    t(f"{label}: one h1", p.locator("h1").count() == 1)
    overflow = p.evaluate("() => document.documentElement.scrollWidth - document.documentElement.clientWidth")
    t(f"{label}: no horizontal scroll", overflow <= 0, overflow)


def scenario_web_crm(b, fx):
    ctx = b.new_context(viewport={"width": 1440, "height": 900})
    p = ctx.new_page()
    errors = []
    p.on("console", lambda m: errors.append(m.text) if m.type == "error" else None)
    p.goto(PORTAL)
    expect(p.get_by_role("heading", name="Welcome to CoreDhristi")).to_be_visible()
    p.keyboard.press("Shift")                                  # any key ends the intro at once
    p.screenshot(path=str(SHOTS / "portal-welcome-1440.png"))
    t("no persistent storage before start", p.evaluate("() => localStorage.length + sessionStorage.length") == 0)
    p.get_by_role("button", name=re.compile("Start your brief")).click()
    expect(p.get_by_role("heading", name="What can we help with?")).to_be_focused()
    cont(p)
    expect(p.get_by_role("alert")).to_contain_text("Choose at least one service")
    p.get_by_text("Website Development", exact=True).click()
    p.get_by_text("Agentic CRM", exact=True).click()
    p.get_by_role("group", name=re.compile("Which matters most")).get_by_text("Agentic CRM").click()
    p.screenshot(path=str(SHOTS / "portal-services-1440.png"), full_page=True)
    a11y_checks(p, "services 1440")
    cont(p)
    # CRM first (primary)
    expect(p.locator("h1")).to_have_text("Your CRM goal")
    cont(p)
    expect(p.get_by_role("alert")).to_be_visible()
    t("error summary lists missing answers", p.locator(".error-summary li").count() >= 2)
    p.screenshot(path=str(SHOTS / "portal-errors-1440.png"), full_page=True)
    choose(p, "What do you need", "Replace or migrate our CRM")
    choose(p, "How many people", "6–20")
    p.get_by_label(re.compile("^What isn")).fill("Leads from the website get lost in email.") if p.get_by_label(re.compile("^What isn")).count() else None
    for lab in p.locator(".field textarea").all():
        if lab.input_value() == "":
            lab.fill("Leads from the website get lost in email.")
    cont(p)
    # walk remaining CRM sections answering required fields generically
    def answer_required():
        for fs in p.locator("fieldset.field.choice").all():
            if "(required)" in fs.locator("legend").inner_text() and fs.locator("label.option.is-checked").count() == 0:
                fs.locator("label.option").first.click()
        for f in p.locator(".field:not(.choice):not(.ack)").all():
            lab = f.locator("label").first
            if lab.count() and "(required)" in lab.inner_text():
                inp = f.locator("input, textarea, select").first
                if inp.evaluate("e => e.tagName") == "SELECT":
                    continue
                if inp.input_value() == "":
                    inp.fill("Synthetic answer for testing")
        for a in p.locator(".field.ack").all():
            if "(required)" in a.inner_text() and a.locator(".option.is-checked").count() == 0:
                a.locator("label.option").click()
    guard = 0
    while p.locator("h1").inner_text() != "Your website idea" and guard < 10:
        answer_required(); cont(p); guard += 1
    t("CRM sections first, then website", p.locator("h1").inner_text() == "Your website idea")
    p.get_by_label(re.compile("What is the website for")).fill("An online store for handmade home goods across the UAE and Saudi Arabia.") if p.get_by_label(re.compile("What is the website for")).count() else answer_required()
    answer_required(); cont(p)
    # domain: CoreDhristi arranges -> fee notice + ack
    choose(p, "Do you already own a domain", next(o for o in p.get_by_role("group", name=re.compile("Do you already own a domain")).locator(".option-label").all_inner_texts() if "arrange" in o.lower()))
    expect(p.get_by_text("domain purchase and renewal charges", exact=False)).to_be_visible()
    p.get_by_label(re.compile("Preferred domain name")).fill("synthetic-home.ae")
    cont(p)
    t("fee acknowledgement required", p.locator(".error-summary").count() == 1 and "Tick this box" in p.locator(".error-summary").inner_text())
    p.locator(".field.ack label.option").click()
    p.screenshot(path=str(SHOTS / "portal-domain-fee-1440.png"), full_page=True)
    cont(p)
    # type/platform: ecommerce + Shopify
    choose(p, "What kind of website", next(o for o in p.get_by_role("group", name=re.compile("What kind of website")).locator(".option-label").all_inner_texts() if "store" in o.lower() or "commerce" in o.lower()))
    answer_required()
    plat = p.get_by_role("group", name=re.compile("platform", re.I))
    if plat.count():
        sh = plat.get_by_text("Shopify", exact=False)
        if sh.count(): sh.first.click()
    cont(p)
    guard = 0
    while p.locator("h1").inner_text() != "Files and links" and guard < 12:
        h = p.locator("h1").inner_text()
        if h == "About you":
            p.get_by_label(re.compile("^Full name")).fill("Test Client")
            p.get_by_label(re.compile("^Work email")).fill("e2e+client@example.test")
            choose(p, "Are you contacting us for a company", "Yes, a company")
            p.get_by_label(re.compile("^Company name")).fill("Synthetic Test Co")
            p.get_by_label(re.compile("^Phone or WhatsApp")).fill("+971 50 123 4567")
            choose(p, "How should we contact you", "WhatsApp")
            expect(p.get_by_text("You may contact me on WhatsApp about this request")).to_be_visible()
            p.screenshot(path=str(SHOTS / "portal-about-you-1440.png"), full_page=True)
            a11y_checks(p, "about you 1440")
        elif h == "Budget and timing":
            t("currency defaults to USD", p.get_by_label("Currency").input_value() == "USD")
            p.get_by_label("Currency").select_option("AED")
            choose(p, "Budget for this project", "I have a range")
            p.get_by_label(re.compile(r"^From \(AED\)")).fill("20000")
            p.get_by_label(re.compile(r"^To \(AED\)")).fill("5000")
            cont(p)
            t("budget max < min caught client-side", "same as or more than" in p.locator(".error-summary").inner_text())
            p.get_by_label(re.compile(r"^To \(AED\)")).fill("45000")
            t("marketing not pre-ticked anywhere", p.locator("input[type=checkbox]:checked").count() == 0)
        else:
            answer_required()
        cont(p); guard += 1
    # uploads
    expect(p.locator("h1")).to_have_text("Files and links")
    p.locator("#file-logo").set_input_files(str(fx / "logo.png"))
    p.locator("#file-image").set_input_files(str(fx / "photo.jpg"))
    p.locator("#file-document").set_input_files([str(fx / "brief.pdf"), str(fx / "evil.pdf")])
    p.wait_for_function("() => [...document.querySelectorAll('.file-state')].every(e => !/Uploading|Waiting|Checking/.test(e.textContent))", timeout=60000)
    states = p.locator(".file-state").all_inner_texts()
    t("3 files received, unsafe PDF refused", sum("Received" in s for s in states) == 3 and any("scripts or embedded actions" in s for s in states), states)
    p.locator("#file-video").set_input_files({"name": "notes.mp4", "mimeType": "video/mp4", "buffer": b"not really a video" * 10})
    p.wait_for_function("() => [...document.querySelectorAll('.file-state')].every(e => !/Uploading|Waiting|Checking/.test(e.textContent))", timeout=30000)
    t("fake mp4 refused by signature", "contents don’t match" in " ".join(p.locator(".file-state").all_inner_texts()))
    p.locator("#link-url").fill("http://insecure.example.test")
    p.get_by_role("button", name="Add link").click()
    t("http link refused", p.locator("#link-err").count() == 1)
    p.locator("#link-url").fill("https://drive.example.test/brand-folder")
    p.locator("#link-label").fill("Brand folder")
    p.get_by_role("button", name="Add link").click()
    p.screenshot(path=str(SHOTS / "portal-assets-1440.png"), full_page=True)
    a11y_checks(p, "assets 1440")
    cont(p)
    # review
    expect(p.locator("h1")).to_have_text("Check and send")
    t("review lists services with primary", "Agentic CRM (most important)" in p.locator(".review-block").first.inner_text())
    t("review shows normalised phone", "+971501234567" in p.locator("main").inner_text())
    t("review states no commitment", "doesn’t place an order" in p.locator("main").inner_text())
    p.get_by_role("button", name=re.compile("^Edit Budget and timing")).click()
    expect(p.locator("h1")).to_have_text("Budget and timing")
    choose(p, "How urgent is it", "Within 3 months")
    p.get_by_role("button", name=re.compile("Save and return to review")).click()
    expect(p.locator("h1")).to_have_text("Check and send")
    t("edit returned to review", "Within 3 months" in p.locator("main").inner_text())
    p.get_by_role("button", name=re.compile("Send my brief")).click()
    t("notice consent required", "Confirm you’ve read" in p.locator(".error-summary").inner_text())
    p.get_by_text("I’ve read how CoreDhristi will use these details").click()
    p.screenshot(path=str(SHOTS / "portal-review-1440.png"), full_page=True)
    p.get_by_role("button", name=re.compile("Send my brief")).click()
    expect(p.get_by_role("heading", name=re.compile("We have your brief"))).to_be_visible(timeout=20000)
    ref = p.locator(".receipt-ref").inner_text()
    t("receipt shown", re.fullmatch(r"CDR-[2-9A-HJKMNP-TV-Z]{4}-[2-9A-HJKMNP-TV-Z]{4}", ref) is not None, ref)
    p.screenshot(path=str(SHOTS / "portal-receipt-1440.png"), full_page=True)
    row = sql(f"select primary_service, attachment_count, json_length(links), lead_id is not null, person_id is not null, status from cored_requirements where public_ref='{ref}'").split("\t")
    t("CRM record: primary, 3 files, 1 link, lead, person, New", row == ["crm", "3", "1", "1", "1", "new"], row)
    ans = sql(f"select json_extract(answers,'$.\"budget.impl_max\"'), json_extract(answers,'$.\"web.domain_fee_ack\"'), json_extract(answers,'$.\"budget.currency\"') from cored_requirements where public_ref='{ref}'")
    t("CRM record answers", ans.split("\t") == ["45000", "true", '"AED"'], ans)
    t("no persistent storage after submit", p.evaluate("() => localStorage.length + sessionStorage.length + document.cookie.length") == 0)
    t("no console errors", not errors, errors[:3])
    p.get_by_role("button", name="Start another project").click()
    expect(p.locator("h1")).to_have_text("What can we help with?")
    p.get_by_text("Cloud & DevOps", exact=True).click(); cont(p)
    guard = 0
    while p.locator("h1").inner_text() != "About you" and guard < 8:
        answer_required(); cont(p); guard += 1
    t("second project keeps contact details", p.get_by_label(re.compile("^Work email")).input_value() == "e2e+client@example.test")
    ctx.close()
    return ref


def scenario_help_keyboard(b):
    ctx = b.new_context(viewport={"width": 390, "height": 844}, reduced_motion="reduce", has_touch=True, is_mobile=True)
    p = ctx.new_page()
    p.goto(PORTAL)
    t("reduced motion: no intro animation", p.locator(".welcome.is-done").count() == 1)
    p.screenshot(path=str(SHOTS / "portal-welcome-390.png"), full_page=True)
    a11y_checks(p, "welcome 390")
    p.keyboard.press("Tab"); p.keyboard.press("Tab")
    focused = p.evaluate("() => document.activeElement.textContent")
    p.keyboard.press("Tab") if "Start your brief" not in focused else None
    p.keyboard.press("Enter")
    expect(p.locator("h1")).to_have_text("What can we help with?")
    p.get_by_text("Website Development", exact=True).click()
    p.get_by_text("Help me choose", exact=True).click()
    t("help me choose is exclusive", p.locator(".service.is-checked").count() == 1)
    p.screenshot(path=str(SHOTS / "portal-services-390.png"), full_page=True)
    a11y_checks(p, "services 390")
    cont(p)
    p.get_by_role("textbox").first.fill("We want to stop losing enquiries and are not sure where to start.")
    cont(p)
    p.get_by_label(re.compile("^Full name")).fill("Keyboard Tester")
    p.get_by_label(re.compile("^Work email")).fill("kb@example.test")
    p.get_by_role("button", name="Start over").click()
    expect(p.get_by_role("dialog")).to_be_visible()
    p.screenshot(path=str(SHOTS / "portal-discard-390.png"))
    p.keyboard.press("Escape")
    t("escape keeps answers", p.get_by_label(re.compile("^Full name")).input_value() == "Keyboard Tester")
    ctx.close()


def scenario_security(b):
    ctx = b.new_context(viewport={"width": 768, "height": 1024})
    p = ctx.new_page()
    p.goto(PORTAL); p.keyboard.press("Shift")
    p.get_by_role("button", name=re.compile("Start your brief")).click()
    p.get_by_text("Cybersecurity", exact=True).click(); cont(p)
    grp = p.get_by_role("group", name=re.compile("What do you need"))
    grp.locator(".option-label").filter(has_text=re.compile("incident", re.I)).first.click()
    t("incident path asks for callback", p.get_by_label(re.compile("call you back")).count() == 1)
    t("incident notice is honest about response time", "can’t promise an immediate response" in p.locator("main").inner_text().replace("'", "’"))
    text = p.locator("main").inner_text().lower()
    t("no target/credential inputs", all(p.get_by_label(re.compile(w, re.I)).count() == 0 for w in ["password", "ip address", "credential", "api key"]))
    p.screenshot(path=str(SHOTS / "portal-security-768.png"), full_page=True)
    a11y_checks(p, "security 768")
    ctx.close()


def widths(b):
    for w, h in [(360, 740), (390, 844), (768, 1024), (1024, 768), (1440, 900), (1920, 1080)]:
        ctx = b.new_context(viewport={"width": w, "height": h}, reduced_motion="reduce")
        p = ctx.new_page()
        p.goto(PORTAL)
        p.screenshot(path=str(SHOTS / f"portal-w{w}-welcome.png"))
        p.get_by_role("button", name=re.compile("Start your brief")).click()
        p.get_by_text("Website Development", exact=True).click(); cont(p)
        p.screenshot(path=str(SHOTS / f"portal-w{w}-question.png"), full_page=True)
        a11y_checks(p, f"question {w}")
        ctx.close()


if __name__ == "__main__":
    fx = fixtures()
    with sync_playwright() as pw:
        b = pw.chromium.launch()
        scenario_web_crm(b, fx)
        scenario_help_keyboard(b)
        scenario_security(b)
        widths(b)
        b.close()
    print(f"\n{passed} passed, {failed} failed")
    sys.exit(1 if failed else 0)
