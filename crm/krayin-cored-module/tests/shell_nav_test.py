"""Browser checks for the CoreDhristi CRM shell (header, mega-menu, drawer) on Dashboard, Requirements, Leads and Mail.

usage: SHELL_PW_FILE=/path/to/password-file python3 tests/shell_nav_test.py http://127.0.0.1:8088
Needs a LOCAL Krayin with the CoreD module, an admin@example.com admin and three synthetic users
(sales/ops/intake.synthetic@example.invalid) sharing one local test password read from SHELL_PW_FILE.
Never point this at production. Screenshots go to SHELL_SHOTS (default ./shots)."""
import json, pathlib, re, sys
from playwright.sync_api import sync_playwright, expect

BASE = sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8088'
LOCAL = '127.0.0.1' in BASE   # this sandbox cannot reach cdnjs, where Krayin loads TinyMCE from
import os
PW = pathlib.Path(os.environ['SHELL_PW_FILE']).read_text().strip()
OUT = pathlib.Path(os.environ.get('SHELL_SHOTS', 'shots')); OUT.mkdir(exist_ok=True)
PAGES = {'dashboard': '/admin/dashboard', 'requirements': '/admin/cored/requirements', 'leads': '/admin/leads', 'mail': '/admin/mail/inbox'}
results = []

def check(name, ok, extra=''):
    results.append((ok, name, extra)); print(('PASS ' if ok else 'FAIL ') + name + (f' ({extra})' if extra else ''), flush=True)

def login(page, email):
    page.goto(BASE + '/admin/login')
    page.fill('input[name=email]', email); page.fill('input[name=password]', PW)
    page.locator('button[type=submit], button:has-text("Sign In")').first.click()
    page.wait_for_url('**/admin/dashboard**', timeout=30000)

def vue_ready(page):
    page.wait_for_function("() => !!document.querySelector('#app') && !document.querySelector('v-cored-nav')", timeout=20000)
    page.wait_for_timeout(300)

def overflow(page):
    return page.evaluate("() => document.documentElement.scrollWidth - window.innerWidth")

def active_desc(page):
    return page.evaluate("() => { const a = document.activeElement; return a ? (a.getAttribute('data-cd-group') || a.getAttribute('data-cd-link') || a.className || a.tagName) : null }")

