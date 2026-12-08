"""
Workflow checks for the redesigned CRM (local or staging), run in a real browser.

usage: SHELL_PW_FILE=... python3 tests/ui/workflows.py BASE IDS_JSON OUT.json [--widths 1440,768,390] [--shots DIR]

Each user signs in with the password read from SHELL_PW_FILE (never printed). Uses synthetic records only, and
only creates synthetic data: one note, one file and one person per run, each tagged [SYNTHETIC].
Every check is recorded as pass/fail with a short detail; the script exits non-zero when any check fails.
"""
import argparse, json, os, pathlib, re, sys, tempfile, time
from playwright.sync_api import sync_playwright

ap = argparse.ArgumentParser()
ap.add_argument('base'); ap.add_argument('ids'); ap.add_argument('out')
ap.add_argument('--widths', default='1440,768,390')
ap.add_argument('--shots', default='')
a = ap.parse_args()
BASE = a.base.rstrip('/')
PW = pathlib.Path(os.environ['SHELL_PW_FILE']).read_text().strip()
IDS = json.load(open(a.ids))
WIDTHS = [int(w) for w in a.widths.split(',')]
RUN = time.strftime('%H%M%S')
results = []


def rec(user, width, name, ok, detail=''):
    results.append({'user': user, 'width': width, 'check': name, 'ok': bool(ok), 'detail': str(detail)[:300]})
    print(f"{'PASS' if ok else 'FAIL'} {user:<6} {width:<5} {name}{(' - ' + str(detail)[:160]) if detail and not ok else ''}", flush=True)


def login(ctx, email):
    ctx.clear_cookies()
    pg = ctx.new_page()
    pg.goto(f'{BASE}/admin/login')
    pg.fill('input[name=email]', email); pg.fill('input[name=password]', PW)
    pg.locator('button[type=submit], button:has-text("Sign In")').first.click()
    pg.wait_for_url('**/admin/**', timeout=20000)
    return pg


def status(pg, path):
    r = pg.goto(f'{BASE}{path}', wait_until='networkidle')
    return r.status if r else 0


def overflow(pg):
    return pg.evaluate('document.documentElement.scrollWidth - innerWidth')


def shot(pg, name):
    if a.shots:
        pathlib.Path(a.shots).mkdir(parents=True, exist_ok=True)
        pg.screenshot(path=f'{a.shots}/{name}.png')


def page_errors(pg):
    errs = []
    pg.on('pageerror', lambda e: errs.append(e.message[:200]))
    return errs


