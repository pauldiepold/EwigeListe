#!/bin/bash
# SessionStart-Hook: richtet eine Cloud-Session so ein, dass die Prüfungen aus CLAUDE.md laufen.
# Lokal (ohne CLAUDE_CODE_REMOTE=true) tut er nichts. Jeder Schritt wird übersprungen, wenn er schon erledigt ist.
# Die Ausgabe landet im Kontext der Session, deshalb meldet er knapp, was fehlt.
[ "${CLAUDE_CODE_REMOTE:-}" = "true" ] || exit 0
cd "${CLAUDE_PROJECT_DIR:-.}" || exit 0

# Das Cloud-Image startet mit Node 22. Die Version aus .nvmrc gilt für dieses Skript und die ganze Session.
soll=$(cat .nvmrc 2> /dev/null | tr -dc '0-9.' | cut -d. -f1); soll=${soll:-24}
if [ "$(node -p 'process.versions.node.split(".")[0]')" != "$soll" ]; then
  if [ -x "/opt/node$soll/bin/node" ]; then
    export PATH="/opt/node$soll/bin:$PATH"
    [ -z "${CLAUDE_ENV_FILE:-}" ] || echo "export PATH=\"/opt/node$soll/bin:\$PATH\"" >> "$CLAUDE_ENV_FILE"
  else
    echo "cloud-setup: Node $soll fehlt im Image, es läuft $(node -v)."
  fi
fi

SUDO=""; [ "$(id -u)" -eq 0 ] || SUDO="sudo"
php_ok() { php -r 'exit(version_compare(PHP_VERSION, "8.5.0", ">=") ? 0 : 1);' 2> /dev/null; }

if ! php_ok; then
  # Das Cloud-Image bringt PHP 8.3 mit, die Repos laufen mit 8.5. Quelle ist packages.sury.org, der Nachfolger
  # von ppa:ondrej/php. Ein schon eingetragenes PPA muss weg: Sein geändertes Label lässt `apt-get update` scheitern.
  {
    SCHLUESSEL=$(mktemp --suffix=.deb)
    $SUDO rm -f /etc/apt/sources.list.d/*ondrej*php*
    curl -fsSL -o "$SCHLUESSEL" https://packages.sury.org/debsuryorg-archive-keyring.deb \
      && $SUDO dpkg -i "$SCHLUESSEL" \
      && printf '%s\n' 'Types: deb' 'URIs: https://packages.sury.org/php/' "Suites: $(. /etc/os-release && echo "$VERSION_CODENAME")" \
        'Components: main' 'Signed-By: /usr/share/keyrings/debsuryorg-archive-keyring.gpg' \
        | $SUDO tee /etc/apt/sources.list.d/php.sources \
      && $SUDO apt-get update -qq \
      && $SUDO apt-get install -y -qq php8.5-cli php8.5-mbstring php8.5-xml php8.5-curl php8.5-zip php8.5-sqlite3 php8.5-gd php8.5-intl php8.5-bcmath \
      && $SUDO update-alternatives --set php /usr/bin/php8.5
  } > /tmp/cloud-setup-php.log 2>&1
fi

if ! php_ok; then
  echo "cloud-setup: PHP 8.5 fehlt und ließ sich nicht installieren (Log: /tmp/cloud-setup-php.log)."
  echo "Vermutlich blockt das Netzwerk der Umgebung packages.sury.org. PHP-Prüfungen laufen so nicht; das Paul melden."
  exit 0
fi

[ -d vendor ] || composer install --no-interaction --no-progress --prefer-dist > /tmp/cloud-setup-composer.log 2>&1 \
  || echo "cloud-setup: composer install fehlgeschlagen (Log: /tmp/cloud-setup-composer.log)."

if [ ! -f .env ] && [ -f .env.example ]; then
  cp .env.example .env
  php artisan key:generate --no-interaction > /dev/null 2>&1
fi

# Die pnpm-Version kommt aus "packageManager" in package.json.
[ -d node_modules ] || pnpm install --frozen-lockfile > /tmp/cloud-setup-pnpm.log 2>&1 \
  || echo "cloud-setup: pnpm install fehlgeschlagen (Log: /tmp/cloud-setup-pnpm.log)."

# Der Build erzeugt die Wayfinder-Routen, ohne die Type-Check und Tests im Frontend scheitern.
[ -d public/build ] || pnpm build > /tmp/cloud-setup-build.log 2>&1 \
  || echo "cloud-setup: pnpm build fehlgeschlagen (Log: /tmp/cloud-setup-build.log)."

echo "cloud-setup: fertig ($(php -r 'echo PHP_VERSION;'), node $(node -v))."
