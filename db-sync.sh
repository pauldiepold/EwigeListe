#!/usr/bin/env bash
#
# db-sync.sh – spielt den neuesten Prod-Dump in die lokale Datenbank.
#
# Aufruf:  ./db-sync.sh [--uploads]   (Git Bash unter Windows, WSL, macOS, Linux)
#
# Ablauf:
#   1. Liest Zugangsdaten aus `.env` neben dem Skript; bricht ab, wenn APP_ENV nicht `local` ist.
#   2. Sucht einen MySQL-Client: `mysql` im PATH, sonst `docker exec` in den Container,
#      der DB_PORT veröffentlicht (z. B. `phpstormprojects-mysql-1`). Ist keiner erreichbar,
#      Abbruch mit Hinweis, noch vor dem Download.
#   3. Holt die alphabetisch letzte `*.sql.gz` (Dateinamen mit Datum, also die neueste) in eine
#      temporäre Datei außerhalb des Repos; sie wird immer gelöscht. Quelle ist per SSH
#      DUMP_SSH_PATH auf DUMP_SSH_HOST, wenn DUMP_SSH_HOST gesetzt ist, sonst per FTP FTP_PATH.
#   4. Legt die Datenbank neu an (DROP + CREATE), damit keine Tabellen aus Branch-Migrationen
#      übrig bleiben, und importiert den Dump. Die erste Zeile eines Dumps vom MariaDB-Client
#      (`/*M!999999\- enable the sandbox mode */`) kennt MySQL nicht; sie fällt beim Import weg.
#   5. `php artisan migrate --force` zieht Migrationen des aktuellen Branches nach.
#   6. Mit `--uploads` (nur mit SSH): holt die Verzeichnisse aus `uploads.pfade` in `.claude/projekt.json`
#      relativ zu `uploads.quelle` auf dem Server per `tar` über SSH und ersetzt die lokalen.
#   7. Danach laufen die Befehle aus `nachImport` in `.claude/projekt.json`.
#
# `.env`-Schlüssel:
#   APP_ENV                 muss `local` sein
#   DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD
#   DUMP_SSH_HOST           SSH-Host oder Alias aus ~/.ssh/config; gesetzt = Quelle SSH statt FTP
#   DUMP_SSH_PATH           Verzeichnis der Dumps auf dem Server (relativ zum Home oder absolut)
#   FTP_HOST, FTP_USER, FTP_PASSWORD   nur ohne DUMP_SSH_HOST
#   FTP_PATH                optional, Verzeichnis der Dumps, Standard `/`
#   MYSQL_CONTAINER         optional, Containername statt automatischer Suche über DB_PORT
#
# Unter Windows nimmt das Skript für SSH das OpenSSH von Windows (System32), damit der SSH-Agent
# von 1Password greift; sonst `ssh` aus dem PATH.
#
# Die Datei kommt aus dem Home Repo und ist in allen Projekten gleich. Projektspezifisch sind nur
# `.env` und `.claude/projekt.json`: `nachImport` (Liste von Befehlen, z. B. ["php artisan cache:update"])
# und optional `uploads` ({"quelle": "pfad/auf/dem/server", "pfade": ["storage/app/public/images"]}).

set -euo pipefail

# Herd unter Windows liefert nur php.bat (in Git Bash sonst per Alias, der im Skript nicht gilt).
command -v php > /dev/null || php() { php.bat "$@"; }

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
ENV_FILE="$SCRIPT_DIR/.env"
cd "$SCRIPT_DIR"

fehler() {
  echo "Fehler: $*" >&2
  exit 1
}

MIT_UPLOADS=false
for arg in "$@"; do
  case "$arg" in
    --uploads) MIT_UPLOADS=true ;;
    *) fehler "Unbekannte Option: $arg (erlaubt: --uploads)" ;;
  esac
done

[ -f "$ENV_FILE" ] || fehler ".env nicht gefunden unter $ENV_FILE"

# Wert aus .env: alles nach dem ersten `=`, ohne CR und umschließende Anführungszeichen.
env_wert() {
  { grep "^$1=" "$ENV_FILE" || true; } | head -1 | cut -d '=' -f2- | tr -d '\r' \
    | sed -e 's/^"\(.*\)"$/\1/' -e "s/^'\(.*\)'$/\1/"
}