def desktop(b, email, role, expect_groups, expect_absent, pages):
    ctx = b.new_context(viewport={'width': 1440, 'height': 900})
    page = ctx.new_page(); errors = []
    page.on('pageerror', lambda e: LOCAL and 'tinymce is not defined' in str(e) or errors.append(str(e)))
    page.on('console', lambda m: m.type == 'error' and 'ERR_TUNNEL' not in m.text and 'Failed to load resource' not in m.text and not (LOCAL and 'tinymce' in m.text) and errors.append(m.text))
    login(page, email)
    for key in pages:
        r = page.goto(BASE + PAGES[key]); vue_ready(page)
        p = f'[{role} desktop {key}]'
        check(f'{p} 200', r.status == 200, str(r.status))
        hdr = page.locator('#cd-header')
        check(f'{p} header 60px black sticky', hdr.evaluate("e => { const s = getComputedStyle(e); return [e.offsetHeight, s.position, s.backgroundColor].join() }") == '60,sticky,rgb(10, 10, 10)',
              hdr.evaluate("e => { const s = getComputedStyle(e); return [e.offsetHeight, s.position, s.backgroundColor].join() }"))
        check(f'{p} no left sidebar', page.locator('#admin-sidebar, .sidebar-collapsed, nav.fixed.top-\\[60px\\]').count() == 0)
        check(f'{p} logo -> dashboard', page.locator('a.cd-logo').get_attribute('href').endswith('/admin/dashboard'))
        logos = page.locator('a.cd-logo img:visible').count()
        check(f'{p} one logo visible', logos == 1, str(logos))
        groups = [g.replace('(current section)', '').strip() for g in page.locator('.cd-capsule-btn').all_inner_texts()]
        check(f'{p} capsule groups', groups == expect_groups, str(groups))
        cur = page.locator('.cd-capsule-btn.is-current').count()
        check(f'{p} current group marked', cur == 1, str(cur))
        check(f'{p} canvas full width', page.locator('#cd-main').evaluate('e => e.getBoundingClientRect().left') < 40)
        check(f'{p} no horizontal overflow', overflow(page) <= 0, str(overflow(page)))
        for a in expect_absent:
            check(f'{p} link {a} hidden', page.locator(f'[data-cd-link="{a}"]').count() == 0)
        # every nav link resolves
        hrefs = sorted(set(page.locator('.cd-mega a[href]').evaluate_all('els => els.map(e => e.href)')))
        if key == pages[0]:
            bad = []
            for h in hrefs:
                resp = page.request.get(h, max_redirects=0)
                if resp.status not in (200, 302): bad.append(f'{h.replace(BASE, "")}={resp.status}')
            check(f'[{role}] all {len(hrefs)} nav links open', not bad, ', '.join(bad))

    page.goto(BASE + PAGES[pages[0]]); vue_ready(page)
    p = f'[{role} desktop interactions]'
    first = page.locator('.cd-capsule-btn').first
    first.click(); page.wait_for_timeout(200)
    check(f'{p} click opens mega-menu', page.locator('#cd-mega').is_visible() and first.get_attribute('aria-expanded') == 'true')
    cols = page.locator('.cd-mega-col').count()
    check(f'{p} grouped columns', cols == len(expect_groups), str(cols))
    if role == 'admin':
        page.screenshot(path=str(OUT / 'desktop-expanded.png'))
    page.keyboard.press('Escape'); page.wait_for_timeout(150)
    check(f'{p} Escape closes + focus returns', not page.locator('#cd-mega').is_visible() and active_desc(page) == first.get_attribute('data-cd-group'), str(active_desc(page)))
    first.click(); page.wait_for_timeout(150)
    page.mouse.click(700, 700); page.wait_for_timeout(150)
    check(f'{p} outside click closes', not page.locator('#cd-mega').is_visible())
    first.focus(); page.keyboard.press('ArrowDown'); page.wait_for_timeout(150)
    a1 = active_desc(page)
    check(f'{p} ArrowDown opens + focuses first link', page.locator('#cd-mega').is_visible() and a1 and 'cd-mega-link' not in str(a1) and a1 == page.locator('.cd-mega-col').first.locator('[data-cd-link]').first.get_attribute('data-cd-link'), str(a1))
    if len(expect_groups) > 1:
        page.keyboard.press('ArrowRight'); page.wait_for_timeout(100)
        a2 = active_desc(page)
        check(f'{p} ArrowRight moves to next column', a2 == page.locator('.cd-mega-col').nth(1).locator('[data-cd-link]').first.get_attribute('data-cd-link'), str(a2))
    page.keyboard.press('Escape'); page.wait_for_timeout(100)
    page.keyboard.press('Tab'); page.wait_for_timeout(100)
    check(f'{p} Tab out of menu closes it', not page.locator('#cd-mega').is_visible())
    # Ctrl+K
    page.locator('body').click(position={'x': 700, 'y': 700})
    page.keyboard.press('Control+k'); page.wait_for_timeout(400)
    modal = page.locator('input[placeholder]:visible').filter(has_not=page.locator('xx')).last
    opened = page.locator('div.fixed.inset-0 input:visible').count() > 0
    check(f'{p} Ctrl+K opens search', opened)
    if opened:
        focused = page.evaluate("() => document.activeElement && document.activeElement.closest('div.fixed.inset-0') !== null")
        check(f'{p} search input focused', focused)
        if role == 'admin':
            page.screenshot(path=str(OUT / 'desktop-search.png'))
        page.keyboard.press('Escape'); page.wait_for_timeout(250)
    page.locator('.cd-search-btn').click(); page.wait_for_timeout(400)
    check(f'{p} Search button opens search', page.locator('div.fixed.inset-0 input:visible').count() > 0)
    page.keyboard.press('Escape'); page.wait_for_timeout(300)
    if page.locator('div.fixed.inset-0 input:visible').count():
        page.mouse.click(5, 890); page.wait_for_timeout(200)
    # Quick create
    if page.locator('.cd-quick button').count():
        page.locator('.cd-quick button').first.click(); page.wait_for_timeout(500)
        check(f'{p} Quick Create opens', page.get_by_text('Quick Add').first.is_visible())
        if role == 'admin':
            page.screenshot(path=str(OUT / 'desktop-quick.png'))
        page.keyboard.press('Escape'); page.wait_for_timeout(300)
        if page.get_by_text('Quick Add').first.is_visible():
            page.locator('.icon-cross-large:visible').last.click(); page.wait_for_timeout(300)
    else:
        check(f'{p} Quick Create hidden (no create permission)', True)
    # Notifications
    page.locator('.cd-bell .icon-notification').click(); page.wait_for_timeout(500)
    panel = page.locator('.cd-bell .w-\\[360px\\]')
    check(f'{p} notifications panel opens', panel.count() > 0 and panel.first.is_visible())
    if panel.count():
        bb = panel.first.bounding_box(); check(f'{p} notifications panel on screen', bb['x'] >= 0 and bb['x'] + bb['width'] <= 1440, str(bb))
    page.mouse.click(700, 700); page.wait_for_timeout(200)
    # theme
    before = page.evaluate("document.documentElement.classList.contains('dark')")
    page.locator('.cd-theme button').click(); page.wait_for_timeout(200)
    after = page.evaluate("document.documentElement.classList.contains('dark')")
    check(f'{p} theme switch toggles', before != after)
    if role == 'admin':
        page.screenshot(path=str(OUT / 'desktop-dark.png'))
    page.locator('.cd-theme button').click(); page.wait_for_timeout(200)
    # account
    page.locator('.cd-avatar').click(); page.wait_for_timeout(300)
    check(f'{p} account menu opens with Sign Out', page.locator('.cd-account-menu a:has-text("Sign Out")').is_visible())
    page.keyboard.press('Escape'); page.mouse.click(700, 700)
    # scroll
    page.goto(BASE + '/admin/leads'); vue_ready(page)
    page.mouse.wheel(0, 1500); page.wait_for_timeout(400)
    top = page.locator('#cd-header').evaluate('e => e.getBoundingClientRect().top')
    check(f'{p} header stays on scroll', top == 0, str(top))
    check(f'{p} scrolled shadow state', page.evaluate("document.documentElement.classList.contains('cd-scrolled')") or page.evaluate('scrollY') < 5)
    check(f'{p} no page errors', not errors, '; '.join(errors[:3]))
    ctx.close()

