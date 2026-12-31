#!/usr/bin/env bash
# Packs one version of the site for the update page: bash deploy/pack.sh v2026.12.30.7 7 /folder/for/the/result
# Run "composer install --no-dev --classmap-authoritative" and "npm run build" first.
set -euo pipefail
version="$1" build="$2" out="$3"
root="$(cd "$(dirname "$0")/.." && pwd)"
[[ "$version" =~ ^v[0-9.]+$ && "$build" =~ ^[0-9]+$ ]] || { echo "The version must look like v2026.12.30.7" >&2; exit 1; }
mkdir -p "$out"
out="$(cd "$out" && pwd)"
site="$(mktemp -d)"
trap 'rm -rf "$site"' EXIT

cd "$root"
mkdir -p "$site/bootstrap" "$site/database"
cp -R app config lang public resources routes vendor artisan composer.json composer.lock "$site/"
cp bootstrap/app.php bootstrap/providers.php "$site/bootstrap/"
cp -R database/migrations "$site/database/"
# These belong to each site.
rm -rf "$site/public/index.php" "$site/public/.htaccess" "$site/public/storage" "$site/public/hot"
# Half of all files, and never used on a site.
rm -rf "$site"/vendor/anthropic-ai/sdk/{tests,examples,.github,scripts}
# The report has its own fonts, in resources/fonts. These are 90 MB.
rm -rf "$site"/vendor/mpdf/mpdf/ttfonts

# The subjects of the commits since the last version, for "What is new".
last="$(git describe --tags --abbrev=0 --match 'v[0-9]*' HEAD 2>/dev/null || true)"
git log --no-merges -20 --format=%s ${last:+"$last..HEAD"} > "$site/changes"
about() {
    VERSION="$version" BUILD="$build" SUM="${1:-}" CHANGES="$site/changes" php -r '
        $about = ["version" => getenv("VERSION"), "build" => (int) getenv("BUILD"), "date" => gmdate("Y-m-d"),
            "php" => ltrim(json_decode(file_get_contents("composer.json"), true)["require"]["php"], "^>=~ ").".0",
            "changes" => file(getenv("CHANGES"), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)];
        if (getenv("SUM")) { $about["sha256"] = getenv("SUM"); }
        echo json_encode($about, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";'
}
about > "$site/version.json"
mv "$site/changes" "$out/changes.txt"

rm -f "$out/site.zip"
(cd "$site" && zip -qr -X "$out/site.zip" .)
sum="$(php -r 'echo hash_file("sha256", $argv[1]);' "$out/site.zip")"
cp "$out/changes.txt" "$site/changes"
about "$sum" > "$out/version.json"
echo "$version: $(du -h "$out/site.zip" | cut -f1), sha256 $sum"
