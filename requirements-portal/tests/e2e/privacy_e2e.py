#!/usr/bin/env python3
"""Privacy notice page: renders under the production CSP with no console errors, keeps 44px targets, and the form links to it.
  PORTAL=http://127.0.0.1:4173 SHOTS=./shots python3 tests/e2e/privacy_e2e.py   (vite preview of the production build)
"""
import os, pathlib, sys
from playwright.sync_api import sync_playwright

PORTAL = os.environ.get("PORTAL", "http://127.0.0.1:4173")
SHOTS = pathlib.Path(os.environ.get("SHOTS", "shots")); SHOTS.mkdir(parents=True, exist_ok=True)
passed = failed = 0


def t(name, cond, extra=""):
    global passed, failed
    passed, failed = (passed + 1, failed) if cond else (passed, failed + 1)
    print("PASS" if cond else "FAIL", name, "" if cond else extra)


with sync_playwright() as p:
    b = p.chromium.launch()
    for w, h in [(360, 780), (1440, 900)]:
        pg = b.new_page(viewport={"width": w, "height": h})
        errs = []
        pg.on("console", lambda m: errs.append(m.text) if m.type == "error" else None)
        pg.goto(PORTAL + "/privacy.html")
        t(f"{w}: heading", pg.locator("h1").inner_text() == "How we use your project requirements")
        t(f"{w}: no console/CSP errors", not errs, errs)
        t(f"{w}: Inter loaded", pg.evaluate("document.fonts.check('16px \"Inter Variable\"')"))
        t(f"{w}: no horizontal scroll", pg.evaluate("document.documentElement.scrollWidth <= innerWidth"))
        small = pg.evaluate("""[...document.querySelectorAll('.top a, .btn')].filter(a => a.getBoundingClientRect().height < 44).length""")
        t(f"{w}: header/button targets >= 44px", small == 0, small)
        pg.screenshot(path=str(SHOTS / f"privacy-{w}.png"), full_page=True)
        pg.close()
    pg = b.new_page()
    pg.goto(PORTAL + "/privacy.html")
    text = pg.inner_text("main")
    for needle in ["CoreDhristi LLP", "ADC-9115", "info@coredhristi.com", "Hostinger", "Cloudflare", "Cloudmersive", "2 years", "24 hours", "requirements-notice-2026-12-04.2"]:
        t(f"notice mentions {needle}", needle in text)
    t("no secrets requested", "Please don’t send passwords" in text)
    pg.goto(PORTAL + "/")
    link = pg.get_by_role("link", name="How we use your details")
    t("welcome links to the notice", link.get_attribute("href") == "/privacy")
    b.close()
print(f"\n{passed} passed, {failed} failed")
sys.exit(1 if failed else 0)
