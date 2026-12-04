#!/usr/bin/env python3
"""Acceptance tests for CRM > Requirements (list, detail, workflow, files, ACL, record scope, lead panel).

Run AFTER tests/requirements_api_test.py against the same local Krayin (synthetic data only):
  BASE=http://127.0.0.1:8088 ADMIN_PW=... MYSQL="mysql -ukrayin -p... krayin" python3 tests/requirements_admin_test.py
Creates two synthetic restricted users (roles 'QA requirements viewer' / 'QA no requirements') with a local-only password.
"""
import os, re, subprocess, sys, requests

import utils.transport
import utils.session
BASE = os.environ.get("BASE", "http://127.0.0.1:8088").rstrip("/")
MYSQL = os.environ.get("MYSQL", "mysql -ukrayin -pkrayinpw krayin")
ADMIN = (os.environ.get("ADMIN_EMAIL", "admin@example.com"), os.environ["ADMIN_PW"])
QA_PW = "Qa-Local-Only-123"
passed = failed = 0


def t(name, cond, extra=""):
    global passed, failed
    passed, failed = (passed + 1, failed) if cond else (passed, failed + 1)
    print("PASS" if cond else "FAIL", name, "" if cond else extra)


def sql(q):
    return subprocess.run(MYSQL.split() + ["-N", "-B", "-e", q], capture_output=True, text=True).stdout.strip()


def php_hash(pw):
    return subprocess.run(["php", "-r", f"echo password_hash('{pw}', PASSWORD_BCRYPT);"], capture_output=True, text=True).stdout


def login(email, pw):
    s = requests.Session()
    tok = re.search(r'name="_token" value="([^"]+)"', s.get(BASE + "/admin/login").text).group(1)
    s.post(BASE + "/admin/login", data={"_token": tok, "email": email, "password": pw})
    return s


def token(s, path):
    return re.search(r'name="_token" value="([^"]+)"', s.get(BASE + path).text).group(1)


def ensure_user(email, role_name, perms, view):
    perm_json = "[" + ",".join(f'"{p}"' for p in perms) + "]"
    sql(f"insert into roles (name, description, permission_type, permissions, created_at, updated_at) select '{role_name}', 'QA synthetic', 'custom', '{perm_json}', now(), now() from dual where not exists (select 1 from roles where name='{role_name}')")
    role = sql(f"select id from roles where name='{role_name}'")
    sql(f"update roles set permissions='{perm_json}' where id={role}")
    h = php_hash(QA_PW).replace("$", "\\$")
    subprocess.run(MYSQL.split() + ["-e", f"insert into users (name,email,password,status,view_permission,role_id,created_at,updated_at) values ('QA {role_name}','{email}','{php_hash(QA_PW)}',1,'{view}',{role},now(),now()) on duplicate key update role_id={role}, view_permission='{view}', status=1, password=values(password)"], check=True)
    return int(sql(f"select id from users where email='{email}'"))


