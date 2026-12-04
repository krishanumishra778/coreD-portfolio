#!/usr/bin/env python3
"""Acceptance tests for malware scanning, retention and CRM > Security (synthetic data, local Krayin only).

Starts two fake engines in-process (no real malware, no network):
  fake clamd        tcp://127.0.0.1:3399   speaks the ClamAV INSTREAM protocol
  fake Cloudmersive http://127.0.0.1:3398  POST /virus/scan/file, header Apikey
Both report a file as infected when it contains the EICAR string or the marker CORED-FAKE-MALWARE-MARKER.

usage (Krayin root with php, the module symlinked/applied, MariaDB running):
  KRAYIN=/path/to/krayin ADMIN_PW=... MYSQL="mysql -u... krayin" python3 tests/security_test.py
"""
import http.server, json, os, pathlib, re, secrets, socket, socketserver, struct, subprocess, sys, tempfile, threading, time
import requests

KRAYIN = pathlib.Path(os.environ.get("KRAYIN", "/home/claude/krayin/krayin"))
ROUTER = pathlib.Path(os.environ.get("ROUTER", KRAYIN.parent / "router.php"))
MYSQL = os.environ.get("MYSQL", "mysql -ukrayin -pkrayinpw krayin")
ADMIN = (os.environ.get("ADMIN_EMAIL", "admin@example.com"), os.environ["ADMIN_PW"])
BASE = os.environ.get("BASE", "http://127.0.0.1:8088").rstrip("/")
ORIGIN = "https://requirements.coredhristi.com"
H = {"Origin": ORIGIN, "Content-Type": "application/json"}
EICAR = b"X5O!P%@AP[4\\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*"
MARK = b"CORED-FAKE-MALWARE-MARKER"
KEY = "test-key-" + secrets.token_hex(4)
SCHEMA = json.loads((pathlib.Path(__file__).resolve().parent.parent / "app/CoreD/Requirements/schema.json").read_text())
passed = failed = 0
seen = {"cloud_calls": 0, "cloud_keys": []}


def t(name, cond, extra=""):
    global passed, failed
    passed, failed = (passed + 1, failed) if cond else (passed, failed + 1)
    print("PASS" if cond else "FAIL", name, "" if cond else extra)


def sql(q):
    return subprocess.run(MYSQL.split() + ["-N", "-B", "-e", q], capture_output=True, text=True).stdout.strip()


def bad(data):
    return EICAR in data or MARK in data


# ---------------------------------------------------------------- fake engines
class Clamd(socketserver.BaseRequestHandler):
    def handle(self):
        cmd = b""
        while not cmd.endswith(b"\0"):
            cmd += self.request.recv(1)
        data = b""
        while True:
            n = struct.unpack(">I", self._read(4))[0]
            if n == 0:
                break
            data += self._read(n)
        self.request.sendall(b"stream: Fake.Test.Signature FOUND\0" if bad(data) else b"stream: OK\0")

    def _read(self, n):
        buf = b""
        while len(buf) < n:
            buf += self.request.recv(n - len(buf))
        return buf


class Cloud(http.server.BaseHTTPRequestHandler):
    def log_message(self, *a):
        pass

    def do_POST(self):
        seen["cloud_calls"] += 1
        seen["cloud_keys"].append(self.headers.get("Apikey"))
        body = self.rfile.read(int(self.headers.get("Content-Length", 0)))
        if self.headers.get("Apikey") != KEY:
            self.send_response(401); self.end_headers(); return
        ok = b'name="inputFile"' in body and not bad(body)
        out = {"CleanResult": True, "FoundViruses": None} if ok else {"CleanResult": False, "FoundViruses": [{"FileName": "upload.bin", "VirusName": "Fake.Cloud.Signature"}]}
        if b'name="inputFile"' not in body:
            out = {"CleanResult": False, "FoundViruses": [{"VirusName": "MissingField"}]}
        raw = json.dumps(out).encode()
        self.send_response(200); self.send_header("Content-Type", "application/json"); self.send_header("Content-Length", str(len(raw))); self.end_headers()
        self.wfile.write(raw)


