#!/bin/sh
set -eu

TOKEN='route-check-not-a-real-key'

urls=$(mktemp)
body=$(mktemp)
fails=$(mktemp)
trap 'rm -f "$urls" "$body" "$fails"' EXIT

if [ "$#" -gt 0 ]; then
  for u in "$@"; do echo "$u"; done > "$urls"
else
  cat > "$urls"
fi

sed 's#/*$##' "$urls" | grep '^https://' | sort -u > "$urls.clean" || true
mv "$urls.clean" "$urls"

if [ ! -s "$urls" ]; then
  echo "route-check: no URLs given" >&2
  exit 1
fi

while IFS= read -r url; do
  status=$(curl -sS -m 20 -o "$body" -w '%{http_code}' \
    -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' "$url" || echo 000)
  if { [ "$status" = 401 ] || [ "$status" = 403 ]; } && jq -e 'type == "object" and length > 0' "$body" >/dev/null 2>&1; then
    echo "ok   $status $url"
  else
    echo "FAIL $status $url  <- expected a JSON 401 or 403 for a bogus key; got: $(head -c 120 "$body")"
    echo "$url" >> "$fails"
  fi
done < "$urls"

if [ -s "$fails" ]; then
  echo "route-check: $(wc -l < "$fails" | tr -d ' ') path(s) are not routed. See https://docs.paubox.com." >&2
  exit 1
fi