def main():
    rid = sql("select id from cored_requirements where attachment_count=4 order by id desc limit 1")
    other = sql(f"select id from cored_requirements where id<>{rid} order by id desc limit 1")
    lead = sql(f"select lead_id from cored_requirements where id={rid}")
    t("fixtures present (run api test first)", rid and other and lead)
    view = f"/admin/cored/requirements/{rid}"

    a = login(*ADMIN)
    r = a.get(BASE + "/admin/cored/requirements")
    t("list renders", r.status_code == 200 and "cd-table" in r.text and "Requirements" in r.text)
    t("menu shows Requirements", 'href="' + BASE + '/admin/cored/requirements"' in r.text)
    ref = sql(f"select public_ref from cored_requirements where id={rid}")
    r = a.get(BASE + "/admin/cored/requirements", params={"q": ref})
    t("search by receipt", ref in r.text and r.text.count('class="cd-ref"') == 1)
    email = sql(f"select contact_email from cored_requirements where id={rid}")
    r = a.get(BASE + "/admin/cored/requirements", params={"q": email})
    t("search by email finds both projects", r.text.count('class="cd-ref"') == 2)
    r = a.get(BASE + "/admin/cored/requirements", params={"service": "cybersecurity"})
    t("service filter", 'class="cd-ref"' in r.text and "Cybersecurity" in r.text)
    r = a.get(BASE + "/admin/cored/requirements", params={"q": "zz-no-match-zz"})
    t("filtered empty state", "No briefs match these filters" in r.text)
    r = a.get(BASE + "/admin/cored/requirements", params={"files": "1"})
    t("files filter", r.text.count('class="cd-ref"') == int(sql("select count(*) from cored_requirements where attachment_count>0")))
    r = a.get(BASE + "/admin/cored/requirements", params={"status": "bogus' or 1=1", "from": "2026-13-99", "owner": "x"})
    t("bad filter values ignored, no error", r.status_code == 200)

    r = a.get(BASE + view)
    t("detail renders grouped answers", r.status_code == 200 and all(k in r.text for k in ["Client submission", "Website Development", "Agentic CRM", "Contact, budget and timing"]))
    t("detail never shows dropped answers", "old.example.test" not in r.text)
    tok = token(a, view)
    atts = list(dict.fromkeys(re.findall(r"/files/([0-9a-z]{26})/review", r.text)))
    pending = sql(f"select public_id from cored_requirement_attachments where requirement_id={rid} and state='pending_review' order by id limit 1")
    if pending:
        d = a.get(f"{BASE}{view}/files/{pending}", allow_redirects=False)
        t("pending original not downloadable", d.status_code == 302 and d.headers["Location"].endswith(view))
        a.post(f"{BASE}{view}/files/{pending}/review", data={"_token": tok, "decision": "release"})
        t("release -> available", sql(f"select state from cored_requirement_attachments where public_id='{pending}'") == "available")
        d = a.get(f"{BASE}{view}/files/{pending}")
        t("download headers", d.status_code == 200 and d.headers.get("Content-Type") == "application/octet-stream"
          and d.headers.get("X-Content-Type-Options") == "nosniff" and "no-store" in d.headers.get("Cache-Control", "")
          and "sandbox" in d.headers.get("Content-Security-Policy", ""))
    rej = sql(f"select public_id from cored_requirement_attachments where requirement_id={rid} and state='pending_review' order by id desc limit 1")
    if rej:
        a.post(f"{BASE}{view}/files/{rej}/review", data={"_token": tok, "decision": "reject"})
        t("reject -> rejected + file keys cleared", sql(f"select concat(state,'|',ifnull(storage_key,'-')) from cored_requirement_attachments where public_id='{rej}'") == "rejected|-")
    before = sql(f"select count(*) from cored_requirement_events where requirement_id={rid} and type='download'")
    a.post(f"{BASE}{view}/status", data={"_token": tok, "status": "waiting"})
    t("status change + audit", sql(f"select status from cored_requirements where id={rid}") == "waiting"
      and sql(f"select count(*) from cored_requirement_events where requirement_id={rid} and type='status'") != "0")
    t("post-redirect does not re-trigger download", sql(f"select count(*) from cored_requirement_events where requirement_id={rid} and type='download'") == before)
    r = a.post(f"{BASE}{view}/status", data={"_token": tok, "status": "bogus"}, allow_redirects=False)
    t("invalid status rejected, redirect to brief", r.status_code == 302 and r.headers["Location"].endswith(view) and sql(f"select status from cored_requirements where id={rid}") == "waiting")
    a.post(f"{BASE}{view}/notes", data={"_token": tok, "note": "Synthetic note: <script>alert(1)</script> call Tuesday."})
    r = a.get(BASE + view)
    t("note stored and escaped", "Synthetic note: &lt;script&gt;" in r.text and "<script>alert(1)</script>" not in r.text)

    # restricted users
    viewer = ensure_user("qa.viewer@example.test", "QA requirements viewer", ["requirements", "requirements.view", "leads", "leads.view"], "individual")
    ensure_user("qa.none@example.test", "QA no requirements", ["leads", "leads.view"], "global")
    sql(f"update cored_requirements set user_id=1 where user_id={viewer}")          # reset earlier runs
    sql(f"update cored_requirements set user_id={viewer} where id={rid}")
    sql(f"update cored_requirements set user_id=1 where id={other}")
    v = login("qa.viewer@example.test", QA_PW)
    r = v.get(BASE + "/admin/cored/requirements")
    t("viewer: list shows only own records", r.status_code == 200 and ref in r.text and r.text.count('class="cd-ref"') == 1)
    t("viewer: other record 404", v.get(f"{BASE}/admin/cored/requirements/{other}").status_code == 404)
    r = v.get(BASE + view)
    t("viewer: own record readable, no edit controls", r.status_code == 200 and 'name="note"' not in r.text and "/status" not in r.text)
    vt = token(v, view)
    r = v.post(f"{BASE}{view}/status", data={"_token": vt, "status": "closed"}, allow_redirects=False)
    t("viewer: status change refused", r.status_code in (302, 401, 403) and sql(f"select status from cored_requirements where id={rid}") == "waiting")
    avail = sql(f"select public_id from cored_requirement_attachments where requirement_id={rid} and state='available' limit 1")
    r = v.get(f"{BASE}{view}/files/{avail}", allow_redirects=False)
    t("viewer: download refused without requirements.files", r.status_code != 200 or "octet-stream" not in r.headers.get("Content-Type", ""))
    n = login("qa.none@example.test", QA_PW)
    r = n.get(BASE + "/admin/cored/requirements", allow_redirects=False)
    t("no-permission user: list refused", r.status_code != 200 or "cd-table" not in r.text)
    r = n.get(BASE + "/admin/dashboard")
    t("no-permission user: menu hidden", "/admin/cored/requirements" not in r.text)
    r = n.get(f"{BASE}/admin/leads/view/{lead}")
    t("no-permission user: lead page without requirements panel", "cd-lead-panel" not in r.text)
    r = a.get(f"{BASE}/admin/leads/view/{lead}")
    t("admin: lead page links to brief", "cd-lead-panel" in r.text and ref in r.text)

    print(f"\n{passed} passed, {failed} failed")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
