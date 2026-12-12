#!/usr/bin/env python3
"""Supabase-Backup (pg_dumpall, .backup.gz oder .sql) -> MySQL-Import für heritagedrivers.ch.

Aufruf (lokal, NICHT auf dem Server und NICHT im Repository ablegen):
    python3 database/migrate_from_supabase.py db_cluster-....backup.gz import-daten.sql

Danach import-daten.sql in phpMyAdmin in die Datenbank importieren (nach schema.sql).
Die erzeugte Datei enthält Personendaten und Passwort-Hashes: nach dem Import löschen.

Passwörter: Supabase speichert bcrypt-Hashes ($2a$). PHP password_verify() akzeptiert sie,
Mitglieder melden sich also mit ihrem bisherigen Passwort an.
Dateien aus dem Supabase-Storage (Event-Bilder, Roadbooks) sind nicht im Backup und werden
nur als Liste ausgegeben; sie müssen separat heruntergeladen und neu hochgeladen werden.
"""
import gzip
import re
import sys


def read_dump(path):
    opener = gzip.open if path.endswith(".gz") else open
    with opener(path, "rt", encoding="utf-8") as f:
        return f.read()


def copy_rows(dump, table):
    m = re.search(r"^COPY " + re.escape(table) + r" \((.*?)\) FROM stdin;\n(.*?)^\\\.$", dump, re.S | re.M)
    if not m:
        return []
    cols = [c.strip() for c in m.group(1).split(",")]
    rows = []
    for line in m.group(2).splitlines():
        if line:
            rows.append(dict(zip(cols, [unescape(v) for v in line.split("\t")])))
    return rows


def unescape(v):
    if v == r"\N":
        return None
    return (v.replace("\\\\", "\x00").replace("\\n", "\n").replace("\\t", "\t")
             .replace("\\r", "\r").replace("\x00", "\\"))


def sql(v):
    if v is None:
        return "NULL"
    if isinstance(v, (int, float)):
        return str(v)
    return "'" + str(v).replace("\\", "\\\\").replace("'", "''") + "'"


def dt(v):
    return v[:19] if v else None


def d(v):
    return v[:10] if v else None


def truthy(v):
    return 1 if v in ("t", "true", "1") else 0


def main(src, out):
    dump = read_dump(src)
    users = {u["id"]: u for u in copy_rows(dump, "auth.users") if not u.get("deleted_at")}
    profiles = {p["id"]: p for p in copy_rows(dump, "public.member_profiles")}
    lines = ["SET NAMES utf8mb4;", "SET FOREIGN_KEY_CHECKS = 0;", ""]

    member_ids = set()
    for uid, u in users.items():
        p = profiles.get(uid, {})
        email = (u.get("email") or "").strip().lower()
        if not email:
            continue
        member_ids.add(uid)
        lines.append(
            "INSERT INTO members (id, email, full_name, password_hash, role, approved, created_at, last_login_at) VALUES "
            f"({sql(uid)}, {sql(email)}, {sql(p.get('full_name') or '')}, {sql(u.get('encrypted_password') or None)}, "
            f"{sql('admin' if p.get('role') == 'admin' else 'member')}, {truthy(p.get('approved'))}, "
            f"{sql(dt(u.get('created_at')))}, {sql(dt(u.get('last_sign_in_at')))});"
        )

    status_map = {"new": "new", "reviewed": "reviewed", "approved": "accepted", "accepted": "accepted",
                  "converted": "accepted", "rejected": "declined", "declined": "declined"}
    for q in copy_rows(dump, "public.membership_enquiries"):
        lines.append(
            "INSERT INTO enquiries (full_name, email, message, language, status, created_at, reviewed_at) VALUES "
            f"({sql(q.get('full_name') or '')}, {sql((q.get('email') or '').lower())}, {sql(q.get('interest_note'))}, "
            f"{sql((q.get('language') or 'de')[:2])}, {sql(status_map.get(q.get('status') or 'new', 'reviewed'))}, "
            f"{sql(dt(q.get('created_at')))}, {sql(dt(q.get('reviewed_at')))});"
        )

    event_ids = set()
    for e in copy_rows(dump, "public.events"):
        event_ids.add(e["id"])
        archived = truthy(e.get("archived")) or (0 if truthy(e.get("is_active")) else 1)
        mp = e.get("max_participants")
        lines.append(
            "INSERT INTO events (id, title, event_date, location, short_description, long_description, max_participants, "
            "approval_status, archived, created_by, created_at) VALUES "
            f"({sql(e['id'])}, {sql(e.get('title') or '')}, {sql(d(e.get('event_date')))}, {sql(e.get('location') or '')}, "
            f"{sql((e.get('short_description') or e.get('description') or '')[:500])}, {sql(e.get('long_description'))}, "
            f"{int(mp) if mp and mp.isdigit() else 'NULL'}, "
            f"{sql('approved' if e.get('approval_status') in (None, 'approved') else 'pending')}, {archived}, "
            f"{sql(e.get('created_by') if e.get('created_by') in member_ids else None)}, {sql(dt(e.get('created_at')))});"
        )

    for p in copy_rows(dump, "public.event_participants"):
        if p.get("event_id") in event_ids and p.get("user_id") in member_ids and p.get("status") in (None, "registered", "confirmed"):
            lines.append(
                "INSERT IGNORE INTO event_participants (event_id, member_id, created_at) VALUES "
                f"({sql(p['event_id'])}, {sql(p['user_id'])}, {sql(dt(p.get('created_at')))});"
            )

    lines += ["", "SET FOREIGN_KEY_CHECKS = 1;"]
    with open(out, "w", encoding="utf-8") as f:
        f.write("\n".join(lines) + "\n")

    print(f"Mitglieder: {len(member_ids)}, Ausfahrten: {len(event_ids)} -> {out}")
    images = [e for e in copy_rows(dump, "public.events") if e.get("image_url") or e.get("attachment_url")]
    files = copy_rows(dump, "public.event_files")
    if images or files:
        print("Dateien im Supabase-Storage (separat herunterladen und im Admin neu hochladen):")
        for e in images:
            print(f"  - {e.get('title')}: Bild/Anhang vorhanden")
        for f in files:
            print(f"  - Datei «{f.get('file_name')}»")


if __name__ == "__main__":
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    main(sys.argv[1], sys.argv[2])