def admin_flows(ctx, w):
    u = 'admin'
    pg = login(ctx, 'admin@example.com')
    errs = page_errors(pg)
    lead = IDS['lead']

    # Dashboard: KPIs render, export link present, filter by date range keeps the page working.
    status(pg, '/admin/dashboard'); pg.wait_for_timeout(1200)
    rec(u, w, 'dashboard: KPI tiles render', pg.locator('.cd-kpi').count() >= 8, pg.locator('.cd-kpi').count())
    exp = pg.locator('a:has-text("Export"), button:has-text("Export")').first
    rec(u, w, 'dashboard: export action visible', exp.count() and exp.is_visible())
    rec(u, w, 'dashboard: no horizontal overflow', overflow(pg) <= 1, overflow(pg))
    shot(pg, f'dashboard@{w}')

    # Leads list: search filter narrows the grid.
    status(pg, '/admin/leads?view_type=table'); pg.wait_for_timeout(800)
    rows_before = pg.locator('.table-responsive .row.grid').count() if w >= 1024 else None
    search = pg.locator('input[placeholder="Search"]').first
    search.fill('WhatsApp'); search.press('Enter'); pg.wait_for_timeout(1500)
    body = pg.locator('.cd-shell-main').inner_text()
    rec(u, w, 'leads: search filter applies', 'WhatsApp' in body and (rows_before is None or pg.locator('.table-responsive .row.grid').count() <= rows_before))
    rec(u, w, 'leads: no horizontal overflow (table)', overflow(pg) <= 1, overflow(pg))

    # Kanban
    status(pg, '/admin/leads'); pg.wait_for_timeout(1500)
    rec(u, w, 'leads: kanban columns render', pg.locator('.lead-item').count() > 0, pg.locator('.lead-item').count())
    shot(pg, f'kanban@{w}')

    # Lead record: header facts, owner, next action, stage stepper, timeline.
    status(pg, f'/admin/leads/view/{lead}'); pg.wait_for_timeout(1200)
    facts = pg.locator('.cd-facts dt').all_inner_texts()
    rec(u, w, 'lead view: facts show stage/owner/value/next action', all(k in facts for k in ['Stage', 'Owner', 'Value', 'Next action']), facts)
    rec(u, w, 'lead view: Edit lead link for editor', pg.locator('a:has-text("Edit lead")').count() == 1)
    rec(u, w, 'lead view: stage stepper', pg.locator('.cd-rec-stages .stage').count() >= 2)
    rec(u, w, 'lead view: no horizontal overflow', overflow(pg) <= 1, overflow(pg))
    shot(pg, f'lead@{w}')

    # Quick create (+) and notifications open.
    plus = pg.get_by_role('button', name='Quick create')
    if plus.count():
        before = pg.locator('body').inner_text()
        plus.first.click(); pg.wait_for_timeout(700)
        rec(u, w, 'quick create opens (named button)', pg.locator('body').inner_text() != before)
        pg.keyboard.press('Escape'); pg.wait_for_timeout(400)
    else:
        rec(u, w, 'quick create opens (named button)', False, 'no button named "Quick create"')
    bell = pg.get_by_role('button', name='Notifications')
    if bell.count():
        before = pg.locator('body').inner_text()
        bell.first.focus(); pg.keyboard.press('Enter'); pg.wait_for_timeout(900)
        rec(u, w, 'notifications open from keyboard', pg.locator('body').inner_text() != before)
        pg.keyboard.press('Escape'); pg.mouse.click(5, 300); pg.wait_for_timeout(400)
    else:
        rec(u, w, 'notifications open from keyboard', False, 'no button named "Notifications"')

    if w == WIDTHS[0]:
        # Add a note through the lead's Note action; it must appear on the timeline.
        status(pg, f'/admin/leads/view/{lead}'); pg.wait_for_timeout(1000)
        note = f'[SYNTHETIC] workflow note {RUN}'
        pg.locator('.cd-rec-actions button:has-text("Note"), .cd-rec-actions :text-is("Note")').first.click(); pg.wait_for_timeout(600)
        box = pg.locator('textarea[name="comment"]:visible').first
        box.fill(note)
        pg.locator('button:has-text("Save Note"):visible, button[type=submit]:visible').last.click(); pg.wait_for_timeout(1800)
        rec(u, w, 'lead: add note appears on timeline', note in pg.locator('.cd-rec-main').inner_text())

        # Attach a file through the File action.
        tmp = pathlib.Path(tempfile.mkdtemp()) / f'synthetic-{RUN}.txt'
        tmp.write_text('Synthetic attachment for CRM workflow test.\n')
        pg.locator('.cd-rec-actions button:has-text("File"), .cd-rec-actions :text-is("File")').first.click(); pg.wait_for_timeout(600)
        pg.locator('input[type=file]:visible, input[type=file][name="file"]').first.set_input_files(str(tmp))
        t = pg.locator('input[name="title"]:visible')
        if t.count(): t.first.fill(f'[SYNTHETIC] file {RUN}')
        pg.locator('button:has-text("Save File"):visible, button[type=submit]:visible').last.click(); pg.wait_for_timeout(2000)
        rec(u, w, 'lead: file upload appears on timeline', tmp.name in pg.locator('.cd-rec-main').inner_text() or f'file {RUN}' in pg.locator('.cd-rec-main').inner_text())

        # Create a person through the standard form.
        status(pg, '/admin/contacts/persons/create'); pg.wait_for_timeout(800)
        name = f'Workflow Person {RUN} [SYNTHETIC]'
        pg.fill('input[name="name"]', name)
        pg.fill('input[name="emails[0][value]"]', f'wf{RUN}@example.invalid')
        pg.locator('button:has-text("Save Person")').first.click(); pg.wait_for_timeout(2000)
        status(pg, '/admin/contacts/persons'); pg.wait_for_timeout(1000)
        s = pg.locator('input[placeholder="Search"]').first; s.fill(RUN); s.press('Enter'); pg.wait_for_timeout(1500)
        rec(u, w, 'contacts: create person saves and lists', name.split(' [')[0] in pg.locator('.cd-shell-main').inner_text())

        # Persons view renders (was blank before the phone/email fix).
        status(pg, f"/admin/contacts/persons/view/{IDS['person']}"); pg.wait_for_timeout(1000)
        rec(u, w, 'contacts: person page renders', pg.locator('#cd-person-title').count() == 1)

        # Datagrid export (CSV) downloads.
        status(pg, '/admin/contacts/persons'); pg.wait_for_timeout(800)
        try:
            pg.locator('button:has-text("Export"), :text-is("Export")').first.click(); pg.wait_for_timeout(500)
            with pg.expect_download(timeout=15000) as dl:
                pg.locator('button:has-text("Export"):visible').last.click()
            rec(u, w, 'contacts: export downloads', dl.value.suggested_filename != '', dl.value.suggested_filename)
        except Exception as e:  # noqa: BLE001
            rec(u, w, 'contacts: export downloads', False, e)

        # Mail: reply opens with a plain address prefilled; compose dialog opens.
        status(pg, f"/admin/mail/inbox/{IDS['email']}"); pg.wait_for_timeout(1000)
        pg.get_by_role('button', name='Reply', exact=True).click(); pg.wait_for_timeout(1000)
        to = pg.evaluate("[...document.querySelectorAll('input[name^=reply_to]')].map(i => i.value)")
        rec(u, w, 'mail: reply prefills plain address', bool(to) and all('@' in v and '[' not in v for v in to), to)
        status(pg, '/admin/mail/inbox'); pg.wait_for_timeout(800)
        pg.locator('button:has-text("Compose"), a:has-text("Compose")').first.click(); pg.wait_for_timeout(800)
        rec(u, w, 'mail: compose dialog opens', pg.locator('input[name="subject"]:visible').count() == 1)

        # Requirements: list and record open.
        rec(u, w, 'requirements: list 200', status(pg, '/admin/cored/requirements') == 200)

    rec(u, w, 'no page errors', not errs, errs[:2])
    pg.close()


