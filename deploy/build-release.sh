#!/usr/bin/env bash
# Build a cPanel-ready release archive without touching any production resource.
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

OUT="${1:-release/planner-release.zip}"
case "$OUT" in
  /*) ;;
  *) OUT="$ROOT/$OUT" ;;
esac
OUT="$(python3 -c 'import os,sys; print(os.path.abspath(sys.argv[1]))' "$OUT")"
SHA="${OUT}.sha256"

for tool in php composer npm python3; do
  command -v "$tool" >/dev/null || { echo "Required tool not found: $tool" >&2; exit 1; }
done
php -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' || { echo 'PHP 8.3 or later is required to build this release.' >&2; exit 1; }
test -f composer.lock || { echo 'composer.lock is required.' >&2; exit 1; }
test -f package-lock.json || { echo 'package-lock.json is required; create and review it before building.' >&2; exit 1; }
[[ ! -e "$OUT" && ! -L "$OUT" ]] || { echo "Refusing to overwrite existing archive: $OUT" >&2; exit 1; }
[[ ! -e "$SHA" && ! -L "$SHA" ]] || { echo "Refusing to overwrite existing checksum: $SHA" >&2; exit 1; }

mkdir -p "$(dirname "$OUT")"

echo '== Validate and install locked production PHP dependencies =='
composer validate --no-check-publish
composer audit --no-interaction
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction

echo '== Install locked frontend dependencies and build assets =='
npm ci
npm run build
php artisan filament:assets

test -s public/build/manifest.json || { echo 'Vite manifest is missing or empty.' >&2; exit 1; }

# Create only the standard empty runtime directories; never package local runtime contents.
for dir in bootstrap/cache storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs; do
  mkdir -p "$dir"
  if [[ ! -e "$dir/.gitignore" ]]; then
    printf '*\n!.gitignore\n' > "$dir/.gitignore"
  fi
done

python3 - "$ROOT" "$OUT" <<'PY'
from pathlib import Path, PurePosixPath
import os
import stat
import sys
import zipfile

root = Path(sys.argv[1]).resolve()
out = Path(sys.argv[2]).resolve()

blocked_dirs = {
    '.git', '.svn', '.hg', 'node_modules', 'tests', 'release',
    '.idea', '.vscode', '.github',
}
blocked_prefixes = (
    'storage/logs/',
    'storage/app/',
    'storage/framework/cache/',
    'storage/framework/sessions/',
    'storage/framework/views/',
    'storage/framework/testing/',
    'bootstrap/cache/',
)
blocked_exact = {
    'public/hot',
    'storage/installed',
}
blocked_files = {
    '.npmrc', '.editorconfig', '.gitattributes', 'AGENTS.md', 'CLAUDE.md', 'phpunit.xml',
}


def include(rel: str, path: Path) -> bool:
    p = PurePosixPath(rel)
    parts = p.parts
    name = p.name
    if not parts:
        return False
    if any(part in blocked_dirs for part in parts):
        return False
    if rel in blocked_exact:
        return False
    if name in blocked_files:
        return False
    if any(rel.startswith(prefix) and name != '.gitignore' for prefix in blocked_prefixes):
        return False
    if name == '.env' or (name.startswith('.env.') and name != '.env.example') or name.startswith('.env-'):
        return False
    if name in {'.DS_Store', 'Thumbs.db'} or name.endswith(('.log', '.sqlite', '.sqlite3', '.bak', '.backup')):
        return False
    if parts[0] == 'database' and name.endswith(('.sqlite', '.sqlite3')):
        return False
    if parts[:2] == ('public', 'storage'):
        return False
    try:
        mode = path.lstat().st_mode
    except OSError:
        return False
    return stat.S_ISREG(mode)  # omit all symlinks and special files


if out == root or root in out.parents:
    # The archive itself is not under the source tree, so the walk cannot include it.
    pass
entries = []
for base, dirs, files in os.walk(root, topdown=True, followlinks=False):
    base_path = Path(base)
    dirs[:] = [d for d in dirs if d not in blocked_dirs and not (base_path / d).is_symlink()]
    for name in files:
        path = base_path / name
        rel = path.relative_to(root).as_posix()
        if include(rel, path):
            entries.append((rel, path))

required = {'artisan', 'composer.json', 'composer.lock', '.env.example', 'vendor/autoload.php', 'public/index.php', 'public/build/manifest.json'}
found = {rel for rel, _ in entries}
missing = sorted(required - found)
if missing:
    raise SystemExit('Required release files are missing: ' + ', '.join(missing))

env_template = (root / '.env.example').read_text()
if not any(line.strip() == 'APP_ENV=production' for line in env_template.splitlines()):
    raise SystemExit('.env.example must set APP_ENV=production.')
if not any(line.strip() == 'APP_DEBUG=false' for line in env_template.splitlines()):
    raise SystemExit('.env.example must set APP_DEBUG=false.')

with zipfile.ZipFile(out, 'x', compression=zipfile.ZIP_DEFLATED, compresslevel=7) as archive:
    for rel, path in sorted(entries):
        info = zipfile.ZipInfo(rel)
        info.create_system = 3
        mode = path.stat().st_mode
        info.external_attr = ((stat.S_IFREG | (mode & 0o777)) << 16)
        info.compress_type = zipfile.ZIP_DEFLATED
        archive.writestr(info, path.read_bytes())

with zipfile.ZipFile(out, 'r') as archive:
    bad = [name for name in archive.namelist() if PurePosixPath(name).name == '.env' or (PurePosixPath(name).name.startswith('.env.') and PurePosixPath(name).name != '.env.example') or (name.startswith('storage/app/') and PurePosixPath(name).name != '.gitignore')]
    if bad:
        out.unlink(missing_ok=True)
        raise SystemExit('Unsafe path detected in release archive: ' + ', '.join(bad[:10]))

print(f'Created {out} ({out.stat().st_size:,} bytes; {len(entries)} files).')
PY

sha256sum "$OUT" > "$SHA"
echo "SHA-256: $SHA"
echo 'Build complete. No Artisan migrations, seeds, or production hosting changes were performed.'
