#!/usr/bin/env bash
# Abhängigkeiten auflisten, aktualisieren und auf Funktion prüfen.
#
#   dependencies.sh list     Stand, verfügbare Updates und bekannte Schwachstellen (ändert nichts)
#   dependencies.sh update   Updates innerhalb der erlaubten Hauptversionen einspielen, danach check
#   dependencies.sh check    Prüfen, was installiert ist (auch in der CI, also für jeden Dependabot-PR)
#
# Neue Hauptversionen zeigt list nur an: Sie brauchen einen Blick in die Upgrade-Anleitung.
# Die Actions fragt gh ab; ohne gh werden sie übersprungen.
set -euo pipefail
cd "$(dirname "$0")/.."

workflows=(.github/workflows/*.yml)

fail() { echo "FEHLER: $*" >&2; exit 1; }
title() { printf '\n== %s\n' "$*"; }

# Zeilen „owner/repo sha version neueste-version" für alle festgelegten Actions
actions() {
    local repo sha version latest
    grep -hoE 'uses: [^@ ]+@[0-9a-f]{40} # [^ ]+' "${workflows[@]}" | sed 's/uses: //; s/@/ /; s/ # / /' | sort -u |
        while read -r repo sha version; do
            latest=$(gh api "repos/$repo/releases/latest" --jq .tag_name </dev/null) || latest='?'
            # Kommt von außen und landet in Dateien: nur echte Versionsnummern annehmen.
            [[ $latest =~ ^v?[0-9]+(\.[0-9]+)*$ ]] || latest='?'
            echo "$repo $sha $version $latest"
        done
}

major() { local v=${1#v}; echo "${v%%.*}"; }

list() {
    title 'Direkte Pakete'
    composer show --direct
    title 'Updates (! = erlaubt, ~ = neue Hauptversion)'
    # Auch zeigen, was erst mit einer neueren PHP-Version installierbar wäre.
    composer outdated --direct --ignore-platform-reqs
    title 'Bekannte Schwachstellen'
    composer audit --abandoned=report || true
    title 'GitHub Actions (eingesetzt, neueste)'
    if command -v gh >/dev/null; then
        actions | while read -r repo _ version latest; do echo "$repo $version $latest"; done
    else
        echo 'übersprungen: gh ist nicht installiert'
    fi
}

check() {
    title 'Paketdefinition und Schwachstellen'
    composer validate --strict
    composer audit --abandoned=report
    title 'Tests'
    php artisan test
    # Findet Fehler in Views und Routen, die kein Test aufruft.
    title 'Views und Routen übersetzen'
    php artisan view:cache
    php artisan view:clear
    php artisan route:cache
    php artisan route:clear
}

update_actions() {
    local repo sha version latest new
    actions | while read -r repo sha version latest; do
        [[ $latest != '?' && $latest != "$version" ]] || continue
        if [[ $(major "$latest") != "$(major "$version")" ]]; then
            echo "$repo: neue Hauptversion $latest, bitte von Hand prüfen"
            continue
        fi
        new=$(gh api "repos/$repo/commits/$latest" --jq .sha </dev/null)
        [[ $new =~ ^[0-9a-f]{40}$ ]] || fail "Kein Commit für $repo $latest"
        perl -pi -e "s{\Q$repo\E\@$sha # \Q$version\E}{$repo\@$new # $latest}" "${workflows[@]}"
        echo "$repo: $version -> $latest"
    done
}

update() {
    local backup
    git diff --quiet HEAD -- composer.json composer.lock "${workflows[@]}" ||
        fail 'composer.json, composer.lock oder Workflows sind schon geändert – erst einchecken oder verwerfen'

    backup=$(mktemp)
    cp composer.lock "$backup"
    composer update --no-interaction

    # Eigener Prozess: In einer if-Bedingung gälte set -e für die Funktion nicht.
    if ! .github/dependencies.sh check; then
        cp "$backup" composer.lock
        rm -f "$backup"
        composer install --no-interaction --quiet
        fail 'Prüfung fehlgeschlagen, der vorherige Stand ist wiederhergestellt'
    fi
    rm -f "$backup"

    title 'GitHub Actions'
    if command -v gh >/dev/null; then update_actions; else echo 'übersprungen: gh ist nicht installiert'; fi

    title 'Geändert'
    git diff --stat -- composer.lock "${workflows[@]}"
}

case ${1:-} in
    list | update | check) "$1" ;;
    *) fail 'Aufruf: dependencies.sh list|update|check' ;;
esac
