"""Screenshot every CRM admin screen at desktop / tablet / mobile widths.

usage: SHELL_PW_FILE=... python3 tests/ui/shoot.py BASE OUTDIR IDS_JSON [--email admin@example.com] [--widths 1440,768,390] [--only key1,key2]
Signs in once per width with a LOCAL test account. Records HTTP status, horizontal overflow and page errors per screen
into OUTDIR/report.json. Never point it at production.
"""
import argparse, json, os, pathlib, sys
from playwright.sync_api import sync_playwright

sys.path.insert(0, str(pathlib.Path(__file__).parent))
from screens import SCREENS, url  # noqa: E402

ap = argparse.ArgumentParser()
ap.add_argument('base'); ap.add_argument('out'); ap.add_argument('ids')
ap.add_argument('--email', default='admin@example.com')
ap.add_argument('--widths', default='1440,768,390')
ap.add_argument('--only', default='')
ap.add_argument('--full', action='store_true', help='full-page screenshots')
a = ap.parse_args()
ids = json.loads(pathlib.Path(a.ids).read_text())
pw = pathlib.Path(os.environ['SHELL_PW_FILE']).read_text().strip()
out = pathlib.Path(a.out); out.mkdir(parents=True, exist_ok=True)
only = set(filter(None, a.only.split(',')))
heights = {1440: 900, 1024: 768, 768: 1024, 390: 844}
report = json.loads((out / 'report.json').read_text()) if (out / 'report.json').exists() else {}

with sync_playwright() as p:
    b = p.chromium.launch(**({'executable_path': os.environ['CHROME']} if os.environ.get('CHROME') else {}), args=['--no-sandbox'])
    for w in [int(x) for x in a.widths.split(',')]:
        mobile = w < 768
        ctx = b.new_context(viewport={'width': w, 'height': heights.get(w, 900)}, is_mobile=mobile, has_touch=w < 1024, device_scale_factor=1)
        page = ctx.new_page()
        errors = []
        page.on('pageerror', lambda e: errors.append(str(e).split('\n')[0]))
        page.goto(a.base + '/admin/login')
        page.fill('input[name=email]', a.email); page.fill('input[name=password]', pw)
        page.locator('button[type=submit], button:has-text("Sign In")').first.click()
        page.wait_for_url('**/admin/dashboard**', timeout=30000)
        for group, key, label, path in SCREENS:
            if only and key not in only:
                continue
            errors.clear()
            try:
                r = page.goto(a.base + url(path, ids), wait_until='networkidle', timeout=30000)
                status = r.status if r else 0
            except Exception as e:  # noqa: BLE001
                status = f'error: {e}'.split('\n')[0]
            page.wait_for_timeout(600)
            ov = page.evaluate('() => document.documentElement.scrollWidth - window.innerWidth')
            f = out / f'{key}@{w}.png'
            page.screenshot(path=str(f), full_page=a.full)
            report.setdefault(key, {})[str(w)] = {'status': status, 'overflow': ov, 'errors': [e for e in errors if 'tinymce' not in e][:3]}
            print(f'{w} {key} {status} overflow={ov} errors={len(errors)}', flush=True)
        ctx.close()
    b.close()

(out / 'report.json').write_text(json.dumps(report, indent=1))