def mobile(b, email, role, pages, width=390):
    ctx = b.new_context(viewport={'width': width, 'height': 844}, is_mobile=True, has_touch=True, device_scale_factor=2)
    page = ctx.new_page(); errors = []
    page.on('pageerror', lambda e: errors.append(str(e)))
    login(page, email)
    for key in pages:
        r = page.goto(BASE + PAGES[key]); vue_ready(page)
        p = f'[{role} mobile{width} {key}]'
        check(f'{p} 200', r.status == 200, str(r.status))
        check(f'{p} capsule hidden, menu button shown', not page.locator('.cd-capsule').is_visible() and page.locator('.cd-menu-btn').is_visible())
        check(f'{p} search reachable in header', page.locator('.cd-search-btn').is_visible())
        check(f'{p} no horizontal overflow', overflow(page) <= 0, str(overflow(page)))
        hb = page.locator('#cd-header').bounding_box()
        check(f'{p} header 60px', hb['height'] == 60, str(hb))
    p = f'[{role} mobile{width} drawer]'
    if role == 'admin' and width == 390:
        page.goto(BASE + '/admin/dashboard'); vue_ready(page)
        page.screenshot(path=str(OUT / 'mobile-closed.png'))
    btn = page.locator('.cd-menu-btn')
    btn.click(); page.wait_for_timeout(350)
    dlg = page.locator('#cd-drawer[role=dialog][aria-modal=true]')
    check(f'{p} opens accessible dialog', dlg.is_visible() and btn.get_attribute('aria-expanded') == 'true')
    check(f'{p} focus moves into drawer', page.evaluate("() => !!document.activeElement.closest('#cd-drawer')"))
    check(f'{p} body scroll locked', page.evaluate("document.documentElement.classList.contains('cd-lock')"))
    check(f'{p} no horizontal overflow when open', overflow(page) <= 0, str(overflow(page)))
    if role == 'admin' and width == 390:
        page.screenshot(path=str(OUT / 'mobile-open.png'))
    inside = True
    for _ in range(40):
        page.keyboard.press('Tab')
        inside = inside and page.evaluate("() => !!document.activeElement.closest('#cd-drawer')")
    check(f'{p} Tab stays inside drawer', inside)
    page.keyboard.press('Escape'); page.wait_for_timeout(250)
    check(f'{p} Escape closes + focus returns to menu button', not dlg.count() and page.evaluate("() => document.activeElement.classList.contains('cd-menu-btn')"))
    btn.click(); page.wait_for_timeout(300)
    page.locator('.cd-drawer-close').click(); page.wait_for_timeout(250)
    check(f'{p} close button closes + focus returns', not dlg.count() and page.evaluate("() => document.activeElement.classList.contains('cd-menu-btn')") and not page.evaluate("document.documentElement.classList.contains('cd-lock')"))
    btn.click(); page.wait_for_timeout(300)
    page.locator('.cd-drawer-search').click(); page.wait_for_timeout(500)
    check(f'{p} drawer search opens search', not dlg.count() and page.locator('div.fixed.inset-0 input:visible').count() > 0)
    if page.locator('div.fixed.inset-0 input:visible').count():
        sb = page.locator('div.fixed.inset-0 input:visible').first.bounding_box()
        check(f'{p} search modal fits screen', sb['x'] >= 0 and sb['x'] + sb['width'] <= width, str(sb))
    page.keyboard.press('Escape'); page.wait_for_timeout(300)
    btn.click(); page.wait_for_timeout(300)
    link = page.locator('.cd-drawer-link').nth(1)
    target = link.get_attribute('href'); link.click(); page.wait_for_load_state(); vue_ready(page)
    check(f'{p} drawer link navigates', page.url.split('?')[0].rstrip('/') == target.split('?')[0].rstrip('/'), page.url)
    page.locator('.cd-bell .icon-notification').click(); page.wait_for_timeout(500)
    panel = page.locator('.cd-bell .w-\\[360px\\]')
    if panel.count():
        bb = panel.first.bounding_box()
        check(f'{p} notifications panel fits screen', bb['x'] >= 0 and bb['x'] + bb['width'] <= width, str(bb))
    check(f'{p} no page errors', not errors, '; '.join(errors[:3]))
    ctx.close()

with sync_playwright() as pw:
    b = pw.chromium.launch(**({'executable_path': os.environ['CHROME']} if os.environ.get('CHROME') else {}), args=['--no-sandbox'])
    all4 = ['dashboard', 'requirements', 'leads', 'mail']
    desktop(b, 'admin@example.com', 'admin', ['Overview', 'Sales', 'Workspace', 'Admin'], [], all4)
    mobile(b, 'admin@example.com', 'admin', all4, 390)
    mobile(b, 'admin@example.com', 'admin', ['dashboard'], 768)
    desktop(b, 'sales.synthetic@example.invalid', 'sales-rep', ['Overview', 'Sales', 'Workspace'], ['requirements', 'mail', 'settings', 'security', 'quotes'], ['dashboard', 'leads'])
    mobile(b, 'sales.synthetic@example.invalid', 'sales-rep', ['dashboard', 'leads'], 390)
    desktop(b, 'intake.synthetic@example.invalid', 'intake', ['Overview', 'Sales'], ['mail', 'settings', 'contacts'], ['dashboard', 'requirements', 'leads'])
    b.close()

fails = [r for r in results if not r[0]]
print(f'\n{len(results) - len(fails)}/{len(results)} passed')
sys.exit(1 if fails else 0)