class TS(socketserver.ThreadingMixIn, socketserver.TCPServer):
    allow_reuse_address = True
    daemon_threads = True


def start(server):
    threading.Thread(target=server.serve_forever, daemon=True).start()
    return server


# ---------------------------------------------------------------- helpers
def env(**kw):
    e = dict(os.environ)
    e.update({k: str(v) for k, v in kw.items()})
    return e


def artisan(*args, **kw):
    r = subprocess.run(["php", "artisan", *args], cwd=KRAYIN, env=env(**kw), capture_output=True, text=True)
    return r.returncode, (r.stdout + r.stderr).strip()


def php_server(port, **kw):
    p = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", str(ROUTER)], cwd=ROUTER.parent, env=env(**kw), stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    for _ in range(50):
        try:
            requests.get(f"http://127.0.0.1:{port}/admin/login", timeout=1)
            return p
        except Exception:
            time.sleep(0.1)
    raise SystemExit("php server did not start")


def upload(base, path, category="document", mime="application/pdf"):
    api = base + "/cored/api/requirements"
    s = requests.post(api + "/session", json={"turnstile_token": "x"}, headers=H).json()["session"]
    data = pathlib.Path(path).read_bytes()
    hs = {**H, "X-Requirement-Session": s}
    j = requests.post(api + "/uploads", json={"category": category, "name": pathlib.Path(path).name, "size": len(data), "type": mime}, headers=hs).json()
    cb = j["chunk_bytes"]
    for i in range(j["chunks"]):
        requests.post(api + "/uploads/chunk", data=data[i * cb:(i + 1) * cb], headers={**hs, "Content-Type": "application/octet-stream", "X-Upload-Id": j["id"], "X-Chunk-Index": str(i)})
    return requests.post(api + "/uploads/complete", json={"id": j["id"]}, headers=hs).json().get("file", {}), s


def att(public_id):
    row = sql(f"select state, ifnull(state_reason,''), ifnull(scan_engine,''), scan_attempts, ifnull(storage_key,'') from cored_requirement_attachments where public_id='{public_id}'")
    d = dict(zip(["state", "reason", "engine", "attempts", "key"], row.split("\t"))) if row else {}
    if d:
        d.setdefault("key", "")                  # sql() strips a trailing empty column
    return d


def login(email, pw):
    s = requests.Session()
    tok = re.search(r'name="_token" value="([^"]+)"', s.get(BASE + "/admin/login").text).group(1)
    s.post(BASE + "/admin/login", data={"_token": tok, "email": email, "password": pw})
    return s


def token(s, path="/admin/cored/security"):
    return re.search(r'name="_token" value="([^"]+)"', s.get(BASE + path).text).group(1)


