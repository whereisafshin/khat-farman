#!/usr/bin/env bash
set -Eeuo pipefail
umask 022

usage() {
    cat <<'EOF'
Usage: install.sh --path /absolute/wordpress --zip /absolute/khat-farman.zip [--dry-run] [--activate]
Requires Bash, WP-CLI, PHP >= 8.0, Python 3, Node.js and GNU mv.
Installs into the standard wp-content/themes directory. Existing themes are refused.
Default: copy verified theme files only. --activate explicitly requests WordPress activation.
--dry-run checks the archive and target without writing into WordPress.
EOF
}
fail() { printf 'Error: %s\n' "$*" >&2; exit 1; }
wp_path='' zip_path='' dry_run=0 activate=0
while (( $# )); do
    case "$1" in
        --help|-h) usage; exit 0 ;;
        --path|--zip)
            (( $# >= 2 )) && [[ "$2" != --* && -n "$2" ]] || fail "Missing value for $1"
            if [[ "$1" == --path ]]; then
                [[ -z "$wp_path" ]] || fail "Duplicate --path"
                wp_path=$2
            else
                [[ -z "$zip_path" ]] || fail "Duplicate --zip"
                zip_path=$2
            fi
            shift 2 ;;
        --dry-run) dry_run=1; shift ;;
        --activate) activate=1; shift ;;
        *) fail "Unknown argument. See --help." ;;
    esac
