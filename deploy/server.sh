#!/usr/bin/env bash
# Runs on the hosting account. GitHub sends it with every release; nobody needs to run it by hand.
#
#   ~/family-site/releases/<id>   one folder for each version
#   ~/family-site/current         a small file with the folder of the version in use
#   ~/family-site/web             what the domain shows: pictures, styles and an index.php that opens "current"
#   ~/family-site/shared          .env, storage and database backups, kept between versions
set -euo pipefail

root="$HOME/family-site"
shared="$root/shared"
php="${PHP_BIN:-php}"
keep_releases=4
keep_backups=10

stop() { echo "STOPPED: $*" >&2; exit 1; }

# "current" is a file and not a link, because PHP remembers for minutes where a link pointed.
current() { cat "$root/current" 2>/dev/null || true; }

use() {
    # Files with new names are added first and old ones stay a month, so open pages keep working.
    mkdir -p "$root/web"
    tar -c -C "$1/public" --exclude=./index.php . | tar -xm -C "$root/web"
    printf '%s\n' '<?php' '' "require trim(file_get_contents(dirname(__DIR__).'/current')).'/public/index.php';" > "$root/web/index.php"
    find "$root/web/build/assets" -type f -mtime +30 -delete 2>/dev/null || true
    printf '%s\n' "$1" > "$root/next"
    mv -f "$root/next" "$root/current"
}

check_php() {
    "$php" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' || stop "PHP 8.3 or newer is needed. This account uses $("$php" -r 'echo PHP_VERSION;'). Change it in cPanel, Select PHP Version."
    local missing
    missing="$("$php" -r '$need = ["ctype","curl","dom","fileinfo","filter","hash","mbstring","openssl","pdo_mysql","session","tokenizer","xml"]; echo implode(" ", array_filter($need, fn ($e) => ! extension_loaded($e)));')"
    [ -z "$missing" ] || stop "These PHP extensions are off: $missing. Switch them on in cPanel, Select PHP Version, Extensions."
}

backup() { # called from inside a release folder
    local settings file
    settings="$(mktemp)"
    chmod 600 "$settings"
    "$php" -r '
        require "vendor/autoload.php";
        $e = Dotenv\Dotenv::parse(file_get_contents(".env"));
        if (! in_array($e["DB_CONNECTION"] ?? "", ["mysql", "mariadb"])) exit(0);
        $q = fn ($v) => "\"".addcslashes($v, "\\\"")."\"";
        echo "[client]\nhost=".$q($e["DB_HOST"])."\nport=".($e["DB_PORT"] ?? 3306)."\nuser=".$q($e["DB_USERNAME"])."\npassword=".$q($e["DB_PASSWORD"])."\n# ".$e["DB_DATABASE"]."\n";
    ' > "$settings"
    if [ -s "$settings" ]; then
        mkdir -p "$shared/backups"
        chmod 700 "$shared/backups"
        file="$shared/backups/$(date +%Y%m%d-%H%M%S).sql.gz"
        if ! (umask 077; mysqldump --defaults-extra-file="$settings" --single-transaction --no-tablespaces "$(sed -n 's/^# //p' "$settings")" | gzip > "$file"); then
            rm -f "$settings" "$file"
            stop "The database could not be backed up, so nothing was changed. Check the DB_ values in $shared/.env."
        fi
        find "$shared/backups" -name "*.sql.gz" | sort -r | tail -n +$((keep_backups + 1)) | xargs -r rm -f --
    fi
    rm -f "$settings"
}

activate() {
    local id="$1" release="$root/releases/$1" old=""
    [ -f "$release/artisan" ] || stop "Release $id did not arrive."
    [ -f "$shared/.env" ] || stop "There is no $shared/.env yet. Run deploy/setup.sh on your own computer first."
    grep -qx 'APP_ENV=production' "$shared/.env" && grep -qx 'APP_DEBUG=false' "$shared/.env" || stop "The settings file must say APP_ENV=production and APP_DEBUG=false. Anything else would open the practice login or show errors to visitors."
    check_php
    mkdir -p "$shared"/storage/{app/private,framework/cache/data,framework/sessions,framework/views,logs}
    chmod 711 "$root" "$root/releases" "$release"
    chmod 700 "$shared"
    chmod 600 "$shared/.env"
    rm -rf "$release/storage"
    ln -sfn "$shared/storage" "$release/storage"
    ln -sfn "$shared/.env" "$release/.env"
    cd "$release"
    backup
    "$php" artisan migrate --force
    # Compiled pages stay inside the release, so two versions never read each other's.
    mkdir -p bootstrap/cache/views
    VIEW_COMPILED_PATH="$release/bootstrap/cache/views" "$php" artisan optimize
    old="$(current)"
    use "$release"
    if [ -n "${CHECK_URL:-}" ] && connected && ! healthy "$id"; then
        rm -f "$release/bootstrap/cache/config.php" # so that nobody goes back to this one
        [ -z "$old" ] || { use "$old"; stop "The new version did not answer, so the old one is back."; }
        stop "The site did not answer at $CHECK_URL."
    fi
    # Old versions go, except the ones in use or needed to go back.
    installed | tail -n +$((keep_releases + 1)) | while read -r dir; do
        [ "$dir" = "$release" ] || [ "$dir" = "$old" ] || rm -rf -- "$dir"
    done
    echo "Version $id is in use."
}

installed() { find "$root/releases" -mindepth 1 -maxdepth 1 -type d | sort -r; } # newest first, ids start with the date

connected() { [ -L "$HOME/${WEB_DIR:-public_html}" ]; }

healthy() { # the site itself says which version is answering
    for _ in 1 2 3 4; do
        [ "$(curl -fsS -m 20 "$CHECK_URL/up/version" || true)" != "$1" ] || return 0
        sleep 3
    done
    return 1
}

connect() { # puts the site on the domain. What was there before is kept beside it.
    local web="$HOME/${WEB_DIR:-public_html}" saved
    [ -n "$(current)" ] || stop "No version is installed yet. Update the site first."
    if [ "$(readlink "$web" 2>/dev/null || true)" = "$root/web" ]; then echo "The domain already shows this site."; return; fi
    if [ -e "$web" ] || [ -L "$web" ]; then
        saved="$web.before-$(date +%Y%m%d-%H%M%S)"
        mv "$web" "$saved"
        echo "The old web folder is kept as $saved"
    fi
    ln -s "$root/web" "$web"
    echo "The domain now shows this site."
}

rollback() {
    local now old="" dir
    now="$(current)"
    [ -n "$now" ] || stop "No version is installed yet."
    for dir in $(installed); do
        if [[ "$dir" < "$now" ]] && [ -f "$dir/bootstrap/cache/config.php" ]; then old="$dir"; break; fi
    done
    [ -n "$old" ] || stop "There is no older version to go back to."
    use "$old"
    echo "Back on version $(basename "$old"). The database was not changed."
}

case "${1:-}" in
    activate) activate "$2" ;;
    connect) connect ;;
    rollback) rollback ;;
    *) stop "Use activate, connect or rollback." ;;
esac
