# The Heritage Drivers – heritagedrivers.ch

Website und Mitgliederbereich des Vereins The Heritage Drivers.
Schlichtes PHP 8 + MySQL, ohne Framework, ohne Build-Schritt. Läuft direkt auf cyon.

Ersetzt die frühere Next.js/Supabase/Vercel-Seite.

## Funktionen

- **Öffentlich:** Startseite in vier Kapiteln (Gesellschaft, Philosophie, Ausfahrten, Mitgliedschaft), Aufnahmeanfrage mit Benachrichtigung an den Vorstand, Impressum, Datenschutz.
- **Mitglieder:** Login, Passwort vergessen, Ausfahrten mit An-/Abmeldung, Roadbook-Download, eigenes Profil.
- **Verwaltung (Admin):** Anfragen aufnehmen/ablehnen (Aufnahme legt das Mitglied an und schickt einen Link zum Passwortsetzen), Mitglieder freigeben/sperren, Rollen, Ausfahrten anlegen und bearbeiten mit Bild und Roadbook.

Alle Rechte werden auf dem Server geprüft. Formulare haben CSRF-Schutz, Logins eine Sperre nach zu vielen Fehlversuchen. Mails gehen nur an feste oder geprüfte Empfänger.

## Aufbau

```
public/            Webroot (Document Root auf cyon hierhin zeigen lassen)
  index.php        Einstieg, Routen
  assets/          CSS, Bilder
  uploads/events/  Event-Bilder (nur auf dem Server, nicht im Repo)
app/               Logik und Vorlagen (views/)
config/            config.example.php → config.php (nicht im Repo)
database/          schema.sql, Migrationsskript aus dem Supabase-Backup
storage/           Roadbooks (nur Mitglieder, ausserhalb des Webroots)
```

## Einrichten auf cyon

1. MySQL-Datenbank und Benutzer anlegen, `database/schema.sql` importieren.
2. Repository auf den Server bringen, Document Root von heritagedrivers.ch auf `public/` setzen.
3. `config/config.example.php` nach `config/config.php` kopieren und Zugangsdaten eintragen.
4. Daten übernehmen (siehe unten).

## Daten aus Supabase übernehmen

Lokal ausführen, das Backup gehört nicht ins Repository:

```
python3 database/migrate_from_supabase.py db_cluster-....backup.gz import-daten.sql
```

`import-daten.sql` nach `schema.sql` importieren und danach löschen (enthält Personendaten).
Bisherige Passwörter funktionieren weiter. Mitglieder ohne Passwort erhalten im Admin über «Passwort-Link senden» einen Zugang.
Event-Bilder und Roadbooks lagen im Supabase-Storage und müssen im Admin neu hochgeladen werden.

## Lokal testen

```
php -S 127.0.0.1:8099 -t public public/index.php
```

(mit `'https' => false` in `config/config.php`)
