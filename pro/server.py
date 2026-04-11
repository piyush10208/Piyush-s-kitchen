import json
import os
import secrets
import sqlite3
import time
import uuid
from datetime import datetime, timezone
from http import HTTPStatus
from http.cookies import SimpleCookie
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import parse_qs, urlparse


ROOT = os.path.abspath(os.path.dirname(__file__))
CONFIG_PATH = os.path.join(ROOT, "site.json")


def load_config():
    with open(CONFIG_PATH, "r", encoding="utf-8") as f:
        return json.load(f)


def db_path(cfg):
    p = cfg.get("db", {}).get("path", "data/site.sqlite")
    return os.path.join(ROOT, p)


def ensure_db(cfg):
    path = db_path(cfg)
    os.makedirs(os.path.dirname(path), exist_ok=True)
    con = sqlite3.connect(path)
    con.execute("PRAGMA journal_mode=WAL;")
    con.execute(
        """
        CREATE TABLE IF NOT EXISTS submissions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            kind TEXT NOT NULL,
            request_id TEXT,
            name TEXT,
            email TEXT,
            phone TEXT,
            subject TEXT,
            message TEXT,
            guests INTEGER,
            date TEXT,
            time TEXT,
            consent_marketing INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL
        );
        """
    )
    # lightweight migration for existing DBs
    cols = {r[1] for r in con.execute("PRAGMA table_info(submissions)").fetchall()}
    if "request_id" not in cols:
        con.execute("ALTER TABLE submissions ADD COLUMN request_id TEXT;")
    if "request_id" in cols or True:
        con.execute("CREATE UNIQUE INDEX IF NOT EXISTS idx_submissions_request_id ON submissions(request_id);")
    con.commit()
    return con


def now_iso():
    return datetime.now(timezone.utc).isoformat()


def read_body(handler):
    length = int(handler.headers.get("Content-Length", "0") or "0")
    return handler.rfile.read(length) if length > 0 else b""


def parse_form(handler):
    ctype = handler.headers.get("Content-Type", "")
    body = read_body(handler)
    # We only support URL-encoded forms (FormData falls back to multipart, but browsers send multipart).
    # However, fetch(FormData) sends multipart/form-data; we handle it minimally by parsing boundaries.
    if ctype.startswith("application/x-www-form-urlencoded"):
        qs = body.decode("utf-8", errors="replace")
        return {k: v[0] for k, v in parse_qs(qs).items()}

    if ctype.startswith("multipart/form-data"):
        # Minimal multipart parser (good enough for simple text fields).
        boundary = None
        for part in ctype.split(";"):
            part = part.strip()
            if part.startswith("boundary="):
                boundary = part.split("=", 1)[1]
                break
        if not boundary:
            return {}
        boundary_bytes = ("--" + boundary).encode("utf-8")
        out = {}
        chunks = body.split(boundary_bytes)
        for ch in chunks:
            ch = ch.strip()
            if not ch or ch == b"--":
                continue
            if ch.startswith(b"--"):
                continue
            # headers \r\n\r\n content
            try:
                header_blob, content = ch.split(b"\r\n\r\n", 1)
            except ValueError:
                continue
            content = content.rstrip(b"\r\n")
            header_text = header_blob.decode("utf-8", errors="replace")
            name = None
            for line in header_text.split("\r\n"):
                if line.lower().startswith("content-disposition:"):
                    # ... name="field"
                    if 'name="' in line:
                        name = line.split('name="', 1)[1].split('"', 1)[0]
            if name:
                out[name] = content.decode("utf-8", errors="replace")
        return out

    return {}


def json_out(handler, status, payload, set_cookie=None):
    data = json.dumps(payload, ensure_ascii=False).encode("utf-8")
    handler.send_response(status)
    handler.send_header("Content-Type", "application/json; charset=utf-8")
    handler.send_header("Content-Length", str(len(data)))
    if set_cookie:
        handler.send_header("Set-Cookie", set_cookie)
    handler.end_headers()
    handler.wfile.write(data)


def get_cookie(handler, name):
    raw = handler.headers.get("Cookie", "")
    if not raw:
        return None
    c = SimpleCookie()
    c.load(raw)
    if name in c:
        return c[name].value
    return None


