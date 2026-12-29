#!/usr/bin/env bash
# Run once on your own computer: bash deploy/setup.sh
# It makes an SSH key for GitHub, waits while you add the public half in cPanel, and writes the settings file there.
# It connects with the key only and never asks for the cPanel password. The private half never goes into the repository.
# The database and mailbox passwords go straight from your keyboard to the hosting account. They are not saved on this computer.
set -euo pipefail
cd "$(dirname "$0")/.."

ask() { local v=""; while [ -z "$v" ]; do read -r -p "$1${2:+ [$2]}: " v || exit 1; v="${v:-${2:-}}"; done; printf '%s' "$v"; }
secret() { local v=""; while [ -z "$v" ]; do IFS= read -r -s -p "$1 (nothing shows while you type): " v || exit 1; echo >&2; done; printf '%s' "$v"; }
# Safe quoting for the .env file.
quote() { printf '"%s"' "$(printf '%s' "$1" | sed -e 's/[\\"$]/\\&/g')"; }

repo="$(git remote get-url origin | sed -E 's#^.*github\.com[:/]##; s#\.git$##')"
family="$(sed -n 's/^APP_NAME="\(.*\)"$/\1/p' .env.example)"

echo "The names below are in cPanel. The server name is in the hosting welcome email, for example server123.web-hosting.com"
host="$(ask 'Server name')"
port="$(ask 'SSH port' "${SSH_PORT:-21098}")"
user="$(ask 'cPanel username')"
domain="$(ask 'Domain, without https')"

key="$HOME/.ssh/family_site_deploy"
mkdir -p "$HOME/.ssh" && chmod 700 "$HOME/.ssh"
[ -f "$key" ] || ssh-keygen -q -t rsa -b 4096 -N '' -C 'github-deploy' -f "$key"

known="$(ssh-keyscan -p "$port" "$host" 2>/dev/null || true)"
[ -n "$known" ] || { echo "No answer from $host on port $port. Check the server name, and that SSH access is on in cPanel, Manage Shell."; exit 1; }
hosts="$(mktemp)"; trap 'rm -f "$hosts"' EXIT
printf '%s\n' "$known" > "$hosts"
remote() { # "-n" first keeps ssh away from the keyboard
    local quiet=(); if [ "$1" = -n ]; then quiet=(-n); shift; fi
    ssh ${quiet[@]+"${quiet[@]}"} -i "$key" -p "$port" -o BatchMode=yes -o IdentitiesOnly=yes -o ConnectTimeout=20 -o UserKnownHostsFile="$hosts" -o StrictHostKeyChecking=yes "$user@$host" "$@"
}

if ! remote -n true 2>/dev/null; then
    echo; echo "Add this public key in cPanel. It is safe to show. Copy the whole line:"
    echo; cat "$key.pub"; echo
    if command -v pbcopy >/dev/null; then pbcopy < "$key.pub"; echo "It is already copied, so you only paste it."; fi
    echo "  1. Open SSH Access, Manage SSH Keys, Import Key."
    echo "  2. Name it github-deploy. Paste into the PUBLIC key box. Leave the private key and passphrase boxes empty. Press Import."
    echo "  3. Go back to the list, press Manage beside the public key github-deploy, then Authorize."
    while :; do
        read -r -p "Press Enter when it says authorized. " _ || exit 1
        problem="$(remote -n true 2>&1)" && break
        printf '%s\n' "$problem" | tail -n 1
        echo "The key does not work yet. Check the cPanel username, and that the key is authorized. Try again, or press Control and C to stop."
    done
fi
echo "GitHub's key works on the hosting account."

if remote -n 'test -f ~/family-site/shared/.env'; then
    echo "The settings file is already on the hosting account and was left as it is."
else
    echo; echo "The database you made in cPanel. cPanel puts your username in front of both names."
    db="$(ask 'Database name')"; dbuser="$(ask 'Database user')"; dbpass="$(secret 'Database password')"
    echo; echo "The mailbox that sends invitations and password links."
    mail="$(ask 'Mailbox address' "no-reply@$domain")"; mailpass="$(secret 'Mailbox password')"
    {
        echo "APP_NAME=$(quote "$family")"
        echo "FAMILY_NAME=$(quote "$family")"
        echo "APP_ENV=production"
        echo "APP_KEY=base64:$(openssl rand -base64 32)"
        echo "APP_DEBUG=false"
        echo "APP_URL=https://$domain"
        echo "LOG_CHANNEL=daily"
        echo "LOG_LEVEL=warning"
        echo "DB_CONNECTION=mariadb"
        echo "DB_HOST=localhost"
        echo "DB_PORT=3306"
        echo "DB_DATABASE=$(quote "$db")"
        echo "DB_USERNAME=$(quote "$dbuser")"
        echo "DB_PASSWORD=$(quote "$dbpass")"
        echo "SESSION_DRIVER=database"
        echo "SESSION_SECURE_COOKIE=true"
        echo "SESSION_ENCRYPT=true"
        echo "CACHE_STORE=database"
        echo "QUEUE_CONNECTION=sync"
        echo "MAIL_MAILER=smtp"
        echo "MAIL_SCHEME=smtps"
        echo "MAIL_HOST=$(quote "$host")"
        echo "MAIL_PORT=465"
        echo "MAIL_USERNAME=$(quote "$mail")"
        echo "MAIL_PASSWORD=$(quote "$mailpass")"
        echo "MAIL_FROM_ADDRESS=$(quote "$mail")"
        echo "MAIL_FROM_NAME=$(quote "$family")"
    } | remote 'umask 077; mkdir -p ~/family-site/shared; cat > ~/family-site/shared/.env'
    echo "The settings file is on the hosting account."
fi

echo
if command -v gh >/dev/null && gh auth status >/dev/null 2>&1; then
    printf '%s' "$host" | gh secret set SSH_HOST -R "$repo"
    printf '%s' "$port" | gh secret set SSH_PORT -R "$repo"
    printf '%s' "$user" | gh secret set SSH_USER -R "$repo"
    printf '%s\n' "$known" | gh secret set SSH_KNOWN_HOSTS -R "$repo"
    gh secret set SSH_PRIVATE_KEY -R "$repo" < "$key"
    gh variable set SITE_URL -R "$repo" --body "https://$domain"
else
    page="https://github.com/$repo/settings"
    echo "Now five secrets for GitHub. Each value is copied for you, so you only paste it."
    echo "Open $page/secrets/actions/new"
    give() { # name, value
        if command -v pbcopy >/dev/null; then printf '%s' "$2" | pbcopy; echo "  $1 is copied."; else printf '%s\n%s\n' "  $1:" "$2"; fi
        read -r -p "  Make a secret called $1, paste, save, then press Enter here. " _
    }
    give SSH_HOST "$host"; give SSH_PORT "$port"; give SSH_USER "$user"
    give SSH_KNOWN_HOSTS "$known"; give SSH_PRIVATE_KEY "$(cat "$key")"$'\n'
    command -v pbcopy >/dev/null && printf '' | pbcopy
    echo "Last, open $page/variables/actions/new and make a variable called SITE_URL with the value https://$domain"
    read -r -p "  Press Enter when it is saved. " _
fi

echo
echo "Done. Open https://github.com/$repo/actions/workflows/deploy.yml and press Run workflow, Update the site."
echo "When that is green, run it again with Put the site on the domain."
echo "To sign in to the hosting account yourself, with the same key: ssh -i $key -p $port $user@$host"