done
(( EUID != 0 )) || fail "Run as the WordPress filesystem owner, without root."
[[ "$wp_path" == /* && "$zip_path" == /* ]] || fail "Explicit absolute --path and --zip required."
for command in wp php python3 node mv mktemp; do
    command -v "$command" >/dev/null || fail "Missing dependency: $command"
done
[[ -d "$wp_path" && -f "$zip_path" && ! -L "$zip_path" ]] || fail "Invalid WordPress directory or ZIP."
wp_path=$(cd -- "$wp_path" && pwd -P)
[[ -f "$wp_path/wp-load.php" && -f "$wp_path/wp-settings.php" && -f "$wp_path/wp-includes/version.php" ]] || fail "WordPress core files missing."
[[ -f "$wp_path/wp-config.php" || -f "$(dirname -- "$wp_path")/wp-config.php" ]] || fail "Existing WordPress config required."
themes="$wp_path/wp-content/themes"
[[ -d "$themes" && ! -L "$wp_path/wp-content" && ! -L "$themes" && -w "$themes" && -x "$themes" ]] || fail "Standard writable, non-symlink themes directory required."
target="$themes/khat-farman"
[[ ! -e "$target" && ! -L "$target" ]] || fail "Theme already exists; back up and manage upgrades manually."
php -n -r 'exit(PHP_VERSION_ID >= 80000 ? 0 : 1);' || fail "PHP 8.0 or newer required."
mv --version >/dev/null 2>&1 || fail "GNU mv required."
work=$(mktemp -d) || fail "Cannot create temporary workspace."
stage=''
cleanup() {
    if [[ -n "$stage" ]]; then rm -rf -- "$stage"; fi
    rm -rf -- "$work"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
cd -- "$work"
wp_cmd=(wp "--path=$wp_path" --skip-plugins --skip-themes)
export WP_CLI_CONFIG_PATH=/dev/null
wp --info >/dev/null 2>&1 || fail "WP-CLI check failed."
version=$("${wp_cmd[@]}" core version 2>/dev/null) || fail "WordPress core version check failed."
[[ "$version" =~ ^[0-9]+\.[0-9]+(\.[0-9]+)?$ ]] || fail "Unexpected WordPress version."
php -n -r 'exit(version_compare($argv[1], "6.5", ">=") ? 0 : 1);' "$version" || fail "WordPress 6.5 or newer required."
# Validate and extract manually into a private temp directory. Never use extractall.
if ! python3 - "$zip_path" "$work" <<'PY'
import re
import stat
import sys
from pathlib import Path
from zipfile import ZipFile

source, work = map(Path, sys.argv[1:])
try:
    with ZipFile(source) as archive:
        entries = archive.infolist()
        if not entries or len(entries) > 2000 or sum(e.file_size for e in entries) > 100 * 1024**2:
            raise ValueError("archive size or entry limit")
        seen = set()
        files = set()
        for entry in entries:
            name = entry.orig_filename
            parts = name.rstrip("/").split("/")
            if (name != entry.filename or not all(re.fullmatch(r"[A-Za-z0-9_-][A-Za-z0-9_.-]*", p) for p in parts)
                    or parts[0] != "khat-farman" or (len(parts) == 1 and not entry.is_dir())):
                raise ValueError("unsafe archive path")
            path = "/".join(parts)
            if path.casefold() in seen:
                raise ValueError("duplicate archive path")
            seen.add(path.casefold())
            mode = stat.S_IFMT(entry.external_attr >> 16)
            if mode not in (0, stat.S_IFDIR if entry.is_dir() else stat.S_IFREG) or entry.flag_bits & 1:
                raise ValueError("link, special file or encrypted entry")
            if not entry.is_dir():
                if Path(path).suffix.lower() not in {".php", ".css", ".js", ".svg", ".woff2", ".png", ".jpg", ".jpeg", ".webp", ".txt", ".md", ""}:
                    raise ValueError("unexpected file type")
                if Path(path).name.lower() in {"wp-config.php", ".env"}:
                    raise ValueError("configuration file in archive")
                files.add(path)
        required = {"khat-farman/style.css", "khat-farman/index.php", "khat-farman/functions.php"}
        if not required <= files:
            raise ValueError("required theme files missing")
        with archive.open("khat-farman/style.css") as style:
            if not re.search(rb"(?mi)^\s*Theme Name:\s*\S", style.read(8192)):
                raise ValueError("missing theme header")
        for entry in entries:
            dest = work / entry.filename
            if entry.is_dir():
                dest.mkdir(parents=True, exist_ok=True)
            else:
                dest.parent.mkdir(parents=True, exist_ok=True)
                with archive.open(entry) as stream, dest.open("xb") as output:
                    while chunk := stream.read(65536):
                        output.write(chunk)
except Exception:
    # Do not print untrusted archive names or contents.
    print("Archive validation/extraction failed.", file=sys.stderr)
    sys.exit(1)
PY
then
    fail "Invalid theme archive."
fi
while IFS= read -r -d '' file; do
    php -n -l "$file" >/dev/null 2>&1 || fail "PHP syntax check failed."
done < <(find "$work/khat-farman" -type f -iname '*.php' -print0)
while IFS= read -r -d '' file; do
    node --check "$file" >/dev/null 2>&1 || fail "JavaScript syntax check failed."
done < <(find "$work/khat-farman" -type f -iname '*.js' -print0)
if (( dry_run )); then
    printf 'Dry run passed. No WordPress files changed. Activation requested: %s\n' "$activate"
    exit 0
fi
# Stage on the destination filesystem, then atomically rename without overwriting.
stage=$(mktemp -d "$themes/.khat-farman-install.XXXXXXXX") || fail "Cannot create staging directory."
cp -R -- "$work/khat-farman" "$stage/" || fail "Cannot stage theme files."
[[ ! -e "$target" && ! -L "$target" ]] || fail "Theme appeared during install."
mv -T -n -- "$stage/khat-farman" "$target" || fail "Cannot install theme."
[[ ! -e "$stage/khat-farman" && -d "$target" ]] || fail "Theme already exists; no replacement performed."
printf 'Theme installed.\n'
if (( activate )); then
    "${wp_cmd[@]}" theme activate khat-farman >/dev/null 2>&1 || fail "Activation failed. Theme files remain installed; check status in WordPress dashboard."
    printf 'Theme activated.\n'
else
    printf 'Activate from the WordPress dashboard when ready.\n'
fi