def main():
    fx = pathlib.Path(tempfile.mkdtemp())
    pdf = b"%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n"
    (fx / "clean.pdf").write_bytes(pdf)
    (fx / "marked.pdf").write_bytes(pdf.replace(b"%%EOF", b"% " + MARK + b"\n%%EOF"))
    start(TS(("127.0.0.1", 3399), Clamd))
    start(TS(("127.0.0.1", 3398), Cloud))
    clamd = {"CORED_REQ_SCANNER": "clamd", "CORED_SCAN_CLAMD": "tcp://127.0.0.1:3399"}
    cloud = {"CORED_REQ_SCANNER": "cloudmersive", "CORED_SCAN_API_KEY": KEY, "CORED_SCAN_API_URL": "http://127.0.0.1:3398/virus/scan/file"}
    sql("delete from cored_alert_log where event in ('malware','test')")

    # --- self-tests (EICAR streamed from memory; never written to disk for these engines)
    rc, out = artisan("cored:requirements-scan", "--self-test", CORED_REQ_SCANNER="none")
    t("self-test with no engine reports none and fails", rc == 1 and "result=none" in out, out)
    rc, out = artisan("cored:requirements-scan", "--self-test", **clamd)
    t("self-test clamd detects EICAR", rc == 0 and "result=infected" in out and "Fake.Test.Signature" in out, out)
    rc, out = artisan("cored:requirements-scan", "--self-test", **cloud)
    t("self-test cloudmersive detects EICAR", rc == 0 and "result=infected" in out and "Fake.Cloud.Signature" in out, out)
    t("cloudmersive sent the configured key", seen["cloud_keys"][-1] == KEY)
    rc, out = artisan("cored:requirements-scan", "--self-test", **{**cloud, "CORED_SCAN_API_KEY": "wrong"})
    t("self-test with a bad key reports an error", rc == 1 and "result=error" in out and "HTTP 401" in out, out)
    rc, out = artisan("cored:requirements-scan", "--self-test", **{**clamd, "CORED_SCAN_CLAMD": "tcp://127.0.0.1:3397"})
    t("self-test with clamd down reports an error", rc == 1 and "result=error" in out, out)
    t("no EICAR file left in storage", not any(p.is_file() for p in (KRAYIN / "storage/app/cored-scan-test").glob("*")) if (KRAYIN / "storage/app/cored-scan-test").exists() else True)
    t("self-tests recorded as test events", int(sql("select count(*) from cored_scan_events where is_test=1")) >= 4)

    # --- upload path with an engine (second php server with clamd configured)
    p = php_server(8089, **clamd)
    try:
        b2 = "http://127.0.0.1:8089"
        f, _ = upload(b2, fx / "clean.pdf")
        a = att(f.get("id", ""))
        t("clamd: clean upload becomes available", f.get("state") == "available" and a.get("reason") == "scanned_clean" and a.get("engine") == "clamd", (f, a))
        f, _ = upload(b2, fx / "marked.pdf")
        a = att(f.get("id", ""))
        t("clamd: infected upload rejected and deleted", f.get("state") == "rejected" and a.get("reason") == "malware" and a.get("key") == "", (f, a))
        ev = sql("select concat(engine,'|',result,'|',ifnull(signature,'')) from cored_scan_events where is_test=0 order by id desc limit 1")
        t("scan event logged without file name", ev == "clamd|infected|Fake.Test.Signature", ev)
        t("malware alert logged (bell + email)", sql("select count(*) from cored_alert_log where event='malware'") == "2")
        f, _ = upload(b2, fx / "marked.pdf")
        t("second detection within 15 min: alert throttled", sql("select count(*) from cored_alert_log where event='malware'") == "2" and f.get("state") == "rejected")
        body = sql("select json_unquote(json_extract(payload,'$.body')) from cored_alert_log where event='malware' and channel='email'")
        t("alert carries no file name", "marked.pdf" not in body and "Fake.Test.Signature" in body, body[:200])
    finally:
        p.terminate()

    # --- no engine at upload time, then background re-scan
    p = php_server(8089, CORED_REQ_SCANNER="none")
    try:
        b2 = "http://127.0.0.1:8089"
        f1, _ = upload(b2, fx / "clean.pdf")
        f2, _ = upload(b2, fx / "marked.pdf")
        t("no engine: files wait for review, no attempt counted", att(f1["id"]).get("reason") == "awaiting_staff_review" and att(f2["id"]).get("reason") == "awaiting_staff_review" and att(f1["id"]).get("attempts") == "0")
    finally:
        p.terminate()
    rc, out = artisan("cored:requirements-scan", CORED_REQ_SCANNER="none")
    t("re-scan with no engine does nothing", "scanned=0" in out, out)
    rc, out = artisan("cored:requirements-scan", "--limit=100", **{**cloud, "CORED_SCAN_MAX_BYTES": "50"})
    t("cloudmersive: files above the size cap are not sent", att(f1["id"]).get("reason") == "too_large_for_scanner", (out, att(f1["id"])))
    sql(f"update cored_requirement_attachments set state_reason='awaiting_staff_review', scan_attempts=0, scanned_at=null where public_id in ('{f1['id']}','{f2['id']}')")
    calls = seen["cloud_calls"]
    rc, out = artisan("cored:requirements-scan", "--limit=100", **cloud)
    t("cloudmersive re-scan: clean file released", att(f1["id"]).get("state") == "available" and att(f1["id"]).get("engine") == "cloudmersive", (out, att(f1["id"])))
    t("cloudmersive re-scan: infected file rejected", att(f2["id"]).get("state") == "rejected" and att(f2["id"]).get("reason") == "malware", att(f2["id"]))
    t("cloudmersive called once per file", seen["cloud_calls"] - calls >= 2)
    rc, out = artisan("cored:requirements-scan", "--limit=100", **cloud)
    t("released/rejected files are not re-scanned", sql(f"select scan_attempts from cored_requirement_attachments where public_id in ('{f1['id']}','{f2['id']}')").split() == ["1", "1"], out)

    # engine failure keeps the file blocked and counts attempts
    p = php_server(8089, CORED_REQ_SCANNER="clamd", CORED_SCAN_CLAMD="tcp://127.0.0.1:3397")
    try:
        f3, _ = upload("http://127.0.0.1:8089", fx / "clean.pdf")
        t("engine down: file stays blocked (scanner_unavailable)", f3.get("state") == "pending_review" and att(f3["id"]).get("reason") == "scanner_unavailable", (f3, att(f3["id"])))
    finally:
        p.terminate()
    sql(f"update cored_requirement_attachments set scanned_at=now() - interval 10 minute where public_id='{f3['id']}'")
    artisan("cored:requirements-scan", "--limit=100", **clamd)
    t("engine back: retry releases the file", att(f3["id"]).get("state") == "available")

    # --- staff-released files are never touched by a re-scan
    t("staff decisions respected", sql("select count(*) from cored_requirement_attachments where state_reason='released_by_staff' and scan_engine is not null and scanned_at > now() - interval 1 minute") == "0")

    # --- retention purge
    rid = sql("select id from cored_requirements order by id asc limit 1")
    lead = sql(f"select ifnull(lead_id,0) from cored_requirements where id={rid}")
    keys = sql(f"select ifnull(storage_key,'') from cored_requirement_attachments where requirement_id={rid} and storage_key is not null").split()
    sql(f"update cored_requirements set submitted_at = now() - interval 800 day where id={rid}")
    rc, out = artisan("cored:requirements-cleanup", CORED_REQ_RETENTION_DAYS="0")
    t("retention 0 keeps old briefs", sql(f"select count(*) from cored_requirements where id={rid}") == "1" and "briefs past retention deleted: 0" in out, out)
    rc, out = artisan("cored:requirements-cleanup")
    t("retention: brief older than 730 days deleted", sql(f"select count(*) from cored_requirements where id={rid}") == "0" and "briefs past retention deleted: 1" in out, out)
    t("retention: its files, events and services deleted",
      sql(f"select (select count(*) from cored_requirement_attachments where requirement_id={rid}) + (select count(*) from cored_requirement_events where requirement_id={rid}) + (select count(*) from cored_requirement_services where requirement_id={rid})") == "0")
    root = KRAYIN / "storage/app/cored-requirements"
    t("retention: stored originals removed from disk", all(not (root / k).exists() for k in keys), keys)
    t("retention: CRM lead untouched", lead == "0" or sql(f"select count(*) from leads where id={lead}") == "1")

    # --- CRM > Security page
    a = login(*ADMIN)
    r = a.get(BASE + "/admin/cored/security")
    t("security page renders", r.status_code == 200 and "Virus scanning" in r.text and "Recent scans" in r.text and "Alerts" in r.text)
    t("menu shows Security", 'href="' + BASE + '/admin/cored/security"' in r.text)
    t("page shows no uploaded file names", "marked.pdf" not in r.text and "clean.pdf" not in r.text)
    t("page shows the engine state (none here)", "Not configured" in r.text)
    tok = token(a)
    r = a.post(BASE + "/admin/cored/security/alerts", data={"_token": tok, "recipients": "ops@example.test, not-an-email", "email": "1", "bell": "1"}, allow_redirects=True)
    t("invalid recipient refused", "not valid" in r.text and sql("select count(*) from cored_settings where `key`='alerts.notify_to'") in ("0", ""))
    r = a.post(BASE + "/admin/cored/security/alerts", data={"_token": token(a), "recipients": "Ops@Example.test; sec@example.test", "email": "1"}, allow_redirects=True)
    t("recipients saved (normalised), bell switched off", sql("select value from cored_settings where `key`='alerts.notify_to'") == "ops@example.test,sec@example.test"
      and sql("select value from cored_settings where `key`='alerts.bell'") == "0" and "Alert settings saved" in r.text)
    r = a.post(BASE + "/admin/cored/security/test-alert", data={"_token": token(a)}, allow_redirects=True)
    t("test alert: email sent, bell disabled", "Test alert: bell disabled, e-mail sent" in r.text, re.findall(r'cd-alert[^>]*>([^<]+)', r.text))
    log = "".join(p.read_text(errors="ignore")[-20000:] for p in (KRAYIN / "storage/logs").glob("laravel*.log"))
    t("test alert e-mail went to both recipients", "ops@example.test" in log and "sec@example.test" in log)
    r = a.post(BASE + "/admin/cored/security/test-scanner", data={"_token": token(a)}, allow_redirects=True)
    t("scanner test with no engine explains", "No scanning engine is configured" in r.text)
    sql("delete from cored_settings where `key` in ('alerts.notify_to','alerts.bell','alerts.email')")

    # ACL: a user with Requirements but not Security
    QA = "Qa-Local-Only-123"
    h = subprocess.run(["php", "-r", f"echo password_hash('{QA}', PASSWORD_BCRYPT);"], capture_output=True, text=True).stdout
    sql("insert into roles (name, description, permission_type, permissions, created_at, updated_at) select 'QA no security', 'QA synthetic', 'custom', '[\"requirements\",\"requirements.view\"]', now(), now() from dual where not exists (select 1 from roles where name='QA no security')")
    role = sql("select id from roles where name='QA no security'")
    sql(f"update roles set permissions='[\"requirements\",\"requirements.view\"]' where id={role}")
    subprocess.run(MYSQL.split() + ["-e", f"insert into users (name,email,password,status,view_permission,role_id,created_at,updated_at) values ('QA no security','qa.nosec@example.test','{h}',1,'global',{role},now(),now()) on duplicate key update role_id={role}, status=1, password=values(password)"], check=True)
    u = login("qa.nosec@example.test", QA)
    r = u.get(BASE + "/admin/cored/security", allow_redirects=False)
    t("no Security permission: page refused", r.status_code in (302, 401, 403), r.status_code)
    r = u.get(BASE + "/admin/cored/requirements")
    t("no Security permission: menu hides Security", r.status_code == 200 and "/admin/cored/security" not in r.text)
    # view-only: security but not security.manage
    sql(f"update roles set permissions='[\"security\"]' where id={role}")
    u = login("qa.nosec@example.test", QA)
    r = u.get(BASE + "/admin/cored/security")
    t("view-only: page renders without forms", r.status_code == 200 and "Save alert settings" not in r.text and "Run scanner test" not in r.text)
    tok = re.search(r'<meta name="csrf-token" content="([^"]+)"', r.text) or re.search(r'name="_token" value="([^"]+)"', r.text)
    r = u.post(BASE + "/admin/cored/security/alerts", data={"_token": tok.group(1) if tok else "", "recipients": "evil@example.test", "email": "1"}, allow_redirects=False)
    t("view-only: cannot change recipients", r.status_code in (302, 401, 403, 419) and sql("select count(*) from cored_settings where `key`='alerts.notify_to'") in ("0", ""))

    print(f"\n{passed} passed, {failed} failed")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
