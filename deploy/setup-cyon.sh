#!/bin/bash
# Einmalige Einrichtung auf cyon (Hosting zadafivu): Git-Repository ausserhalb von public_html
# und ein Hook, der bei jedem "git push cyon main" die Seite ausrollt.
set -eu
REPO=/home/zadafivu/repos/heritagedrivers.git
mkdir -p "$REPO"
cd "$REPO"
[ -f HEAD ] || git init -q --bare --initial-branch=main
cat > hooks/post-receive <<'HOOK'
#!/bin/bash
set -eu
APP=/home/zadafivu/public_html/heritagedrivers.ch
mkdir -p "$APP"
GIT_WORK_TREE="$APP" git checkout -f main
mkdir -p "$APP/public/uploads/events" "$APP/storage/event-files"

# Konfiguration nur beim ersten Mal anlegen (liest die DB-Zugangsdatei von cyon, kein Passwort im Code)
if [ ! -f "$APP/config/config.php" ]; then
  cp "$APP/config/config.example.php" "$APP/config/config.php"
  chmod 640 "$APP/config/config.php"
  echo "config/config.php angelegt"
fi

# Datenbankschema einspielen, falls die Tabellen noch fehlen
ENVF=$(ls /home/zadafivu/.cyon-db-zadafivu_hdclub-*.env 2>/dev/null | head -1 || true)
if [ -n "$ENVF" ]; then
  set -a; . "$ENVF"; set +a
  export MYSQL_PWD="$CYON_DB_PASSWORD"
  if ! mysql -h "$CYON_DB_HOST" -u "$CYON_DB_USER" "$CYON_DB_NAME" -e "SELECT 1 FROM members LIMIT 1" >/dev/null 2>&1; then
    mysql -h "$CYON_DB_HOST" -u "$CYON_DB_USER" "$CYON_DB_NAME" < "$APP/database/schema.sql"
    echo "Datenbankschema eingespielt"
  fi
  unset MYSQL_PWD
fi
echo "heritagedrivers.ch ausgerollt: $(date '+%d.%m.%Y %H:%M')"
HOOK
chmod +x hooks/post-receive
echo "cyon-Repository bereit: $REPO"
