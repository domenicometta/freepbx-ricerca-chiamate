#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"
target="${1:-16}"
case "$target" in
    16|17) ;;
    *) echo "Uso: $0 [16|17]" >&2; exit 2 ;;
esac
stage=$(mktemp -d)
trap 'rm -rf -- "$stage"' EXIT
cp -R ricercachiamate "$stage/"
if [ "$target" = 17 ]; then
    sed -i -e 's/16\.0/17.0/g' "$stage/ricercachiamate/module.xml"
fi
version=$(sed -n 's|^  <version>\([0-9.]*\)</version>$|\1|p' "$stage/ricercachiamate/module.xml")
test -n "$version"
mkdir -p dist
tar -C "$stage" -czf "dist/ricercachiamate-$version.tgz" ricercachiamate
printf '%s\n' "dist/ricercachiamate-$version.tgz"
