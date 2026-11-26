#!/usr/bin/env bash
# Write every public demo URL (pages, finders, all provider/location/service records, search and 404
# states) to tests/demo-urls.txt, for tests/demo-review.mjs. Re-run after content changes.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
W="$ROOT/tools/wp --path=$ROOT/wordpress"
{
	echo "/"
	$W post list --post_type=page --post_status=publish --field=url
	printf '%s\n' /providers/ /locations/ /services/
	for t in nvhc_provider nvhc_location nvhc_service; do $W post list --post_type=$t --post_status=publish --field=url --orderby=title --order=asc; done
	printf '%s\n' '/?s=dentist' '/?s=qqqzzz' '/no-such-page/'
} | sed 's#^https\?://[^/]*##' | awk '!seen[$0]++' > "$ROOT/tests/demo-urls.txt"
echo "$(wc -l < "$ROOT/tests/demo-urls.txt") URLs written to tests/demo-urls.txt"
