#!/usr/bin/env bash
# Log rotation for the NVHC demo (cron: hourly at :17, and safe to run any time).
# Rotates logs/server.log, logs/wp-debug.log and logs/cron.log when larger than MAX_MB (default 5 MB):
# a gzip copy goes to logs/archive/<name>-<UTC timestamp>.gz and the live file is truncated IN PLACE
# (copytruncate: the running server keeps its file handle). Keeps the newest KEEP archives per log.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
MAX_MB="${MAX_MB:-5}"; KEEP="${KEEP:-7}"
mkdir -p "$ROOT/logs/archive"
for f in server.log wp-debug.log cron.log; do
	p="$ROOT/logs/$f"
	[[ -f "$p" ]] || continue
	size=$(stat -c %s "$p")
	if (( size > MAX_MB * 1024 * 1024 )); then
		ts=$(date -u +%Y%m%d-%H%M%S)
		gzip -c "$p" > "$ROOT/logs/archive/${f%.log}-$ts.gz"
		: > "$p"
		echo "$(date -u '+%F %T UTC') rotated $f ($((size / 1024)) KB) -> archive/${f%.log}-$ts.gz" >> "$ROOT/logs/cron.log"
	fi
	ls -1t "$ROOT/logs/archive/${f%.log}-"*.gz 2>/dev/null | tail -n +$((KEEP + 1)) | xargs -r rm -f
done
