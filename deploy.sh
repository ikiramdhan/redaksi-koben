#!/usr/bin/env bash
# Pemakaian di server: git pull && bash deploy.sh
set -e
cd "$(dirname "$0")"
PHP="$HOME/bin/php"; [ -x "$PHP" ] || PHP=/opt/alt/php83/usr/bin/php; [ -x "$PHP" ] || PHP=php
COMPOSER="$(command -v composer2 || command -v composer)"

"$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction
"$PHP" artisan migrate --force
"$PHP" artisan optimize:clear
"$PHP" artisan optimize
echo "Deploy selesai."
