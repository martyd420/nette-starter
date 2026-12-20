#!/usr/bin/env bash
# Checks a running instance over HTTP: public pages, sign-in, administration, sign-out.
# Usage: tests/smoke.sh http://localhost:8000 admin@example.com password
set -euo pipefail

base=${1:?base URL}
email=${2:?admin e-mail}
password=${3:?admin password}
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

fail() {
	echo "FAIL: $1" >&2
	head -c 1500 "$work/body" >&2 || true
	exit 1
}

# expect <status> <path> [text the page must contain]
expect() {
	local status
	status=$(curl -sS -m 20 -b "$work/jar" -c "$work/jar" -o "$work/body" -w '%{http_code}' "$base$2") || fail "$2: no response"
	[ "$status" = "$1" ] || fail "$2 returned $status, expected $1"
	[ -z "${3:-}" ] || grep -qF "$3" "$work/body" || fail "$2 does not contain '$3'"
	echo "ok: $2 -> $status"
}

# In debug mode Tracy shows its own page for a 404, possibly with status 500.
expect_not_found() {
	local status
	status=$(curl -sS -m 20 -b "$work/jar" -c "$work/jar" -o "$work/body" -w '%{http_code}' "$base$1") || fail "$1: no response"
	[ "$status" = 404 ] || grep -q 'BadRequestException.*#404' "$work/body" || fail "$1 returned $status, expected 404"
	echo "ok: $1 -> not found"
}

expect 200 / 'Nette Starter'
expect 200 /login
expect 200 /register
expect 200 /password
expect 200 '/?lang=cs' 'Přihlásit se'
expect_not_found '/?lang=xx'
expect_not_found /no-such-page
expect 302 /admin/

status=$(curl -sS -m 20 -b "$work/jar" -c "$work/jar" -o "$work/body" -w '%{http_code}' \
	--data-urlencode "email=$email" --data-urlencode "password=$password" \
	--data 'send=1&_do=loginForm-submit' "$base/login") || fail 'sign-in: no response'
[ "$status" = 302 ] || [ "$status" = 303 ] || fail "sign-in returned $status"
echo 'ok: sign-in'

expect 200 /admin/ 'Dashboard'
expect 200 /admin/users/ "$email"
expect 200 /admin/log/
expect 200 /admin/examples/
expect 302 '/?do=logout'
expect 302 /admin/

# The page has to reference assets that really exist.
expect 200 /
asset=$(grep -oE 'src="[^"]+\.js"' "$work/body" | head -1 | cut -d'"' -f2)
[ -n "$asset" ] || fail 'no script on the home page'
case $asset in http*) url=$asset ;; *) url=$base$asset ;; esac
curl -fsS -m 20 -o /dev/null "$url" || fail "asset $url is missing"
echo "ok: $asset"
