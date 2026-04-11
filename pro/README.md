# Dingo Pro (Python + SQLite)

This folder contains a redesigned “pro” restaurant/hotel website plus a backend that **saves user entries** (reservations, contact messages, newsletter) into a local **SQLite** DB.

## Run locally (Windows)

### Run with Python (works in Cursor terminal)
In PowerShell:

```powershell
cd e:\dingo-master\pro
py server.py
```

Open:
- Site: `http://127.0.0.1:8000/`
- Admin: `http://127.0.0.1:8000/admin.html`

## Where entries are saved
- SQLite database: `pro/data/site.sqlite`
- Table: `submissions`

## Admin password
Change it in `pro/site.json`:
- `admin.password`