APP_ENV=$(env_wert APP_ENV)
DB_HOST=$(env_wert DB_HOST)
DB_PORT=$(env_wert DB_PORT)
DB_PORT="${DB_PORT:-3306}"
DB_DATABASE=$(env_wert DB_DATABASE)
DB_USERNAME=$(env_wert DB_USERNAME)
DB_PASSWORD=$(env_wert DB_PASSWORD)
FTP_HOST=$(env_wert FTP_HOST)
FTP_USER=$(env_wert FTP_USER)
FTP_PASSWORD=$(env_wert FTP_PASSWORD)
FTP_PATH=$(env_wert FTP_PATH)
FTP_PATH="${FTP_PATH:-/}"
[[ "$FTP_PATH" == */ ]] || FTP_PATH="$FTP_PATH/"
MYSQL_CONTAINER=$(env_wert MYSQL_CONTAINER)
DUMP_SSH_HOST=$(env_wert DUMP_SSH_HOST)
DUMP_SSH_PATH=$(env_wert DUMP_SSH_PATH)

# Unter Windows das OpenSSH aus System32 (1Password-Agent), sonst ssh aus dem PATH.
SSH_BIN=ssh
[ -x /c/Windows/System32/OpenSSH/ssh.exe ] && SSH_BIN=/c/Windows/System32/OpenSSH/ssh.exe
ssh_ausfuehren() { "$SSH_BIN" -o BatchMode=yes "$DUMP_SSH_HOST" "$@"; }

# Der Import überschreibt die Datenbank: nur lokal.
[ "$APP_ENV" = "local" ] || fehler "APP_ENV ist '$APP_ENV', nicht 'local'."
[ -n "$DB_DATABASE" ] && [ -n "$DB_USERNAME" ] || fehler "DB_DATABASE und DB_USERNAME in .env setzen."
if [ -n "$DUMP_SSH_HOST" ]; then
  [ -n "$DUMP_SSH_PATH" ] || fehler "DUMP_SSH_PATH in .env setzen (Verzeichnis der Dumps auf dem Server)."
else
  [ -n "$FTP_HOST" ] && [ -n "$FTP_USER" ] && [ -n "$FTP_PASSWORD" ] \
    || fehler "DUMP_SSH_HOST und DUMP_SSH_PATH oder FTP_HOST, FTP_USER und FTP_PASSWORD in .env setzen."
  [ "$MIT_UPLOADS" = false ] || fehler "--uploads geht nur mit DUMP_SSH_HOST."
fi

echo "=== MySQL suchen ==="
if command -v mysql > /dev/null; then
  echo "Lokaler Client, $DB_HOST:$DB_PORT"
  mysql_ausfuehren() {
    MYSQL_PWD="$DB_PASSWORD" mysql --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USERNAME" "$@"
  }
else
  command -v docker > /dev/null \
    || fehler "Weder mysql noch docker gefunden. Docker Desktop installieren oder einen mysql-Client in den PATH legen."
  if [ -z "$MYSQL_CONTAINER" ]; then
    MYSQL_CONTAINER=$(docker ps --filter "publish=$DB_PORT" --format '{{.Names}}' 2> /dev/null | head -1 || true)
  fi
  [ -n "$MYSQL_CONTAINER" ] \
    || fehler "Kein laufender Container auf Port $DB_PORT. Docker Desktop starten, dann im Compose-Ordner (z. B. PhpstormProjects) 'docker compose up -d'."
  echo "Container $MYSQL_CONTAINER"
  mysql_ausfuehren() {
    docker exec -i -e MYSQL_PWD="$DB_PASSWORD" "$MYSQL_CONTAINER" mysql --user="$DB_USERNAME" "$@"
  }
fi
mysql_ausfuehren -e 'SELECT 1' > /dev/null \
  || fehler "MySQL nimmt keine Verbindung an (läuft der Server, stimmen DB_USERNAME/DB_PASSWORD?)."

echo ""
echo "=== Neuesten Dump suchen ==="
if [ -n "$DUMP_SSH_HOST" ]; then
  echo "SSH: $DUMP_SSH_HOST:$DUMP_SSH_PATH"
  LISTE=$(ssh_ausfuehren "ls -1 -- $(printf '%q' "$DUMP_SSH_PATH")") || fehler "Verzeichnis auf dem Server nicht lesbar."
