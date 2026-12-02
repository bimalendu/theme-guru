#!/usr/bin/env bash
# Builds the release zips:
#   dist/theme-guru.zip  - the plugin, with the Guru Base theme bundled inside
#                           (this is the ONLY file a site owner needs to upload)
#   dist/guru-base.zip   - the theme on its own (optional)
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DIST="$ROOT/dist"
PLUGIN="$DIST/theme-guru"

if [ ! -f "$ROOT/plugin/theme-guru/build/index.asset.php" ]; then
	echo "Run 'npm run build' first." >&2
	exit 1
fi

rm -rf "$DIST"
mkdir -p "$PLUGIN/bundled-theme"

rsync -a \
	--exclude 'vendor' --exclude 'node_modules' --exclude 'tests' \
	--exclude 'composer.json' --exclude 'composer.lock' \
	--exclude 'phpunit.xml.dist' --exclude '.phpcs.xml.dist' --exclude '.DS_Store' \
	"$ROOT/plugin/theme-guru/" "$PLUGIN/"
rsync -a --exclude '.DS_Store' "$ROOT/theme/guru-base" "$PLUGIN/bundled-theme/"

( cd "$DIST" && zip -rq theme-guru.zip theme-guru )
( cd "$PLUGIN/bundled-theme" && zip -rq "$DIST/guru-base.zip" guru-base )
rm -rf "$PLUGIN"

ls -lh "$DIST"
