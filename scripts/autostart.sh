#!/usr/bin/env bash
# Safe auto-start for the NVHC demo dev server (cron: @reboot + every 5 minutes as a watchdog).
# - Single instance (flock), never starts twice: serve.sh start is a no-op if already running.
# - Maintenance switch: create logs/.maintenance to keep the server stopped on purpose.
# - Output goes to logs/cron.log (rotated by scripts/rotate-logs.sh).
set -uo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
mkdir -p "$ROOT/logs"
exec 9>"$ROOT/logs/.autostart.lock"
flock -n 9 || exit 0
[[ -f "$ROOT/logs/.maintenance" ]] && exit 0
if ! "$ROOT/scripts/serve.sh" status | grep -q '^Running'; then
	echo "$(date -u '+%F %T UTC') server not running -> starting" >> "$ROOT/logs/cron.log"
	"$ROOT/scripts/serve.sh" start >> "$ROOT/logs/cron.log" 2>&1
fi