class Handler(SimpleHTTPRequestHandler):
    server_version = "DingoPro/1.0"

    def translate_path(self, path):
        # Serve files relative to /pro folder
        path = urlparse(path).path
        if path == "/":
            path = "/index.html"
        local = os.path.normpath(os.path.join(ROOT, path.lstrip("/")))
        # Prevent path traversal
        if not local.startswith(ROOT):
            return ROOT
        return local

    def do_POST(self):
        cfg = load_config()
        if self.path == "/api/submit":
            return self.handle_submit(cfg)
        if self.path == "/api/admin/login":
            return self.handle_admin_login(cfg)
        if self.path == "/api/admin/logout":
            return self.handle_admin_logout(cfg)
        if self.path == "/api/admin/delete":
            return self.handle_admin_delete(cfg)
        return json_out(self, HTTPStatus.NOT_FOUND, {"ok": False, "error": "Not found"})

    def do_GET(self):
        cfg = load_config()
        if self.path.startswith("/api/admin/entries"):
            return self.handle_admin_entries(cfg)
        return super().do_GET()

    def handle_submit(self, cfg):
        form = parse_form(self)
        if (form.get("website") or "").strip():
            return json_out(self, HTTPStatus.OK, {"ok": True})

        kind = (form.get("kind") or "").strip()
        if kind not in {"contact", "reservation", "newsletter", "order"}:
            return json_out(self, HTTPStatus.BAD_REQUEST, {"ok": False, "error": "Invalid form type"})

        # Idempotency: client sends X-Request-Id; server enforces uniqueness.
        request_id = (self.headers.get("X-Request-Id") or "").strip()
        if not request_id:
            request_id = str(uuid.uuid4())

        name = (form.get("name") or "").strip()
        email = (form.get("email") or "").strip()
        phone = (form.get("phone") or "").strip()
        subject = (form.get("subject") or "").strip()
        message = (form.get("message") or "").strip()
        consent = 1 if (form.get("consent_marketing") == "1") else 0

        guests = form.get("guests")
        date = (form.get("date") or "").strip()
        tval = (form.get("time") or "").strip()
        items_json = (form.get("items_json") or "").strip()

        def is_email(s):
            return "@" in s and "." in s and len(s) <= 254

        if kind == "newsletter":
            if not email or not is_email(email):
                return json_out(self, 422, {"ok": False, "error": "Please enter a valid email"})
        elif kind == "contact":
            if not name:
                return json_out(self, 422, {"ok": False, "error": "Please enter your name"})
            if not email or not is_email(email):
                return json_out(self, 422, {"ok": False, "error": "Please enter a valid email"})
            if not message:
                return json_out(self, 422, {"ok": False, "error": "Please enter a message"})
        elif kind == "reservation":
            if not name:
                return json_out(self, 422, {"ok": False, "error": "Please enter your name"})
            if not email or not is_email(email):
                return json_out(self, 422, {"ok": False, "error": "Please enter a valid email"})
            if not phone:
                return json_out(self, 422, {"ok": False, "error": "Please enter a phone number"})
            try:
                g = int(guests or "0")
            except ValueError:
                g = 0
            if g < 1 or g > 20:
                return json_out(self, 422, {"ok": False, "error": "Guests must be between 1 and 20"})
            if not date:
                return json_out(self, 422, {"ok": False, "error": "Please choose a date"})
            if not tval:
                return json_out(self, 422, {"ok": False, "error": "Please choose a time"})
        elif kind == "order":
            if not name:
                return json_out(self, 422, {"ok": False, "error": "Please enter your name"})
            if not phone:
                return json_out(self, 422, {"ok": False, "error": "Please enter a phone number"})
            if not items_json:
                return json_out(self, 422, {"ok": False, "error": "Your cart is empty"})
            # Validate JSON is reasonable
            try:
                items = json.loads(items_json)
                if not isinstance(items, list) or len(items) < 1 or len(items) > 50:
                    raise ValueError("bad items")
            except Exception:
                return json_out(self, 422, {"ok": False, "error": "Invalid cart data"})

        con = ensure_db(cfg)
        try:
            con.execute(
                """
                INSERT INTO submissions
                (kind, request_id, name, email, phone, subject, message, guests, date, time, consent_marketing, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                """,
                (
                    kind,
                    request_id,
                    name or None,
                    email or None,
                    phone or None,
                    subject or None,
                    (items_json if kind == "order" else message) or None,
                    int(guests) if (guests and str(guests).isdigit()) else None,
                    date or None,
                    tval or None,
                    consent,
                    now_iso(),
                ),
            )
        except sqlite3.IntegrityError:
            # Duplicate request_id -> treat as success (idempotent)
            con.close()
            return json_out(self, HTTPStatus.OK, {"ok": True})
        con.commit()
        con.close()
        return json_out(self, HTTPStatus.OK, {"ok": True})

    def handle_admin_login(self, cfg):
        form = parse_form(self)
        password = (form.get("password") or "")
        expected = (cfg.get("admin", {}).get("password") or "")
        if not expected or password != expected:
            return json_out(self, 401, {"ok": False, "error": "Wrong password"})

        token = secrets.token_urlsafe(24)
        # store token in memory on the server
        self.server.sessions[token] = time.time()
        cookie = f"dingo_admin={token}; Path=/; HttpOnly; SameSite=Lax"
        return json_out(self, HTTPStatus.OK, {"ok": True}, set_cookie=cookie)

    def handle_admin_logout(self, cfg):
        token = get_cookie(self, "dingo_admin")
        if token and token in self.server.sessions:
            self.server.sessions.pop(token, None)
        cookie = "dingo_admin=; Path=/; Expires=Thu, 01 Jan 1970 00:00:00 GMT; HttpOnly; SameSite=Lax"
        return json_out(self, HTTPStatus.OK, {"ok": True}, set_cookie=cookie)

    def handle_admin_entries(self, cfg):
        token = get_cookie(self, "dingo_admin")
        if not token or token not in self.server.sessions:
            return json_out(self, 401, {"ok": False, "error": "Unauthorized"})

        q = parse_qs(urlparse(self.path).query)
        kind = (q.get("kind", ["all"])[0] or "all").strip()
        if kind not in {"all", "contact", "reservation", "newsletter", "order"}:
            kind = "all"

        con = ensure_db(cfg)
        con.row_factory = sqlite3.Row
        if kind == "all":
            cur = con.execute("SELECT * FROM submissions ORDER BY id DESC LIMIT 500")
        else:
            cur = con.execute("SELECT * FROM submissions WHERE kind=? ORDER BY id DESC LIMIT 500", (kind,))
        rows = [dict(r) for r in cur.fetchall()]
        con.close()
        return json_out(self, HTTPStatus.OK, {"ok": True, "items": rows})

    def handle_admin_delete(self, cfg):
        token = get_cookie(self, "dingo_admin")
        if not token or token not in self.server.sessions:
            return json_out(self, 401, {"ok": False, "error": "Unauthorized"})

        form = parse_form(self)
        raw_id = (form.get("id") or "").strip()
        try:
            entry_id = int(raw_id)
        except ValueError:
            return json_out(self, 400, {"ok": False, "error": "Invalid id"})

        con = ensure_db(cfg)
        cur = con.execute("DELETE FROM submissions WHERE id = ?", (entry_id,))
        con.commit()
        deleted = cur.rowcount if cur.rowcount is not None else 0
        con.close()
        if deleted < 1:
            return json_out(self, 404, {"ok": False, "error": "Entry not found"})
        return json_out(self, HTTPStatus.OK, {"ok": True})


def main():
    os.chdir(ROOT)
    cfg = load_config()
    ensure_db(cfg).close()
    host = "127.0.0.1"
    port = 8000
    httpd = ThreadingHTTPServer((host, port), Handler)
    httpd.sessions = {}
    print(f"Serving Dingo Pro at http://{host}:{port}/", flush=True)
    print("Admin: http://127.0.0.1:8000/admin.html", flush=True)
    httpd.serve_forever()


if __name__ == "__main__":
    main()

