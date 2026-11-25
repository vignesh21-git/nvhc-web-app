#!/usr/bin/env bash
# NVHC demo: HTTP-level security checks against the running dev server [R 21].
# Usage: tests/security.sh   (BASE=http://127.0.0.1:8080, HOST=localhost:8080)
set -uo pipefail
BASE="${BASE:-http://127.0.0.1:8080}"
HOST="${HOST:-localhost:8080}"
fails=0
check() { # name expected actual
	if [[ "$2" == "$3" ]]; then echo "ok   $1 ($3)"; else echo "FAIL $1: expected $2, got $3"; fails=$((fails + 1)); fi
}
code() { curl -s -o /dev/null -w '%{http_code}' -H "Host: $HOST" "$@"; }
body() { curl -s -H "Host: $HOST" "$@"; }

echo "== data exposure"
check "SQLite DB outside web root (traversal)" 404 "$(code --path-as-is "$BASE/../data/nvhc.sqlite")"
check "default SQLite path serves no database file" 0 "$(body -L "$BASE/wp-content/database/.ht.sqlite" | head -c 16 | grep -c "SQLite format")"
check "live DB name not served from wp-content" 0 "$(body -L "$BASE/wp-content/nvhc.sqlite" | head -c 16 | grep -c "SQLite format")"
check "wp-config.php returns no content" 0 "$(body "$BASE/wp-config.php" | wc -c | tr -d ' ')"
check "debug log not served" 404 "$(code "$BASE/wp-content/debug.log")"
check "malformed Host header rejected" 400 "$(curl -s -o /dev/null -w '%{http_code}' -H 'Host: evil.example/x"<' "$BASE/")"

echo "== enumeration / attack surface"
check "REST users list hidden from visitors" 404 "$(code "$BASE/wp-json/wp/v2/users")"
check "REST single user hidden from visitors" 404 "$(code "$BASE/wp-json/wp/v2/users/1")"
check "?author=1 does not reveal a login" 404 "$(code "$BASE/?author=1")"
check "admin login absent from ?author=1 body" 0 "$(body "$BASE/?author=1" | grep -c nvhcadmin)"
check "XML-RPC refused" 403 "$(code -X POST -d '<methodCall><methodName>system.listMethods</methodName></methodCall>' "$BASE/xmlrpc.php")"
check "no generator meta tags" 0 "$(body "$BASE/" | grep -c '<meta name="generator"')"
check "no X-Pingback header" 0 "$(curl -sI -H "Host: $HOST" "$BASE/" | grep -ci x-pingback)"

echo "== input handling (reflected XSS / malformed params)"
X='%22%3E%3Cscript%3Ealert(1)%3C%2Fscript%3E'
for u in "/providers/?q=$X" "/locations/?where=$X" "/?s=$X" "/providers/?language%5B%5D=$X" "/locations/?type%5B%5D=$X&open=$X" "/providers/?pg=$X"; do
	check "no raw <script> reflected: $u" 0 "$(body "$BASE$u" | grep -c '<script>alert(1)')"
done
check "array where string expected handled (200)" 200 "$(code "$BASE/providers/?q%5B%5D=x&location%5Bx%5D=y")"
check "huge page number handled (200)" 200 "$(code "$BASE/providers/?pg=999999999999")"
check "very long query truncated, still 200" 200 "$(code "$BASE/?s=$(printf 'a%.0s' {1..3000})")"

echo
if (( fails )); then echo "$fails FAILURE(S)"; exit 1; fi
echo "ALL SECURITY CHECKS PASSED"