else
  echo "FTP: $FTP_USER@$FTP_HOST$FTP_PATH"
  LISTE=$(curl --silent --show-error --fail --list-only --user "$FTP_USER:$FTP_PASSWORD" "ftp://$FTP_HOST$FTP_PATH") \
    || fehler "FTP-Verzeichnis nicht lesbar."
fi
DUMP_NAME=$(echo "$LISTE" | tr -d '\r' | { grep '\.sql\.gz$' || true; } | sort | tail -1)
[ -n "$DUMP_NAME" ] || fehler "Kein *.sql.gz gefunden."
echo "Gefunden: $DUMP_NAME"

DUMP_FILE="$(mktemp)"
trap 'rm -f "$DUMP_FILE"' EXIT

echo ""
echo "=== Dump herunterladen ==="
if [ -n "$DUMP_SSH_HOST" ]; then
  ssh_ausfuehren "cat -- $(printf '%q' "${DUMP_SSH_PATH%/}/$DUMP_NAME")" > "$DUMP_FILE"
else
  curl --fail --progress-bar --user "$FTP_USER:$FTP_PASSWORD" "ftp://$FTP_HOST$FTP_PATH$DUMP_NAME" -o "$DUMP_FILE"
fi
gzip --test "$DUMP_FILE" || fehler "Download ist kein gültiges gzip."
echo "Heruntergeladen: $(du -h "$DUMP_FILE" | cut -f1)"

echo ""
echo "=== Datenbank $DB_DATABASE neu anlegen und importieren ==="
mysql_ausfuehren -e "DROP DATABASE IF EXISTS \`$DB_DATABASE\`; CREATE DATABASE \`$DB_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
gunzip < "$DUMP_FILE" | sed '1{/^\/\*M!999999/d}' | mysql_ausfuehren "$DB_DATABASE"
echo "Import abgeschlossen"

echo ""
echo "=== Migrationen des Branches ==="
php artisan migrate --force

if [ "$MIT_UPLOADS" = true ]; then
  [ -f .claude/projekt.json ] || fehler "--uploads braucht .claude/projekt.json mit uploads.quelle und uploads.pfade."
  UPLOAD_QUELLE=$(node -p "require('./.claude/projekt.json').uploads?.quelle ?? ''" | tr -d '\r')
  [ -n "$UPLOAD_QUELLE" ] || fehler "uploads.quelle fehlt in .claude/projekt.json."
  while IFS= read -r pfad; do
    [ -n "$pfad" ] || continue
    echo ""
    echo "=== Uploads: $pfad ==="
    # Erst vollständig in ein temporäres Verzeichnis, dann das lokale ersetzen: Ein abgebrochener
    # Download lässt die vorhandenen Dateien stehen.
    NEU="$(mktemp -d)"
    # `< /dev/null`: ssh würde sonst die restliche Liste der Schleife von stdin mitlesen.
    ssh_ausfuehren "tar -C $(printf '%q' "$UPLOAD_QUELLE") -cf - -- $(printf '%q' "$pfad")" < /dev/null \
      | tar -C "$NEU" -xf -
    rm -rf "$pfad"
    mkdir -p "$(dirname "$pfad")"
    mv "$NEU/$pfad" "$pfad"
    rm -rf "$NEU"
    echo "$(find "$pfad" -type f | wc -l | tr -d ' ') Dateien, $(du -sh "$pfad" | cut -f1)"
  done < <(node -p "(require('./.claude/projekt.json').uploads?.pfade ?? []).join('\n')" | tr -d '\r')
fi

# Projektspezifische Befehle nach Import und Migration, einer pro Zeile.
if [ -f .claude/projekt.json ]; then
  while IFS= read -r befehl; do
    [ -n "$befehl" ] || continue
    echo ""
    echo "=== $befehl ==="
    eval "$befehl"
  done < <(node -p "(require('./.claude/projekt.json').nachImport ?? []).join('\n')" | tr -d '\r')
fi

echo ""
echo "=== Fertig: $DUMP_NAME ist lokal eingespielt ==="
