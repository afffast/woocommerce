#!/usr/bin/env bash
# Builds dist/afffast.zip. The zip has only the runtime files of the plugin, in the folder "afffast/".
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
plugin="$root/afffast"
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT

mkdir -p "$stage/afffast" "$root/dist"
cp "$plugin/afffast.php" "$plugin/uninstall.php" "$plugin/readme.txt" "$stage/afffast/"
cp -R "$plugin/src" "$plugin/assets" "$stage/afffast/"

rm -f "$root/dist/afffast.zip"
(cd "$stage" && zip -q -r -X "$root/dist/afffast.zip" afffast)
echo "Wrote $root/dist/afffast.zip"
unzip -l "$root/dist/afffast.zip"
