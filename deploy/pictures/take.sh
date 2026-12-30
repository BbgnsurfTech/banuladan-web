#!/usr/bin/env bash
# Takes the pictures of the How to page again, in every language: bash deploy/pictures/take.sh
# It uses only the invented family, in a temporary database. Run "npm run build" first. Playwright with Chromium has to be installed.
set -euo pipefail
cd "$(dirname "$0")/../.."
work="$(mktemp -d)"
port="${PORT:-8199}"
export APP_ENV=local APP_DEBUG=false DB_CONNECTION=sqlite DB_DATABASE="$work/family.sqlite" LARAVEL_STORAGE_PATH="$work/storage" FAMILY_NAME=Example \
    MAIL_MAILER=log CACHE_STORE=database SESSION_DRIVER=database APP_URL="http://127.0.0.1:$port" PHP_CLI_SERVER_WORKERS=4
mkdir -p "$work"/storage/{logs,app/private,app/public,framework/{views,cache/data,sessions}} "$work/shots"
server=
trap '[ -z "$server" ] || { pkill -P "$server" || true; kill "$server" || true; }; rm -rf "$work"' EXIT

touch "$DB_DATABASE"
php artisan migrate --seed --force --quiet
php deploy/pictures/scene.php
cp "$DB_DATABASE" "$work/start.sqlite"
# Not "artisan serve": without variables_order it would write to the real storage folder.
(cd public && exec php -d variables_order=EGPCS -S "127.0.0.1:$port" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php) >"$work/serve.log" 2>&1 &
server=$!
for _ in $(seq 50); do curl -sf --noproxy 127.0.0.1 "$APP_URL/up" >/dev/null && break; sleep 0.2; done

for language in ${1:-en ha ha-Arab}; do
    cp "$work/start.sqlite" "$DB_DATABASE"
    rm -rf "$work/storage/app/private/backups"
    mkdir -p "$work/shots/$language"
    node deploy/pictures/take.cjs "$APP_URL" "$language" "$work/shots/$language"
    mkdir -p "public/guide/$language"
    rm -f "public/guide/$language"/*.webp
    php -r 'foreach (glob($argv[1]."/*.png") as $file) { $image = imagecreatefrompng($file); imagepalettetotruecolor($image); imagewebp($image, $argv[2]."/".basename($file, ".png").".webp", 80); }' "$work/shots/$language" "public/guide/$language"
done
du -sh public/guide