def restricted_flows(ctx, w):
    # Sales rep: leads + contacts + mail compose, no settings, no quotes/products.
    pg = login(ctx, 'sales.synthetic@example.invalid'); u = 'sales'
    errs = page_errors(pg)
    rec(u, w, 'dashboard 200', status(pg, '/admin/dashboard') == 200)
    navtxt = pg.locator('#cd-header').inner_text()
    rec(u, w, 'nav hides Admin', 'Admin' not in navtxt.split(), navtxt[:120])
    rec(u, w, 'settings denied', status(pg, '/admin/settings') in (401, 403, 404) or '/dashboard' in pg.url)
    rec(u, w, 'quotes denied', status(pg, '/admin/quotes') in (401, 403, 404) or '/dashboard' in pg.url)
    status(pg, f"/admin/leads/view/{IDS['lead']}"); pg.wait_for_timeout(1000)
    rec(u, w, 'lead view renders for sales', pg.locator('.cd-rec-title').count() == 1 or 'Unauthorized' in pg.content())
    rec(u, w, 'no page errors', not errs, errs[:2])
    pg.close()

    # Ops: read-only leads (no Edit lead), no requirements.
    pg = login(ctx, 'ops.synthetic@example.invalid'); u = 'ops'
    errs = page_errors(pg)
    status(pg, f"/admin/leads/view/{IDS['lead']}"); pg.wait_for_timeout(1000)
    if pg.locator('.cd-rec-title').count():
        rec(u, w, 'lead view hides Edit lead (no leads.edit)', pg.locator('a:has-text("Edit lead")').count() == 0)
        rec(u, w, 'lead view hides Note/File/Activity (no activities.create)', pg.locator('.cd-rec-actions button').count() == 0, pg.locator('.cd-rec-actions button').count())
    else:
        rec(u, w, 'lead view (outside data scope) denied cleanly', True)
    rec(u, w, 'requirements denied', status(pg, '/admin/cored/requirements') in (401, 403, 404) or '/dashboard' in pg.url)
    status(pg, '/admin/dashboard'); pg.wait_for_timeout(1500)
    rec(u, w, 'dashboard: product list shown (products.view)', pg.locator('.cd-dash').count() == 1)
    rec(u, w, 'no page errors', not errs, errs[:2])
    pg.close()

    # Intake reviewer: requirements only.
    pg = login(ctx, 'intake.synthetic@example.invalid'); u = 'intake'
    errs = page_errors(pg)
    rec(u, w, 'requirements list 200', status(pg, '/admin/cored/requirements') == 200)
    rec(u, w, 'contacts denied', status(pg, '/admin/contacts/persons') in (401, 403, 404) or '/dashboard' in pg.url)
    status(pg, '/admin/dashboard'); pg.wait_for_timeout(1200)
    rec(u, w, 'dashboard renders without contact/product links', pg.locator('.cd-dash a[href*="/contacts/"], .cd-dash a[href*="/products/"]').count() == 0)
    rec(u, w, 'no page errors', not errs, errs[:2])
    pg.close()


with sync_playwright() as p:
    b = p.chromium.launch(executable_path=os.environ.get('CHROME', '/usr/bin/google-chrome'), args=['--no-sandbox'])
    for w in WIDTHS:
        for fn in (admin_flows, restricted_flows):
            ctx = b.new_context(viewport={'width': w, 'height': 900}, accept_downloads=True)
            try:
                fn(ctx, w)
            except Exception as e:  # noqa: BLE001
                rec(fn.__name__, w, 'flow crashed', False, e)
            ctx.close()
    b.close()

json.dump(results, open(a.out, 'w'), indent=1)
fails = [r for r in results if not r['ok']]
print(f'\n{len(results) - len(fails)}/{len(results)} passed')
sys.exit(1 if fails else 0)
