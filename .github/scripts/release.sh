#!/usr/bin/env bash
# Runs on the server through `ssh ... bash -s -- <php>`, after the workflow
# uploads ~/release.tgz (folders auditoria/ and public_html/).
#
# The app goes to a fresh folder and replaces the old one in one move, so
# deleted files don't linger. .env and storage/ are carried over.
set -euo pipefail

PHP_BIN="${1:-php}"
NEW=~/deploy-new

# Leftovers from a run that stopped halfway.
rm -rf "$NEW" ~/auditoria-old
mkdir "$NEW"
tar -xzf ~/release.tgz -C "$NEW"

if [ -d ~/auditoria ]; then
  if [ -f ~/auditoria/.env ]; then
    cp -a ~/auditoria/.env "$NEW/auditoria/"
  fi
  if [ -d ~/auditoria/storage ]; then
    rm -rf "$NEW/auditoria/storage"
    cp -a ~/auditoria/storage "$NEW/auditoria/"
  fi
fi
if [ ! -f "$NEW/auditoria/.env" ]; then
  echo "Create ~/auditoria/.env on the server first" >&2
  exit 1
fi

# cPanel's MultiPHP writes the PHP handler into public_html/.htaccess.
# Carry that block over so the site keeps running on PHP 8.4.
if [ -f ~/public_html/.htaccess ]; then
  sed -n '/^# php -- BEGIN cPanel-generated handler/,/^# php -- END cPanel-generated handler/p' \
    ~/public_html/.htaccess > "$NEW/handler"
  if [ -s "$NEW/handler" ]; then
    { echo; cat "$NEW/handler"; } >> "$NEW/public_html/.htaccess"
  fi
fi

if [ -d ~/auditoria ]; then
  mv ~/auditoria ~/auditoria-old
fi
mv "$NEW/auditoria" ~/auditoria
mkdir -p ~/public_html
cp -a "$NEW/public_html/." ~/public_html/
rm -rf "$NEW" ~/auditoria-old ~/release.tgz

cd ~/auditoria
"$PHP_BIN" -v | head -1
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan optimize
# Does nothing unless APP_DEMO=true in .env.
"$PHP_BIN" artisan demo:load

# Daily database backup at 04:00 server time, kept for 7 days in
# ~/auditoria/storage/app/backups. Installed once; a failure here only warns.
CRON_LINE="0 4 * * * cd \$HOME/auditoria && $PHP_BIN artisan backup:database >/dev/null 2>&1 # auditoria-backup"
if command -v crontab >/dev/null 2>&1; then
  { crontab -l 2>/dev/null | grep -v '# auditoria-backup' || true; echo "$CRON_LINE"; } | crontab - \
    && echo "Backup cron job installed" \
    || echo "Warning: couldn't install the backup cron job, add it in cPanel > Cron Jobs" >&2
else
  echo "Warning: no crontab here, add the backup job in cPanel > Cron Jobs" >&2
fi

# Weekly report for the city: tried every hour, sent once per week from
# Monday 9h (Brasília). Does nothing until WEEKLY_REPORT_TO is set in .env.
REPORT_LINE="15 * * * * cd \$HOME/auditoria && $PHP_BIN artisan reports:weekly --send >>\$HOME/auditoria/storage/logs/weekly-report.log 2>&1 # auditoria-weekly"
if command -v crontab >/dev/null 2>&1; then
  { crontab -l 2>/dev/null | grep -v '# auditoria-weekly' || true; echo "$REPORT_LINE"; } | crontab - \
    && echo "Weekly report cron job installed" \
    || echo "Warning: couldn't install the weekly report cron job, add it in cPanel > Cron Jobs" >&2
fi

