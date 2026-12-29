#!/usr/bin/env bash
set -euo pipefail

source_dir="$(cd "$(dirname "$0")" && pwd)"
target_dir="$source_dir/../../../../storage/app/private/demo-menu-photos"
mkdir -p "$target_dir"

partial=''
trap '[ -z "$partial" ] || rm -f -- "$partial"' EXIT

while IFS=$'\t' read -r filename url; do
    target="$target_dir/$filename"
    if [[ -s "$target" ]]; then
        continue
    fi

    printf 'Downloading %s\n' "$filename"
    partial="$(mktemp "$target_dir/.download.XXXXXX")"
    content_type="$(curl --fail --silent --show-error --location \
        --proto '=https' --proto-redir '=https' --retry 2 --max-time 60 \
        --user-agent 'KishinDemoSeeder/1.0 (Wikimedia Commons attribution)' \
        --output "$partial" --write-out '%{content_type}' "$url")"

    if [[ "$content_type" != image/jpeg* || ! -s "$partial" ]]; then
        printf 'Expected a JPEG for %s but received %s\n' "$filename" "$content_type" >&2
        exit 1
    fi

    mv -- "$partial" "$target"
    partial=''
done < "$source_dir/downloads.tsv"

printf 'Demo photos ready in storage/app/private/demo-menu-photos\n'
