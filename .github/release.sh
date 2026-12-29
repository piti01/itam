#!/usr/bin/env bash
# Versionen und Release-Notizen aus CHANGELOG.md und den Git-Tags.
#
#   release.sh next [YYYY-MM]   nächste freie Version des Monats (Vorgabe: heute)
#   release.sh pending          neueste Version im Changelog, falls noch ohne Tag
#   release.sh notes VERSION    Changelog-Abschnitt dieser Version
set -euo pipefail
cd "$(dirname "$0")/.."

fail() { echo "FEHLER: $*" >&2; exit 1; }

# 2026-12, dann 2026-12a, 2026-12b, …
next() {
    local month=$1 last
    [[ $month =~ ^20[0-9]{2}-(0[1-9]|1[0-2])$ ]] || fail "Kein Monat im Format YYYY-MM: $month"
    last=$(git tag | LC_ALL=C grep -E "^$month[a-z]?$" | LC_ALL=C sort | tail -n 1 || true)
    case $last in
        '')     echo "$month" ;;
        "$month") echo "${month}a" ;;
        *z)     fail "Keine Buchstaben mehr frei für $month" ;;
        *)      echo "$month$(tr 'a-y' 'b-z' <<<"${last#"$month"}")" ;;
    esac
}

notes() {
    awk -v title="## $1" '$0 == title { on = 1; next } on && /^## / { exit } on' CHANGELOG.md
}

pending() {
    local title version expected
    title=$(grep -E '^## ' CHANGELOG.md | grep -vx '## Unveröffentlicht' | head -n 1 || true)
    [[ -n $title ]] || return 0
    version=${title#'## '}
    [[ $version =~ ^20[0-9]{2}-(0[1-9]|1[0-2])[a-z]?$ ]] || fail "Ungültige Überschrift im Changelog: $title"
    git rev-parse -q --verify "refs/tags/$version" >/dev/null && return 0

    expected=$(next "${version:0:7}")
    [[ $version == "$expected" ]] || fail "Changelog nennt $version, als Nächstes käme $expected"
    notes "$version" | grep -q '[^[:space:]]' || fail "Der Abschnitt $version ist leer"
    [[ -f composer.lock ]] || fail "composer.lock fehlt – ein Release braucht festgeschriebene Paketversionen"
    echo "$version"
}

case "${1:-}" in
    next)    next "${2:-$(date +%Y-%m)}" ;;
    pending) pending ;;
    notes)   notes "${2:?Version fehlt}" ;;
    *)       fail "Aufruf: release.sh next [YYYY-MM] | pending | notes VERSION" ;;
esac
