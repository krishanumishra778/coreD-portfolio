"""Dashboard states check: loaded, empty range, failed request (with retry), dark mode, series switch, export link.

usage: SHELL_PW_FILE=... [CHROME=...] python3 tests/ui/dashboard_states.py BASE OUTDIR [--email admin@example.com]
LOCAL or STAGING only (synthetic data). Exits non-zero on the first failed assertion.
"""
import argparse, os, pathlib, sys
from playwright.sync_api import sync_playwright, expect

ap = argparse.ArgumentParser()
ap.add_argument('base'); ap.add_argument('out')
ap.add_argument('--email', default='admin@example.com')
ap.add_argument('--width', type=int, default=1440)
a = ap.parse_args()
pw = pathlib.Path(os.environ['SHELL_PW_FILE']).read_text().strip()
out = pathlib.Path(a.out); out.mkdir(parents=True, exist_ok=True)
fails = []


def check(name, cond):
    print(('PASS ' if cond else 'FAIL ') + name, flush=True)
    if not cond:
        fails.append(name)


with sync_playwright() as p:
    b = p.chromium.launch(**({'executable_path': os.environ['CHROME']} if os.environ.get('CHROME') else {}), args=['--no-sandbox'])
    ctx = b.new_context(viewport={'width': a.width, 'height': 900})
    page = ctx.new_page()
    page.goto(a.base + '/admin/login')
    page.fill('input[name=email]', a.email); page.fill('input[name=password]', pw)
    page.locator('button[type=submit], button:has-text("Sign In")').first.click()
    page.wait_for_url('**/admin/dashboard**', timeout=30000)
    page.wait_for_load_state('networkidle')

    # Loaded
    check('KPI panel renders 8 figures', page.locator('.cd-kpis .cd-kpi-value').count() == 8)
    check('no misleading +100% when previous period is empty',
          page.locator('.cd-kpi-delta', has_text='100%').count() == 0)
    export = page.locator('a.secondary-button', has_text='Export PDF')
    href = export.get_attribute('href') or ''
    check('export link carries the range', 'export-pdf' in href.replace('_', '-') or 'export' in href and 'start=' in href and 'end=' in href)

    # Series switch
    page.get_by_role('button', name='Won', exact=True).click()
    page.wait_for_load_state('networkidle')
    check('series switch retitles chart', page.locator('#cd-dash-leads-t').inner_text().startswith('Leads won'))
    page.screenshot(path=str(out / 'dashboard-loaded.png'), full_page=True)

    # Empty range (no synthetic data before 2020)
    page.goto(a.base + '/admin/dashboard?start=2019-01-01&end=2019-01-31', wait_until='networkidle')
    page.wait_for_timeout(500)
    check('empty states shown for an empty range', page.locator('.cd-blank').count() >= 4)
    page.screenshot(path=str(out / 'dashboard-empty.png'), full_page=True)

    # Failed stats request, then retry succeeds
    state = {'fail': True}

    def handler(route):
        if state['fail'] and 'type=open-leads-by-states' in route.request.url:
            return route.fulfill(status=500, body='{}', content_type='application/json')
        return route.continue_()

    page.route('**/admin/dashboard/stats**', handler)
    page.goto(a.base + '/admin/dashboard', wait_until='networkidle')
    page.wait_for_timeout(400)
    err = page.locator('.cd-dash-bars .cd-error')
    check('failed panel shows an error with retry', err.count() == 1)
    page.screenshot(path=str(out / 'dashboard-error.png'), full_page=False)
    state['fail'] = False
    err.get_by_role('button', name='Try again').click()
    page.wait_for_load_state('networkidle'); page.wait_for_timeout(300)
    check('retry recovers the panel', page.locator('.cd-dash-bars .cd-error').count() == 0)
    page.unroute('**/admin/dashboard/stats**')

    # Dark mode
    page.evaluate("document.documentElement.classList.add('dark')")
    page.wait_for_timeout(200)
    bg = page.evaluate("getComputedStyle(document.body).backgroundColor")
    check('dark canvas is near-black', bg in ('rgb(11, 11, 11)',))
    page.screenshot(path=str(out / 'dashboard-dark.png'), full_page=True)

    b.close()

sys.exit(1 if fails else 0)
